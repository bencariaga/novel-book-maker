const getCookieTheme = () => {
    const match = document.cookie.match(/(?:^|;\s*)novel-theme=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : null;
};

const getPreferredTheme = () => {
    const saved = localStorage.getItem('novel-theme') || getCookieTheme();
    if (saved === 'dark' || saved === 'light') {
        return saved;
    }
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
};

const applyTheme = (theme) => {
    const isDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', isDark);

    // Keep cookie synchronized (1 year expiry, SameSite=Lax)
    document.cookie = `novel-theme=${theme};path=/;max-age=31536000;SameSite=Lax`;

    document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
        toggle.setAttribute('aria-pressed', String(isDark));
        toggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
        toggle.classList.toggle('is-dark', isDark);

        const sunOption = toggle.querySelector('[data-theme-option="sun"]');
        const moonOption = toggle.querySelector('[data-theme-option="moon"]');

        if (sunOption) sunOption.classList.toggle('is-active', !isDark);
        if (moonOption) moonOption.classList.toggle('is-active', isDark);
    });
};

// Initial sync
applyTheme(getPreferredTheme());

window.addEventListener('character-title-updated', (event) => {
    const detail = event.detail;
    if (!detail || typeof detail.title !== 'string' || typeof detail.appName !== 'string') {
        return;
    }

    const pageTitle = document.querySelector('[data-page-title]');
    if (!pageTitle) {
        return;
    }

    pageTitle.textContent = detail.title;
    document.title = `${detail.title} | ${detail.appName}`;
});

// Click event listener
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-theme-toggle]');
    if (!toggle) return;

    const currentTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

    localStorage.setItem('novel-theme', newTheme);
    applyTheme(newTheme);
});

// Sync on system theme change if no explicit choice saved
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
    if (!localStorage.getItem('novel-theme')) {
        applyTheme(e.matches ? 'dark' : 'light');
    }
});

// Livewire navigate sync
document.addEventListener('livewire:navigated', () => {
    applyTheme(getPreferredTheme());
});

// Livewire Navigation Progress Bar
let progressTimeout = null;

document.addEventListener('livewire:navigating', () => {
    const bar = document.getElementById('nprogress-bar');
    if (bar) {
        bar.style.opacity = '1';
        bar.style.width = '25%';
        clearTimeout(progressTimeout);
        progressTimeout = setTimeout(() => {
            if (bar) bar.style.width = '70%';
        }, 150);
    }
});

document.addEventListener('livewire:navigated', () => {
    const bar = document.getElementById('nprogress-bar');
    if (bar) {
        bar.style.width = '100%';
        clearTimeout(progressTimeout);
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => {
                bar.style.width = '0%';
            }, 250);
        }, 200);
    }
});
