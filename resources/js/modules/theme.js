import $ from 'jquery';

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

/** Appearance menu: [data-theme-option] for light/dark/system, [data-palette-option] for colours. */
export function initThemeToggle() {
    const $menu = $('[data-appearance]');
    const url = $menu.data('url');
    const save = (data) => $.ajax({ url, method: 'PATCH', data });

    $menu.on('click', '[data-theme-option]', function () {
        const theme = $(this).data('theme-option');
        applyTheme(theme);
        remember(theme);
        $menu.find('[data-theme-option]').attr('aria-pressed', 'false');
        $(this).attr('aria-pressed', 'true');
        save({ theme });
    });

    $menu.on('click', '[data-palette-option]', function () {
        const palette = $(this).data('palette-option');
        document.documentElement.dataset.palette = palette;
        $menu.find('[data-palette-option]').attr('aria-pressed', 'false');
        $(this).attr('aria-pressed', 'true');
        save({ palette });
    });

    if (media && media.addEventListener) {
        media.addEventListener('change', () => {
            if (document.documentElement.dataset.theme === 'system') applyTheme('system');
        });
    }
}
