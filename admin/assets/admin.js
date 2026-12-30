(function () {
    'use strict';

    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

    /* Sidebar */
    const sidebar = $('#adminSidebar');
    const backdrop = $('#sidebarBackdrop');
    const openBtn = $('#sidebarOpen');
    const closeBtn = $('#sidebarClose');

    const openSidebar = () => {
        if (sidebar) sidebar.classList.add('is-open');
        if (backdrop) backdrop.removeAttribute('hidden');
    };
    const closeSidebar = () => {
        if (sidebar) sidebar.classList.remove('is-open');
        if (backdrop) backdrop.setAttribute('hidden', '');
    };
    if (openBtn) openBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSidebar(); });

    /* Sahkan tindakan */
    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm || 'Teruskan?')) {
                e.preventDefault();
            }
        });
    });

    /* Salin teks */
    $$('[data-copy-target]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const target = document.querySelector(btn.dataset.copyTarget);
            if (!target) return;
            const text = target.value || target.textContent || '';
            try {
                await navigator.clipboard.writeText(text.trim());
            } catch (err) {
                const tmp = document.createElement('textarea');
                tmp.value = text.trim();
                document.body.appendChild(tmp);
                tmp.select();
                document.execCommand('copy');
                tmp.remove();
            }
            const original = btn.textContent;
            btn.textContent = 'Disalin!';
            setTimeout(() => { btn.textContent = original; }, 1600);
        });
    });

    $$('.copy-code').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const code = btn.parentElement.querySelector('code') || btn.parentElement;
            try {
                await navigator.clipboard.writeText(code.innerText.trim());
                btn.textContent = 'Disalin!';
                setTimeout(() => { btn.textContent = 'Salin'; }, 1600);
            } catch (err) { /* abaikan */ }
        });
    });

    /* Pratonton gambar */
    $$('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const img = document.querySelector(input.dataset.preview);
            if (!img || !input.files || !input.files[0]) return;
            const file = input.files[0];
            if (!file.type.startsWith('image/')) return;
            img.src = URL.createObjectURL(file);
        });
    });

    /* Pratetap pembekal AI */
    const provider = $('#aiProvider');
    if (provider) {
        const update = () => {
            const opt = provider.options[provider.selectedIndex];
            const base = opt.dataset.base || '';
            const model = opt.dataset.model || '';
            const baseInput = $('#aiBaseUrl');
            const modelInput = $('#aiModel');
            if (baseInput && base) {
                baseInput.value = base;
            }
            if (modelInput && model) {
                modelInput.value = model;
            }
        };
        provider.addEventListener('change', update);
    }

    /* Model gambar ikut pembekal gambar */
    const imageProvider = $('#aiImageProvider');
    if (imageProvider) {
        const imageModel = $('#aiImageModel');
        const defaults = { openai: 'gpt-image-1', gemini: 'gemini-3.1-flash-image' };
        const known = ['gpt-image-1', 'gemini-2.5-flash-image', 'gemini-3.1-flash-image', 'gemini-3.1-flash-lite-image', 'gemini-3-pro-image', 'imagen-3.0-generate-002', ''];
        imageProvider.addEventListener('change', () => {
            const wanted = defaults[imageProvider.value];
            if (imageModel && wanted && known.includes(imageModel.value)) {
                imageModel.value = wanted;
            }
        });
    }

    /* Kira aksara */
    $$('[data-counter]').forEach((field) => {
        const out = document.querySelector(field.dataset.counter);
        if (!out) return;
        const update = () => { out.textContent = field.value.length; };
        field.addEventListener('input', update);
        update();
    });
})();
