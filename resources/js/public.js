// Motion of the public pages. See DESIGN.md. Everything is readable without it.
const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches || navigator.connection?.saveData || /2g/.test(navigator.connection?.effectiveType ?? '');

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

if (!still) {
    window.addEventListener('load', async () => {
        const { gsap } = await import('gsap');
        // Chalk lines draw themselves once.
        document.querySelectorAll('[data-chalk] path').forEach((path, index) => {
            const length = path.getTotalLength();
            gsap.fromTo(path, { strokeDasharray: length, strokeDashoffset: length }, { strokeDashoffset: 0, duration: 0.45, delay: index * 0.05, ease: 'power1.inOut', clearProps: 'strokeDasharray,strokeDashoffset' });
        });
        const observer = new IntersectionObserver((entries) => entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
            observer.unobserve(entry.target);
            gsap.from(entry.target, { y: 16, autoAlpha: 0.4, duration: 0.45, ease: 'power2.out', clearProps: 'all' });
        }), { rootMargin: '0px 0px -10% 0px' });
        document.querySelectorAll('main > section:not(:first-child) [data-enter]').forEach((element) => observer.observe(element));
    });
}
