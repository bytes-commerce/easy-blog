import HugeRTE from './hugerte/hugerte.js';

const baseUrl = new URL('./hugerte/', import.meta.url).href;
const editors = new WeakMap();
const toolbar = 'undo redo | h2 h3 | bold italic underline strike | bullist numlist | blockquote | link unlink | removeformat';

function usesDarkScheme() {
    return document.body.classList.contains('ea-dark-scheme');
}

function syncEditor(textarea) {
    const editor = editors.get(textarea);

    if (!editor) {
        return;
    }

    textarea.value = editor.getContent();
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
}

function initEditor(textarea) {
    if (textarea.dataset.easyBlogHugerte === 'ready') {
        return;
    }

    textarea.dataset.easyBlogHugerte = 'ready';

    const configuredHeight = Number.parseInt(textarea.dataset.easyBlogHugerteHeight ?? '', 10);
    const height = Number.isFinite(configuredHeight) && configuredHeight > 0 ? configuredHeight : 420;
    const required = textarea.hasAttribute('required');

    if (required) {
        textarea.dataset.easyBlogHugerteRequired = 'true';
        textarea.removeAttribute('required');
    }

    const init = HugeRTE.init({
        target: textarea,
        base_url: baseUrl,
        suffix: '',
        skin: usesDarkScheme() ? 'oxide-dark' : 'oxide',
        content_css: usesDarkScheme() ? 'dark' : 'default',
        height,
        menubar: false,
        branding: false,
        statusbar: false,
        plugins: 'link lists',
        toolbar,
        xss_sanitization: true,
        allow_script_urls: false,
        allow_unsafe_link_target: false,
        link_default_protocol: 'https',
        content_style: 'body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 15px; line-height: 1.6; }',
        setup: (editor) => {
            editors.set(textarea, editor);
            editor.on('init', () => {
                textarea.value = editor.getContent();
            });
            editor.on('input change undo redo keyup', () => {
                textarea.value = editor.getContent();
                textarea.dispatchEvent(new Event('input', { bubbles: true }));
            });
        },
    });

    if (init && typeof init.catch === 'function') {
        init.catch(() => {
            textarea.dataset.easyBlogHugerte = 'error';
        });
    }
}

function initAllEditors(root = document) {
    root.querySelectorAll('textarea[data-easy-blog-hugerte]').forEach(initEditor);
}

function syncFormEditors(form) {
    form.querySelectorAll('textarea[data-easy-blog-hugerte]').forEach(syncEditor);
}

document.addEventListener('DOMContentLoaded', () => initAllEditors());
document.addEventListener('ea.collection.item-added', () => window.setTimeout(() => initAllEditors(), 50));
document.addEventListener('submit', (event) => {
    if (event.target instanceof HTMLFormElement) {
        syncFormEditors(event.target);
    }
}, true);
document.addEventListener('ea.form.submit', (event) => {
    const form = event.detail && event.detail.form;

    if (form instanceof HTMLFormElement) {
        syncFormEditors(form);
    }
});

if (document.readyState !== 'loading') {
    initAllEditors();
}
