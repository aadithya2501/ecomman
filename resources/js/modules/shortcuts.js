import $ from 'jquery';
import { closeModal, isModalOpen } from './modal';

/** Desktop shortcuts: "/" search, "n" add, Esc close. Ignored while typing. */
export function initShortcuts() {
    $(document).on('keydown', (event) => {
        if (event.key === 'Escape' && closeModal()) {
            event.preventDefault();
            return;
        }

        const typing = $(event.target).is('input, textarea, select, [contenteditable]');
        if (typing || isModalOpen() || event.metaKey || event.ctrlKey || event.altKey) return;

        if (event.key === '/') {
            const $search = $('[data-table-search]').first();
            if ($search.length) {
                event.preventDefault();
                $search.trigger('focus');
            }
        } else if (event.key === 'n' || event.key === 'N') {
            const $add = $('[data-shortcut="new"]').first();
            if ($add.length) {
                event.preventDefault();
                $add[0].click();
            }
        }
    });
}
