const STORAGE_KEY = 'freenetly-theme';

function syncTheme(theme) {
    const dark = theme === 'dark';
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';

    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) {
        meta.setAttribute('content', dark ? '#050b17' : '#f4f8ff');
    }

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        button.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
    });
}

function currentTheme() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) {
        return;
    }

    const next = currentTheme() === 'dark' ? 'light' : 'dark';

    try {
        localStorage.setItem(STORAGE_KEY, next);
    } catch (error) {
        // Storage can be blocked. The theme still changes for this page.
    }

    syncTheme(next);
});

syncTheme(currentTheme());
