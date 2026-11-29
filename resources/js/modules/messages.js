import $ from 'jquery';

let cache = null;

/** UI text from the page's #validation-messages JSON (which comes from lang/en.json). */
export function text(key, fallback = '') {
    if (cache === null) {
        try {
            cache = JSON.parse($('#validation-messages').text() || '{}');
        } catch (e) {
            cache = {};
        }
    }
    return cache[key] || fallback;
}
