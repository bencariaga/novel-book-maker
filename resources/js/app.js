import '@fortawesome/fontawesome-free/css/all.min.css';

const theme = localStorage.getItem('novel-theme') || 'light';
document.documentElement.classList.toggle('dark', theme === 'dark');

const updateThemeToggleState = () => {
    const isDark = document.documentElement.classList.contains('dark');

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

updateThemeToggleState();

document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-theme-toggle]');
    if (!toggle) return;

    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('novel-theme', isDark ? 'dark' : 'light');
    updateThemeToggleState();
});
