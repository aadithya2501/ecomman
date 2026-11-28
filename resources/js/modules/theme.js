import $ from 'jquery';

const NEXT = { light: 'dark', dark: 'system', system: 'light' };
const STORAGE_KEY = 'kada.theme';
const media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

function prefersDark() {
    return media ? media.matches : false;
}

export function applyTheme(theme) {
    const root = document.documentElement;
    root.dataset.theme = theme;
    root.classList.toggle('dark', theme === 'dark' || (theme === 'system' && prefersDark()));
}

function remember(theme) {
    try {
        window.localStorage.setItem(STORAGE_KEY, theme);
    } catch (e) {
        // Storage can be unavailable (private mode); the server copy is the source of truth.
    }
}

/** Cycles light → dark → system on [data-theme-toggle] and saves the choice. */
export function initThemeToggle() {
    const $toggle = $('[data-theme-toggle]');

    $toggle.on('click', function () {
        const current = document.documentElement.dataset.theme || 'system';
        const next = NEXT[current] || 'system';

        applyTheme(next);
        remember(next);
        $toggle.attr('aria-label', $toggle.data(`label-${next}`));

        $.ajax({ url: $(this).data('url'), method: 'PATCH', data: { theme: next } });
    });

    if (media && media.addEventListener) {
        media.addEventListener('change', () => {
            if (document.documentElement.dataset.theme === 'system') applyTheme('system');
        });
    }
}
