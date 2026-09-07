import '@fortawesome/fontawesome-free/css/all.min.css';

const theme = localStorage.getItem('novel-theme') || 'light';
document.documentElement.classList.toggle('dark', theme === 'dark');

const updateThemeToggleState = () => {
    const isDark = document.documentElement.classList.contains('dark');

    document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
        toggle.setAttribute('aria-pressed', String(isDark));
        toggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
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
