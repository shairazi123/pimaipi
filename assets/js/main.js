/* Pimaipi Resepi — interaksi ringan tanpa rangka kerja */
(function () {
    'use strict';

    const $ = (sel, ctx = document) => ctx.querySelector(sel);
    const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

    /* ---------- Header ---------- */
    const header = $('#siteHeader');
    const backToTop = $('#backToTop');

    const onScroll = () => {
        const y = window.scrollY || document.documentElement.scrollTop;
        if (header) header.classList.toggle('is-scrolled', y > 8);
        if (backToTop) backToTop.classList.toggle('is-visible', y > 500);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (backToTop) {
        backToTop.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* ---------- Panel carian ---------- */
    const searchToggle = $('#searchToggle');
    const searchPanel = $('#searchPanel');
    if (searchToggle && searchPanel) {
        searchToggle.addEventListener('click', () => {
            const open = searchPanel.hasAttribute('hidden');
            searchPanel.toggleAttribute('hidden', !open);
            searchToggle.setAttribute('aria-expanded', String(open));
            if (open) {
                const input = $('input[type="search"]', searchPanel);
                if (input) setTimeout(() => input.focus(), 30);
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !searchPanel.hasAttribute('hidden')) {
                searchPanel.setAttribute('hidden', '');
                searchToggle.setAttribute('aria-expanded', 'false');
                searchToggle.focus();
            }
        });
    }

    /* ---------- Menu mudah alih ---------- */
    const menuToggle = $('#menuToggle');
    const mobileNav = $('#mobileNav');
    if (menuToggle && mobileNav) {
        menuToggle.addEventListener('click', () => {
            const open = mobileNav.hasAttribute('hidden');
            mobileNav.toggleAttribute('hidden', !open);
            menuToggle.setAttribute('aria-expanded', String(open));
            menuToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        });
    }

    /* ---------- Dropdown kategori (klik / papan kekunci) ---------- */
    const dropdown = $('.nav-dropdown');
    const dropBtn = $('.nav-drop-btn');
    if (dropdown && dropBtn) {
        dropBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const open = !dropdown.classList.contains('is-open');
            dropdown.classList.toggle('is-open', open);
            dropBtn.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target)) {
                dropdown.classList.remove('is-open');
                dropBtn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ---------- Flash ---------- */
    $$('.flash').forEach((flash) => {
        const close = $('.flash-close', flash);
        const dismiss = () => {
            flash.style.transition = 'opacity .2s ease, transform .2s ease';
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-4px)';
            setTimeout(() => flash.remove(), 220);
        };
        if (close) close.addEventListener('click', dismiss);
        setTimeout(dismiss, 6000);
    });

    /* ---------- Senarai bahan ---------- */
    const ingredientItems = $$('.ingredient-item input[type="checkbox"]');
    if (ingredientItems.length) {
        const fill = $('.progress-fill');
        const label = $('.progress-label');
        const update = () => {
            const checked = ingredientItems.filter((i) => i.checked).length;
            if (fill) fill.style.width = (checked / ingredientItems.length) * 100 + '%';
            if (label) label.textContent = checked + ' / ' + ingredientItems.length + ' bahan';
        };
        ingredientItems.forEach((input) => input.addEventListener('change', update));
        update();
    }

    /* ---------- Skala sajian ---------- */
    const scaler = $('[data-servings-scaler]');
    if (scaler) {
        const base = parseInt(scaler.dataset.baseServings || '2', 10) || 2;
        let current = base;
        const valueEl = $('.servings-value', scaler);
        const texts = $$('.ingredient-text');

        texts.forEach((el) => {
            el.dataset.original = el.textContent;
        });

        const fractions = { '¼': 0.25, '½': 0.5, '¾': 0.75, '⅓': 1 / 3, '⅔': 2 / 3, '⅛': 0.125, '⅜': 0.375, '⅝': 0.625, '⅞': 0.875 };

        const parseQty = (token) => {
            if (fractions[token] !== undefined) return fractions[token];
            if (/^\d+\s+\d+\/\d+$/.test(token)) {
                const parts = token.split(/\s+/);
                const frac = parts[1].split('/');
                return parseInt(parts[0], 10) + parseInt(frac[0], 10) / parseInt(frac[1], 10);
            }
            if (/^\d+\/\d+$/.test(token)) {
                const frac = token.split('/');
                return parseInt(frac[0], 10) / parseInt(frac[1], 10);
            }
            return parseFloat(String(token).replace(',', '.'));
        };

        const formatQty = (n) => {
            if (!isFinite(n)) return '';
            if (Math.abs(n - Math.round(n)) < 0.001) return String(Math.round(n));
            return String(Math.round(n * 100) / 100);
        };

        const scaleText = (text, ratio) => {
            if (ratio === 1) return text;
            let replaced = false;
            return text.replace(/^(\d+\s+\d+\/\d+|\d+\/\d+|\d+[.,]\d+|\d+|[¼½¾⅓⅔⅛⅜⅝⅞])(?=\s|$|[,.;])/u, (match, _p, offset) => {
                if (replaced) return match;
                const after = text.slice(offset + match.length).trimStart();
                // Jangan skala ukuran panjang atau suhu.
                if (/^(cm|mm|inci|°c|°f)\b/i.test(after)) return match;
                replaced = true;
                return formatQty(parseQty(match) * ratio);
            });
        };

        const render = () => {
            const ratio = current / base;
            if (valueEl) valueEl.textContent = current + ' orang';
            texts.forEach((el) => {
                el.textContent = scaleText(el.dataset.original, ratio);
            });
        };

        $$('[data-servings-minus]', scaler).forEach((btn) => btn.addEventListener('click', () => {
            current = Math.max(1, current - 1);
            render();
        }));
        $$('[data-servings-plus]', scaler).forEach((btn) => btn.addEventListener('click', () => {
            current = Math.min(24, current + 1);
            render();
        }));
    }

    /* ---------- Salin pautan ---------- */
    $$('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const original = btn.getAttribute('aria-label') || 'Salin pautan';
            try {
                await navigator.clipboard.writeText(window.location.href.split('#')[0]);
                btn.setAttribute('aria-label', 'Pautan disalin!');
                btn.classList.add('is-copied');
                const label = btn.querySelector('.copy-label');
                if (label) {
                    const before = label.textContent;
                    label.textContent = 'Disalin!';
                    setTimeout(() => { label.textContent = before; }, 1800);
                }
                setTimeout(() => btn.setAttribute('aria-label', original), 1800);
            } catch (err) {
                window.prompt('Salin pautan ini:', window.location.href);
            }
        });
    });

    /* ---------- Penilaian bintang ---------- */
    const ratingInput = $('.rating-input');
    if (ratingInput) {
        const recipeId = ratingInput.dataset.recipeId;
        const csrf = ratingInput.dataset.csrf;
        const endpoint = ratingInput.dataset.endpoint;
        const stars = $$('.rating-star', ratingInput);
        const scoreEl = $('.rating-score');
        const countEl = $('.rating-count-label');
        const hint = $('.rating-hint');
        let selected = parseInt(ratingInput.dataset.myRating || '0', 10) || 0;

        const paint = (n) => {
            stars.forEach((s) => {
                const v = parseInt(s.dataset.value, 10);
                s.classList.toggle('is-on', v <= n);
                s.setAttribute('aria-checked', String(v === n));
            });
        };

        stars.forEach((star) => {
            star.addEventListener('mouseenter', () => paint(parseInt(star.dataset.value, 10)));
            star.addEventListener('mouseleave', () => paint(selected));
            star.addEventListener('click', async () => {
                const value = parseInt(star.dataset.value, 10);
                selected = value;
                paint(value);
                if (hint) hint.textContent = 'Menyimpan penilaian…';
                try {
                    const res = await fetch(endpoint, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'fetch' },
                        body: JSON.stringify({ recipe_id: recipeId, rating: value, csrf_token: csrf }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal menyimpan.');
                    if (scoreEl) scoreEl.textContent = data.average.toFixed(1);
                    if (countEl) countEl.textContent = data.count + ' penilaian';
                    if (hint) hint.textContent = data.message || 'Terima kasih atas penilaian anda!';
                } catch (err) {
                    if (hint) hint.textContent = err.message || 'Maaf, penilaian tidak dapat disimpan.';
                }
            });
        });
    }

    /* ---------- Butang YTJT: aktif selepas 10 saat ---------- */
    $$('[data-ytjt-delay]').forEach((btn) => {
        const delay = (parseInt(btn.dataset.ytjtDelay, 10) || 10) * 1000;
        const small = btn.querySelector('.ytjt-fab-copy small');
        const originalSmall = small ? small.textContent : '';
        let remaining = Math.ceil(delay / 1000);

        btn.classList.add('is-delayed');
        btn.setAttribute('aria-disabled', 'true');
        if (small) small.textContent = 'Aktif dalam ' + remaining + 's';

        const blockClick = (e) => {
            if (btn.classList.contains('is-delayed')) {
                e.preventDefault();
                e.stopPropagation();
            }
        };
        btn.addEventListener('click', blockClick, true);

        const timer = window.setInterval(() => {
            remaining -= 1;
            if (remaining > 0 && small) {
                small.textContent = 'Aktif dalam ' + remaining + 's';
            }
        }, 1000);

        window.setTimeout(() => {
            window.clearInterval(timer);
            btn.classList.remove('is-delayed');
            btn.removeAttribute('aria-disabled');
            btn.setAttribute('aria-label', 'Buka YTJT — Yang Tahu Je Tahu di tab baharu');
            if (small) small.textContent = originalSmall || 'Yang Tahu Je Tahu';
        }, delay);
    });

    /* ---------- Dropdown auto-close selepas pilih ---------- */
    $$('.nav-dropdown-menu a').forEach((link) => {
        link.addEventListener('click', () => {
            if (dropdown) dropdown.classList.remove('is-open');
        });
    });
})();
