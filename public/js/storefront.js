/* =========================================================
   Ali Cut Peace — Storefront interactions
   Vanilla JS only. No build step.
   ========================================================= */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var body = document.body;

    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $$(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }
    function on(el, ev, fn) { if (el) el.addEventListener(ev, fn); }
    function csrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }
    function money(v) {
        var symbol = (window.SHOP && window.SHOP.money) ? window.SHOP.money : 'Rs.';
        var n = Number(v || 0);
        return symbol + ' ' + n.toLocaleString(undefined, { maximumFractionDigits: 0 });
    }

    /* ---------- Page loader ---------- */
    window.addEventListener('load', function () {
        var loader = $('#pageLoader');
        if (loader) {
            setTimeout(function () { loader.classList.add('is-hidden'); }, 260);
        }
    });
    // Safety fallback
    setTimeout(function () {
        var loader = $('#pageLoader');
        if (loader) loader.classList.add('is-hidden');
    }, 2600);

    /* ---------- Scroll progress + sticky header ---------- */
    var progress = $('#scrollProgress');
    var header = $('#siteHeader');
    function onScroll() {
        var h = document.documentElement;
        var max = h.scrollHeight - h.clientHeight;
        var pct = max > 0 ? (h.scrollTop / max) * 100 : 0;
        if (progress) progress.style.width = pct + '%';
        if (header) header.classList.toggle('is-scrolled', h.scrollTop > 20);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    /* ---------- Reveal on scroll ---------- */
    var revealEls = $$('.reveal');
    if (reduceMotion || !('IntersectionObserver' in window)) {
        revealEls.forEach(function (el) { el.classList.add('is-visible'); });
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach(function (el) { io.observe(el); });
    }

    /* ---------- Overlay helpers ---------- */
    var backdrop = $('#drawerBackdrop');
    var cartDrawer = $('#cartDrawer');
    var mobileMenu = $('#mobileMenu');
    var searchOverlay = $('#searchOverlay');

    function lockScroll() {
        if (cartDrawer && cartDrawer.classList.contains('is-open')) return body.classList.add('no-scroll');
        if (mobileMenu && mobileMenu.classList.contains('is-open')) return body.classList.add('no-scroll');
        if (searchOverlay && searchOverlay.classList.contains('is-open')) return body.classList.add('no-scroll');
        body.classList.remove('no-scroll');
    }
    function closeAll() {
        if (cartDrawer) cartDrawer.classList.remove('is-open');
        if (mobileMenu) mobileMenu.classList.remove('is-open');
        if (searchOverlay) searchOverlay.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-open');
        $$('.filter-panel.is-open').forEach(function (p) { p.classList.remove('is-open'); });
        lockScroll();
    }
    function openCart() {
        if (!cartDrawer) return;
        cartDrawer.classList.add('is-open');
        if (backdrop) backdrop.classList.add('is-open');
        lockScroll();
    }
    function openMenu() {
        if (!mobileMenu) return;
        mobileMenu.classList.add('is-open');
        if (backdrop) backdrop.classList.add('is-open');
        lockScroll();
    }
    function openSearch() {
        if (!searchOverlay) return;
        searchOverlay.classList.add('is-open');
        var input = searchOverlay.querySelector('input');
        if (input) setTimeout(function () { input.focus(); }, 120);
        lockScroll();
    }

    on(backdrop, 'click', closeAll);
    $$('[data-cart-open]').forEach(function (b) { on(b, 'click', openCart); });
    $$('[data-cart-close]').forEach(function (b) { on(b, 'click', closeAll); });
    $$('[data-mobile-menu]').forEach(function (b) { on(b, 'click', openMenu); });
    $$('[data-mobile-close]').forEach(function (b) { on(b, 'click', closeAll); });
    $$('[data-search-open]').forEach(function (b) { on(b, 'click', openSearch); });
    $$('[data-search-close]').forEach(function (b) { on(b, 'click', closeAll); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });

    /* ---------- Toasts ---------- */
    var toastStack = $('#toastStack');
    function toast(message, type) {
        if (!toastStack || !message) return;
        var el = document.createElement('div');
        el.className = 'shop-toast' + (type === 'error' ? ' error' : '');
        el.innerHTML = '<i class="bi ' + (type === 'error' ? 'bi-exclamation-circle' : 'bi-check-circle') + '"></i><span></span>';
        el.querySelector('span').textContent = message;
        toastStack.appendChild(el);
        setTimeout(function () {
            el.classList.add('is-out');
            setTimeout(function () { el.remove(); }, 400);
        }, 3400);
    }

    /* ---------- AJAX helper ---------- */
    function post(url, payload, method) {
        return fetch(url, {
            method: method || 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload || {})
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) {
                    var msg = data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Something went wrong.');
                    throw new Error(msg);
                }
                return data;
            });
        });
    }

    /* ---------- Cart state rendering ---------- */
    var onCartPage = !!$('.cart-layout');
    function applySummary(data) {
        if (!data || !data.summary) return;
        var s = data.summary;
        var countEls = [$('#cartCount'), $('#drawerCount')];
        countEls.forEach(function (el) {
            if (!el) return;
            el.textContent = el.id === 'drawerCount' ? '(' + s.count_label + ')' : s.count_label;
        });
        if (data.drawer_html && $('#cartDrawerBody')) {
            $('#cartDrawerBody').innerHTML = data.drawer_html;
        }
        if (onCartPage) {
            // Refresh the page to keep line totals, coupon state and totals exact.
            window.location.reload();
        }
    }

    function handleError(err) {
        toast(err.message || 'Something went wrong.', 'error');
    }

    /* ---------- Cart actions (drawer + cart page) ---------- */
    document.addEventListener('click', function (e) {
        var dec = e.target.closest('[data-cart-decrease]');
        var inc = e.target.closest('[data-cart-increase]');
        var rem = e.target.closest('[data-cart-remove]');
        var clr = e.target.closest('[data-cart-clear]');
        var cpRemove = e.target.closest('[data-coupon-remove]');

        if (dec || inc) {
            e.preventDefault();
            var btn = dec || inc;
            var key = btn.getAttribute(dec ? 'data-cart-decrease' : 'data-cart-increase');
            var input = document.querySelector('[data-cart-qty="' + key + '"]');
            var current = input ? parseFloat(input.value) || 0 : 0;
            var next = dec ? Math.max(0, current - 1) : current + 1;
            if (input) input.value = next;
            post(window.SHOP.updateUrl, { key: key, quantity: next }).then(applySummary).catch(handleError);
        }

        if (rem) {
            e.preventDefault();
            post(window.SHOP.removeUrl, { key: rem.getAttribute('data-cart-remove') }).then(function (data) {
                applySummary(data);
                toast(data.message || 'Item removed.');
            }).catch(handleError);
        }

        if (clr) {
            e.preventDefault();
            if (!confirm('Clear your entire bag?')) return;
            post(window.SHOP.cartUrl + '/clear').then(function (data) {
                applySummary(data);
                toast(data.message || 'Bag cleared.');
            }).catch(handleError);
        }

        if (cpRemove) {
            e.preventDefault();
            fetch(window.SHOP.couponUrl, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).then(function (r) { return r.json(); }).then(function (data) {
                applySummary(data);
                toast(data.message || 'Coupon removed.');
            }).catch(handleError);
        }
    });

    // Quantity inputs on cart page / drawer
    document.addEventListener('change', function (e) {
        var input = e.target.closest('[data-cart-qty]');
        if (!input) return;
        var qty = parseFloat(input.value) || 0;
        post(window.SHOP.updateUrl, { key: input.getAttribute('data-cart-qty'), quantity: qty }).then(applySummary).catch(handleError);
    });

    /* ---------- Coupon form ---------- */
    $$('[data-coupon-form]').forEach(function (form) {
        on(form, 'submit', function (e) {
            e.preventDefault();
            var input = form.querySelector('input[name="code"]');
            if (!input || !input.value.trim()) return;
            post(window.SHOP.couponUrl, { code: input.value.trim() }).then(function (data) {
                applySummary(data);
                toast(data.message || 'Coupon applied.');
            }).catch(handleError);
        });
    });

    /* ---------- Add to cart forms ---------- */
    $$('form[data-product-form]').forEach(function (form) {
        var qtyInput = form.querySelector('[data-qty-input]');
        var addBtn = form.querySelector('[data-add-btn]');
        var buyNow = form.querySelector('[data-buy-now]');
        var modeInput = form.querySelector('[data-mode-input]');
        var variantInput = form.querySelector('[data-variant-input]');
        var volumeHint = form.querySelector('[data-volume-hint]');
        var priceNow = document.getElementById('priceNow');
        var priceWas = document.getElementById('priceWas');
        var setPrice = parseFloat(form.getAttribute('data-set-price')) || 0;
        var setCompare = parseFloat(form.getAttribute('data-set-compare')) || 0;
        var piecePrice = parseFloat(form.getAttribute('data-piece-price')) || 0;
        var pieceCompare = parseFloat(form.getAttribute('data-piece-compare')) || 0;
        var setSize = parseFloat(form.getAttribute('data-set-size')) || 1;
        var allowPiece = form.getAttribute('data-allow-piece') === '1';
        var availSets = parseFloat(form.getAttribute('data-available-sets')) || 0;
        var availPieces = parseFloat(form.getAttribute('data-available-pieces')) || 0;
        var currentMode = modeInput ? modeInput.value : 'normal';
        var currentMax = currentMode === 'set' ? availSets : availPieces;

        function setPriceDisplay(now, was) {
            if (priceNow) priceNow.textContent = money(now);
            if (priceWas) {
                if (was && was > now) { priceWas.textContent = money(was); priceWas.style.display = ''; }
                else { priceWas.style.display = 'none'; }
            }
        }
        function setMax(max) {
            currentMax = Math.max(0, max);
            if (qtyInput) {
                qtyInput.max = Math.max(1, Math.floor(currentMax) || 1);
                if (parseFloat(qtyInput.value) > currentMax) qtyInput.value = Math.max(1, Math.floor(currentMax));
            }
        }

        function updateMode(mode) {
            currentMode = mode;
            if (modeInput) modeInput.value = mode;
            if (mode === 'set') {
                setPriceDisplay(setPrice, setCompare);
                setMax(availSets);
            } else if (mode === 'piece') {
                setPriceDisplay(piecePrice, pieceCompare);
                setMax(availPieces);
            } else if (mode === 'volume') {
                var checked = form.querySelector('input[name="volume_choice"]:checked');
                if (checked) {
                    setPriceDisplay(parseFloat(checked.getAttribute('data-price')) || 0, 0);
                    setMax(parseFloat(checked.getAttribute('data-stock')) || 0);
                }
            } else {
                setMax(availPieces);
            }
        }

        $$('[data-mode-choice]', form).forEach(function (radio) {
            on(radio, 'change', function () {
                $$('.mode-option', form).forEach(function (m) { m.classList.remove('active'); });
                var parent = radio.closest('.mode-option');
                if (parent) parent.classList.add('active');
                updateMode(radio.value);
            });
        });

        $$('input[name="volume_choice"]', form).forEach(function (radio) {
            on(radio, 'change', function () {
                if (variantInput) variantInput.value = radio.value;
                if (volumeHint) volumeHint.textContent = radio.getAttribute('data-label') || '';
                updateMode('volume');
            });
        });

        // Quantity steppers
        var minus = form.querySelector('[data-qty-minus]');
        var plus = form.querySelector('[data-qty-plus]');
        on(minus, 'click', function () {
            if (!qtyInput) return;
            var v = Math.max(1, (parseInt(qtyInput.value, 10) || 1) - 1);
            qtyInput.value = v;
        });
        on(plus, 'click', function () {
            if (!qtyInput) return;
            var v = (parseInt(qtyInput.value, 10) || 1) + 1;
            if (currentMax && v > currentMax) v = Math.max(1, Math.floor(currentMax));
            qtyInput.value = v;
        });

        if (currentMode === 'volume') {
            var firstChecked = form.querySelector('input[name="volume_choice"]:checked');
            if (firstChecked) updateMode('volume');
        }

        function submit(redirect) {
            if (!addBtn) return;
            var payload = {
                product_id: form.querySelector('input[name="product_id"]').value,
                variant_id: variantInput ? variantInput.value : null,
                mode: modeInput ? modeInput.value : 'normal',
                quantity: qtyInput ? qtyInput.value : 1
            };
            addBtn.disabled = true;
            var original = addBtn.innerHTML;
            addBtn.innerHTML = '<span>Adding…</span>';
            post(window.SHOP.addUrl, payload).then(function (data) {
                addBtn.disabled = false;
                addBtn.innerHTML = original;
                applySummary(data);
                toast(data.message || 'Added to your bag.');
                if (redirect) {
                    window.location.href = window.SHOP.cartUrl;
                } else {
                    openCart();
                }
            }).catch(function (err) {
                addBtn.disabled = false;
                addBtn.innerHTML = original;
                handleError(err);
            });
        }

        on(form, 'submit', function (e) {
            e.preventDefault();
            submit(false);
        });
        on(buyNow, 'click', function (e) {
            e.preventDefault();
            submit(true);
        });
    });

    /* ---------- Product gallery ---------- */
    var galleryImage = document.getElementById('galleryImage');
    $$('[data-gallery-thumb]').forEach(function (thumb) {
        on(thumb, 'click', function () {
            var src = thumb.getAttribute('data-gallery-thumb');
            if (galleryImage && src) galleryImage.src = src;
            $$('[data-gallery-thumb]').forEach(function (t) { t.classList.remove('active'); });
            thumb.classList.add('active');
        });
    });

    /* ---------- Hero slider ---------- */
    var slider = document.querySelector('[data-hero-slider]');
    if (slider) {
        var slides = $$('[data-hero-slide]', slider);
        var dots = $$('[data-hero-dot]', slider);
        var index = 0;
        var timer = null;
        function show(i) {
            index = (i + slides.length) % slides.length;
            slides.forEach(function (s, n) { s.classList.toggle('active', n === index); });
            dots.forEach(function (d, n) { d.classList.toggle('active', n === index); });
        }
        function start() {
            if (slides.length < 2 || reduceMotion) return;
            timer = setInterval(function () { show(index + 1); }, 6500);
        }
        dots.forEach(function (dot, i) {
            on(dot, 'click', function () {
                clearInterval(timer);
                show(i);
                start();
            });
        });
        start();
    }

    /* ---------- Newsletter ---------- */
    $$('[data-ajax-newsletter]').forEach(function (form) {
        on(form, 'submit', function (e) {
            e.preventDefault();
            var input = form.querySelector('input[name="email"]');
            if (!input || !input.value.trim()) return;
            post(form.action, { email: input.value.trim() }).then(function (data) {
                toast(data.message || 'Subscribed.');
                input.value = '';
            }).catch(handleError);
        });
    });

    /* ---------- Mobile filter panel ---------- */
    var filterToggle = $('[data-filter-toggle]');
    var filterPanel = $('#filterPanel');
    on(filterToggle, 'click', function () {
        if (!filterPanel) return;
        filterPanel.classList.add('is-open');
        if (backdrop) backdrop.classList.add('is-open');
        body.classList.add('no-scroll');
    });

    /* ---------- Checkout ---------- */
    var checkoutForm = $('#checkoutForm');
    if (checkoutForm && window.CHECKOUT) {
        var citySelect = $('#citySelect');
        var shippingEl = $('#checkoutShipping');
        var totalEl = $('#checkoutTotal');
        var cfg = window.CHECKOUT;

        function recalc() {
            var city = citySelect ? citySelect.value : '';
            var rate = null;
            if (city && cfg.cityRates && Object.prototype.hasOwnProperty.call(cfg.cityRates, city)) {
                rate = parseFloat(cfg.cityRates[city]);
            }
            var net = Math.max(0, (cfg.subtotal || 0) - (cfg.discount || 0));
            var shipping;
            if (cfg.threshold && net >= cfg.threshold) shipping = 0;
            else if (rate !== null && !isNaN(rate)) shipping = rate;
            else shipping = cfg.flat || 0;

            if (shippingEl) shippingEl.textContent = shipping > 0 ? money(shipping) : 'Free';
            if (totalEl) totalEl.textContent = money(net + shipping);
        }
        on(citySelect, 'change', recalc);
        recalc();

        function togglePaymentDetails() {
            var selected = checkoutForm.querySelector('[data-payment-option]:checked');
            var value = selected ? selected.value : '';
            $$('.payment-option', checkoutForm).forEach(function (opt) {
                var input = opt.querySelector('input');
                opt.classList.toggle('active', input && input.checked);
            });
            var bank = $('[data-bank-details]');
            var online = $('[data-online-details]');
            if (bank) bank.classList.toggle('is-visible', value === 'Bank Transfer');
            if (online) online.classList.toggle('is-visible', value === 'Online Payment');
        }
        $$('[data-payment-option]', checkoutForm).forEach(function (radio) {
            on(radio, 'change', togglePaymentDetails);
        });
        togglePaymentDetails();

        var placeBtn = checkoutForm.querySelector('[data-place-order]');
        on(checkoutForm, 'submit', function () {
            if (placeBtn) {
                placeBtn.disabled = true;
                placeBtn.textContent = 'Placing order…';
            }
        });
    }

    /* ---------- Auto-dismiss server alerts ---------- */
    $$('.shop-alert').forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity .5s, transform .5s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-6px)';
            setTimeout(function () { alert.remove(); }, 500);
        }, 6000);
    });
})();
