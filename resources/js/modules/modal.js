import $ from 'jquery';
import { text } from './messages';
import { showToast } from './toast';
import { reloadTables } from './datatable';
import { validateForms } from './validation';
import { initFormWidgets } from './forms';

const TOAST_KEY = 'kada.toast';

/*
 * One pop-up for the app. Links with [data-modal] open their href as a pop-up
 * (the server returns just the form when it sees X-Modal); forms inside save
 * over AJAX. Forms with [data-confirm] ask first; with [data-ajax] they submit
 * without leaving the page. Without JavaScript all of these are normal links
 * and forms.
 */

const SIZES = {
    sm: 'left-1/2 top-[12vh] w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 rounded-2xl max-h-[76vh]',
    md: 'left-1/2 top-[8vh] w-[calc(100%-2rem)] max-w-lg -translate-x-1/2 rounded-2xl max-h-[84vh]',
    lg: 'left-1/2 top-[6vh] w-[calc(100%-2rem)] max-w-2xl -translate-x-1/2 rounded-2xl max-h-[88vh]',
    drawer: 'inset-y-0 right-0 w-full max-w-3xl rounded-none',
};

const $modal = () => $('#app-modal');
let lastFocus = null;

function open(title, $content, size = 'md') {
    const $m = $modal();
    lastFocus = document.activeElement;
    $m.find('#app-modal-title').text(title || '');
    $m.find('[data-modal-panel]').attr('class', `absolute flex flex-col bg-surface shadow-2xl ring-1 ring-zinc-900/10 dark:bg-zinc-900 dark:ring-white/10 ${SIZES[size] || SIZES.md}`);
    $m.find('[data-modal-body]').empty().append($content);
    $m.prop('hidden', false);
    $('body').addClass('overflow-hidden');
    initFormWidgets($m);
    validateForms($m);
    setTimeout(() => $m.find('[data-modal-body]').find('input:not([type=hidden]), select, textarea').filter(':visible').first().trigger('focus'), 30);
}

export function closeModal() {
    const $m = $modal();
    if ($m.prop('hidden')) return false;
    $m.prop('hidden', true).find('[data-modal-body]').empty();
    $('body').removeClass('overflow-hidden');
    if (lastFocus) $(lastFocus).trigger('focus');
    return true;
}

export function isModalOpen() {
    return !$modal().prop('hidden');
}

export function openUrl(url, size) {
    $.ajax({ url, headers: { 'X-Modal': '1', Accept: 'text/html' }, dataType: 'html' })
        .done((html) => {
            const $html = $($.parseHTML(html, document, true));
            const $content = $html.filter('[data-modal-content]').add($html.find('[data-modal-content]')).first();
            open($content.data('title'), $content.length ? $content : $html, size || $content.data('size'));
        })
        .fail((xhr) => {
            if (xhr.status === 409) return; // switched shops in another tab: handled globally
            window.location.href = url; // otherwise fall back to the full page
        });
}

function confirmThen(message, onYes) {
    const $box = $('<div>').append(
        $('<p>', { class: 'text-sm text-zinc-600 dark:text-zinc-300', text: message }),
        $('<div>', { class: 'mt-5 flex justify-end gap-3' }).append(
            $('<button>', { type: 'button', 'data-modal-close': '', class: 'rounded-xl px-4 py-2.5 text-sm font-semibold ring-1 ring-zinc-300 hover:bg-zinc-50 dark:ring-zinc-700 dark:hover:bg-white/5', text: text('cancel', 'Cancel') }),
            $('<button>', { type: 'button', 'data-confirm-yes': '', class: 'rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-500', text: text('confirmYes', 'Yes, continue') }),
        ),
    );
    open(text('confirmTitle', 'Are you sure?'), $box, 'sm');
    $box.find('[data-confirm-yes]').on('click', () => {
        closeModal();
        onYes();
    }).trigger('focus');
}

