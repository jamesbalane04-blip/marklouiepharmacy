<style>
    .theme-toggle {
        display: inline-flex;
        min-height: 38px;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 0 12px;
        border: 1px solid var(--line, #dce5ef);
        border-radius: 7px;
        background: var(--paper, #fff);
        color: var(--ink, #16191d);
        cursor: pointer;
        font: inherit;
        font-size: 12px;
        font-weight: 650;
        transition: background 140ms ease, border-color 140ms ease, color 140ms ease;
    }

    .theme-toggle:hover { background: var(--canvas, #f3f8fc); }
    .theme-toggle:focus-visible { outline: 3px solid #39a9dc; outline-offset: 3px; }
    .theme-toggle svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
    .theme-toggle-fixed { position: fixed; top: 18px; right: 18px; z-index: 10; }
    .theme-toggle [data-theme-icon="sun"] { display: none; }
    [data-theme="dark"] .theme-toggle [data-theme-icon="moon"] { display: none; }
    [data-theme="dark"] .theme-toggle [data-theme-icon="sun"] { display: block; }

    @media (max-width: 480px) {
        .theme-toggle-fixed { top: 12px; right: 12px; width: 38px; min-height: 38px; padding: 0; }
        .theme-toggle-fixed [data-theme-label] { display: none; }
    }
</style>
<script>
    (() => {
        const themeStorageKey = 'pharmacy-theme';
        const savedTheme = localStorage.getItem(themeStorageKey);
        const initialTheme = savedTheme === 'dark' || savedTheme === 'light' ? savedTheme : 'light';
        document.documentElement.dataset.theme = initialTheme;
        document.documentElement.style.colorScheme = initialTheme;

        document.addEventListener('DOMContentLoaded', () => {
            const toggle = document.querySelector('[data-theme-toggle]');
            const themeColor = document.querySelector('meta[name="theme-color"]');

            function applyTheme(theme) {
                document.documentElement.dataset.theme = theme;
                document.documentElement.style.colorScheme = theme;
                localStorage.setItem(themeStorageKey, theme);

                if (themeColor) {
                    themeColor.content = theme === 'dark' ? '#101923' : '#145aa8';
                }

                toggle.setAttribute('aria-label', `Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`);
                toggle.setAttribute('title', `Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`);
                toggle.querySelector('[data-theme-label]').textContent = theme === 'dark' ? 'Light mode' : 'Dark mode';
            }

            applyTheme(initialTheme);
            toggle.addEventListener('click', () => {
                applyTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark');
            });
        });
    })();
</script>
