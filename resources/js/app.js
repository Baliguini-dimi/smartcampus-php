import Alpine from 'alpinejs';
import grades from './grades';
import attendance from './attendance';
import pricing from './pricing';
import { forgetDrafts } from './drafts';

// Page data is written as JSON in the page, so no inline script is needed.
const read = (id) => JSON.parse(document.getElementById(id).textContent);

Alpine.data('grades', () => grades(read('page-data')));
Alpine.data('attendance', () => attendance(read('page-data')));
Alpine.data('pricing', () => pricing(read('page-data')));
Alpine.data('menu', () => ({ open: false }));

if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));

window.Alpine = Alpine;
Alpine.start();

// <form data-confirm="..."> asks before sending, then blocks double clicks.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) { event.preventDefault(); return; }
    if (form.method === 'post' && !event.defaultPrevented) {
        // The next person on this device must not read the pages kept for reading offline.
        if (form.dataset.logout !== undefined) {
            navigator.serviceWorker?.controller?.postMessage('forget');
            forgetDrafts();
        }
        setTimeout(() => form.querySelectorAll('button:not([type="button"])').forEach((button) => { button.disabled = true; }));
    }
});
window.addEventListener('pageshow', (event) => {
    if (event.persisted) document.querySelectorAll('form button:disabled').forEach((button) => { button.disabled = false; });
});
document.addEventListener('change', (event) => { if (event.target.dataset.submit !== undefined) event.target.form.requestSubmit(); });