function send(form) {
    return $.ajax({
        url: form.action,
        method: 'POST', // Laravel reads _method for PUT / DELETE
        data: new FormData(form),
        processData: false,
        contentType: false,
        headers: { Accept: 'application/json' },
    });
}

function showFieldErrors(form, errors) {
    const $form = $(form);
    const validator = $form.data('validator');
    const byField = {};
    const general = [];

    Object.entries(errors || {}).forEach(([key, messages]) => {
        const name = key.replace(/\.([^.]+)/g, '[$1]'); // shop.name → shop[name]
        if ($form.find(`[name="${name}"]`).length && validator) {
            byField[name] = messages[0];
            general.push(...messages.slice(1)); // e.g. every bad row of an import
        } else {
            general.push(...messages);
        }
    });

    if (validator) validator.showErrors(byField);
    $form.find('[data-form-errors]').remove();
    if (general.length) {
        $('<div>', { 'data-form-errors': '', class: 'mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-600/10 dark:bg-red-500/10 dark:text-red-300' })
            .append(general.map((m) => $('<p>', { text: m })))
            .prependTo($form);
    }
}

/** Reload the page but keep the success message for after it loads. */
function reloadWithToast(message) {
    try {
        window.sessionStorage.setItem(TOAST_KEY, message || '');
    } catch (e) {
        // Storage unavailable: the reload still shows the new data.
    }
    window.location.reload();
}

function afterSuccess(response) {
    closeModal();
    const message = response && response.message;
    if (response && response.redirect) {
        window.location.href = response.redirect;
        return;
    }
    // Pages that show figures outside a table (e.g. an item's stock) reload to stay correct.
    if ($('[data-reload-on-save]').length || !reloadTables()) {
        reloadWithToast(message);
        return;
    }
    showToast(message);
}

export function initModals() {
    try {
        const pending = window.sessionStorage.getItem(TOAST_KEY);
        if (pending !== null) {
            window.sessionStorage.removeItem(TOAST_KEY);
            showToast(pending);
        }
    } catch (e) {
        // No storage: nothing to show.
    }

    $(document).on('click', 'a[data-modal]', function (event) {
        if (event.metaKey || event.ctrlKey || event.shiftKey) return; // let "open in new tab" work
        event.preventDefault();
        openUrl(this.href, $(this).data('modal-size'));
    });

    $(document).on('click', '#app-modal [data-modal-close]', function (event) {
        event.preventDefault();
        closeModal();
    });

    // Forms inside the pop-up save over AJAX.
    $(document).on('submit', '#app-modal [data-modal-body] form', function (event) {
        event.preventDefault();
        const form = this;
        if ($(form).data('validator') && !$(form).valid()) return;
        const $button = $(form).find('button:not([type=button])').prop('disabled', true);

        send(form)
            .done(afterSuccess)
            .fail((xhr) => {
                const errors = xhr.responseJSON && xhr.responseJSON.errors;
                if (xhr.status === 422 && errors) {
                    showFieldErrors(form, errors); // shown on the fields themselves, no toast
                    return;
                }
                showToast((xhr.responseJSON && xhr.responseJSON.message) || text('errorGeneric'), 'error');
            })
            .always(() => $button.prop('disabled', false));
    });

    // Row and page actions: confirm if asked, then submit (over AJAX with [data-ajax]).
    $(document).on('submit', 'form[data-confirm], form[data-ajax]', function (event) {
        const form = this;
        if ($(form).closest('#app-modal').length || form.dataset.confirmed) return;
        event.preventDefault();

        const go = () => {
            if (!form.hasAttribute('data-ajax')) {
                form.dataset.confirmed = '1';
                form.submit();
                return;
            }
            send(form)
                .done((response) => {
                    if ($('[data-reload-on-save]').length || !reloadTables()) reloadWithToast(response && response.message);
                    else showToast(response && response.message);
                })
                .fail((xhr) => showToast((xhr.responseJSON && xhr.responseJSON.message) || text('errorGeneric'), 'error'));
        };

        if (form.dataset.confirm) confirmThen(form.dataset.confirm, go);
        else go();
    });
}
