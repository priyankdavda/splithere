import '../css/app.scss';
import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;

// Light / dark switch. The initial theme is set by a small inline script in the layout's <head>.
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('#theme-toggle');

    if (!toggle) {
        return;
    }

    const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';

    document.documentElement.setAttribute('data-bs-theme', next);

    try {
        localStorage.setItem('theme', next);
    } catch (e) {
        // Private mode: the choice just lasts for this page view.
    }
});

// Stop double submits (two clicks = two expenses): after the first submit, the buttons are locked.
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) {
        return;
    }

    const form = event.target;

    if (form.dataset.submitted) {
        event.preventDefault();

        return;
    }

    form.dataset.submitted = '1';

    setTimeout(() => {
        form.querySelectorAll('button:not([type]), button[type="submit"]').forEach((button) => {
            button.disabled = true;
        });
    }, 0);
});

// Coming back with the browser's Back button must not leave buttons locked.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        document.querySelectorAll('form').forEach((form) => {
            delete form.dataset.submitted;
            form.querySelectorAll('button[disabled]').forEach((button) => {
                button.disabled = false;
            });
        });
    }
});
