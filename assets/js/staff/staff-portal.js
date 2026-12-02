(() => {
    'use strict';

    const body = document.body;
    const toggle = document.querySelector('[data-staff-theme-toggle]');
    if (!toggle) return;

    const staffId = body.dataset.staffId || 'unknown';
    const preferenceKey = `pawsome.staff.theme.${staffId}`;
    const moon = toggle.querySelector('[data-theme-icon="moon"]');
    const sun = toggle.querySelector('[data-theme-icon="sun"]');
    let theme = 'light';

    try {
        theme = window.localStorage.getItem(preferenceKey) === 'dark' ? 'dark' : 'light';
    } catch (error) {
        console.error('Could not read the staff theme preference.', error);
    }

    function applyTheme() {
        body.dataset.customerTheme = theme;
        const label = theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode';
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
        if (moon) moon.hidden = theme === 'dark';
        if (sun) sun.hidden = theme !== 'dark';
    }

    applyTheme();
    toggle.addEventListener('click', () => {
        theme = theme === 'dark' ? 'light' : 'dark';
        applyTheme();
        try {
            window.localStorage.setItem(preferenceKey, theme);
        } catch (error) {
            console.error('Could not save the staff theme preference.', error);
        }
    });
})();
