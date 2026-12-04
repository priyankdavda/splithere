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

// Dashboard greeting, date and clock use the visitor's own time, not the server's.
(function () {
    const greeting = document.querySelector('[data-greeting]');
    const clock = document.querySelector('[data-clock]');
    const date = document.querySelector('[data-date]');
    const weekday = document.querySelector('[data-weekday]');

    if (!greeting && !clock && !date) {
        return;
    }

    const tick = () => {
        const now = new Date();
        const hour = now.getHours();

        if (greeting) {
            greeting.textContent = (hour < 12 ? 'Good morning' : hour < 17 ? 'Good afternoon' : 'Good evening') + ',';
        }

        if (clock) {
            clock.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        if (date) {
            date.textContent = now.toLocaleDateString([], { day: 'numeric', month: 'long', year: 'numeric' });
        }

        if (weekday) {
            weekday.textContent = now.toLocaleDateString([], { weekday: 'long' });
        }
    };

    tick();
    setInterval(tick, 30000);
})();

// After a button press (delete, accept, add ...) the server sends us back to the same page.
// Put the person back where they were instead of at the top, and let flash messages auto-hide.
(function () {
    const key = 'sh-scroll';

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (event.defaultPrevented || (form.method || 'get').toLowerCase() === 'get') {
            return;
        }

        try {
            sessionStorage.setItem(key, JSON.stringify({ path: location.pathname, y: window.scrollY, at: Date.now() }));
        } catch (e) {
            // Storage is blocked: the page simply opens at the top.
        }
    });

    window.addEventListener('DOMContentLoaded', () => {
        let saved = null;

        try {
            saved = JSON.parse(sessionStorage.getItem(key) || 'null');
            sessionStorage.removeItem(key);
        } catch (e) {
            saved = null;
        }

        if (saved && saved.path === location.pathname && Date.now() - saved.at < 20000 && saved.y > 0) {
            window.scrollTo({ top: saved.y, left: 0, behavior: 'instant' });
        }

        document.querySelectorAll('.flash-toast').forEach((toast) => {
            setTimeout(() => window.bootstrap.Alert.getOrCreateInstance(toast).close(), 4500);
        });
    });
})();
