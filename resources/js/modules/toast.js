import $ from 'jquery';

/** Small message in the bottom-right corner that fades away. */
export function showToast(message, type = 'success') {
    if (!message) return;
    const tone = type === 'error'
        ? 'bg-red-600 text-white'
        : 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900';
    const $toast = $('<div>', {
        role: type === 'error' ? 'alert' : 'status',
        class: `pointer-events-auto rounded-xl px-4 py-3 text-sm font-medium shadow-lg transition duration-300 ${tone}`,
        text: message,
    }).css({ opacity: 0, transform: 'translateY(8px)' });

    $('#toasts').append($toast);
    requestAnimationFrame(() => $toast.css({ opacity: 1, transform: 'none' }));
    setTimeout(() => {
        $toast.css({ opacity: 0 });
        setTimeout(() => $toast.remove(), 300);
    }, type === 'error' ? 6000 : 3500);
}
