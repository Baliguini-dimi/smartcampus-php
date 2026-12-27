// Motion of the public pages. See DESIGN.md. Everything is readable without it.
const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData || /2g/.test(navigator.connection?.effectiveType ?? '');
document.documentElement.classList.toggle('still', still);

// The sticky button hides while the form or the first button is on screen.
const sticky = document.querySelector('[data-sticky]');
const form = document.getElementById('preinscription');
if (sticky && form && 'IntersectionObserver' in window) {
    const visible = new Set();
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => (entry.isIntersecting ? visible.add(entry.target) : visible.delete(entry.target)));
        sticky.style.display = visible.size ? 'none' : '';
    });
    observer.observe(form);
    observer.observe(document.querySelector('main > section'));
}

const FROM = { up: { y: 48 }, down: { y: -48 }, left: { x: -64 }, right: { x: 64 } };

/** Numbers climb to the value written in the page, which comes back exactly at the end. */
function count(gsap, element) {
    const text = element.textContent;
    const number = { value: 0 };
    gsap.to(number, {
        value: Number(element.dataset.count), duration: 1.6, ease: 'power2.out',
        onUpdate: () => { element.textContent = Math.round(number.value).toLocaleString('fr-FR'); },
        onComplete: () => { element.textContent = text; },
    });
}

/** Blocks arrive one after the other. Only what is still below the screen is hidden first. */
function enter(gsap) {
    const waiting = new Set([...document.querySelectorAll('[data-enter]')].filter((element) => element.getBoundingClientRect().top > window.innerHeight));
    const show = (element, delay = 0) => {
        if (!waiting.delete(element)) return;
        observer.unobserve(element);
        gsap.to(element, { x: 0, y: 0, opacity: 1, duration: 0.8, delay, ease: 'power3.out', clearProps: 'transform,opacity' });
        element.querySelectorAll('[data-count]').forEach((number) => count(gsap, number));
    };
    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach((entry, index) => show(entry.target, Math.min(index, 5) * 0.12));
    }, { rootMargin: '0px 0px -8% 0px' });

    waiting.forEach((element) => {
        gsap.set(element, { opacity: 0, ...FROM[element.dataset.enter] });
        observer.observe(element);
    });
    // Never leave a hidden block under the keyboard or on paper.
    document.addEventListener('focusin', (event) => waiting.forEach((element) => element.contains(event.target) && show(element)));
    window.addEventListener('beforeprint', () => {
        gsap.set([...waiting], { clearProps: 'transform,opacity' });
        waiting.clear();
    });
}

/** The photo behind the numbers moves a little slower than the page. */
function drift(gsap) {
    document.querySelectorAll('[data-drift]').forEach((photo) => {
        const move = gsap.quickTo(photo, 'yPercent', { duration: 0.4, ease: 'power2.out' });
        const follow = () => {
            const box = photo.parentElement.getBoundingClientRect();
            if (box.bottom > 0 && box.top < window.innerHeight) {
                move(((window.innerHeight - box.top) / (window.innerHeight + box.height) - 0.5) * 20);
            }
        };
        window.addEventListener('scroll', follow, { passive: true });
        follow();
    });
}

/** Photos of the first screen: a slow zoom, then a cross-fade. */
async function slides(gsap) {
    const frame = document.querySelector('[data-slides]');
    const button = document.querySelector('[data-slides-pause]');
    const first = frame?.querySelector('img');
    const next = JSON.parse(frame?.dataset.slides ?? '[]');
    if (!first || !next.length) return;

    const loaded = await Promise.allSettled(next.map(async ([address, position]) => {
        const image = new Image();
        image.src = address;
        await image.decode();
        image.alt = '';
        image.className = first.className;
        image.style.objectPosition = position;
        image.style.opacity = 0;
        return image;
    }));
    const photos = [first, ...loaded.filter((result) => result.status === 'fulfilled').map((result) => result.value)];
    if (photos.length < 2) return;
    frame.append(...photos.slice(1));

    const player = gsap.timeline({ autoRemoveChildren: true });
    const play = (index) => {
        const photo = photos[index];
        photos.forEach((other) => gsap.set(other, { zIndex: other === photo ? 2 : other === photos.at(index - 1) ? 1 : 0 }));
        player.add(gsap.timeline()
            .fromTo(photo, { opacity: 0 }, { opacity: 1, duration: 1.4, ease: 'power1.inOut' }, 0)
            .fromTo(photo, { scale: 1 }, { scale: 1.1, duration: 8, ease: 'none' }, 0)
            .call(() => play((index + 1) % photos.length), null, 6.2), player.time());
    };
    player.to(first, { scale: 1.08, duration: 6, ease: 'none' }, 0).call(() => play(1), null, 4.5);

    let paused = false;
    let seen = true;
    const update = () => player.paused(paused || !seen);
    new IntersectionObserver(([entry]) => { seen = entry.isIntersecting; update(); }).observe(frame);
    button.hidden = false;
    button.addEventListener('click', () => {
        paused = !paused;
        update();
        button.setAttribute('aria-label', paused ? 'Relancer le diaporama' : 'Mettre le diaporama en pause');
        button.querySelector('[data-icon="pause"]').toggleAttribute('hidden', paused);
        button.querySelector('[data-icon="play"]').toggleAttribute('hidden', !paused);
    });
}

if (!still) {
    const start = async () => {
        const { gsap } = await import('gsap');
        // Chalk lines draw themselves once.
        document.querySelectorAll('[data-chalk] path').forEach((path, index) => {
            const length = path.getTotalLength();
            gsap.fromTo(path, { strokeDasharray: length, strokeDashoffset: length }, { strokeDashoffset: 0, duration: 0.45, delay: index * 0.05, ease: 'power1.inOut', clearProps: 'strokeDasharray,strokeDashoffset' });
        });
        enter(gsap);
        drift(gsap);
        slides(gsap);
    };
    document.readyState === 'complete' ? start() : window.addEventListener('load', start);
}
