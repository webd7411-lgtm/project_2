/**
 * Ali Cut Peace — Global UI & Motion Helpers (Phase 2)
 * Zero dependencies. No build step.
 *
 * Usage:
 *   ACP.toast('Saved successfully', 'success');
 *   ACP.toast('Something went wrong', 'danger', { title: 'Error', duration: 6000 });
 *   ACP.countUp();            // animates [data-countup] + .stat-card-amount-lg
 *   ACP.loading(button, true);
 *
 * Respects prefers-reduced-motion.
 */
(function () {
    'use strict';

    var reduceMotion = !!(window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    var TOAST_ICONS = {
        success: 'bi-check-circle-fill',
        danger: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-circle-fill',
        info: 'bi-info-circle-fill'
    };

    var TOAST_TITLES = {
        success: 'Success',
        danger: 'Error',
        warning: 'Warning',
        info: 'Info'
    };

    var toastStack = null;

    function ensureToastStack() {
        if (toastStack && document.body.contains(toastStack)) {
            return toastStack;
        }
        toastStack = document.getElementById('acpToastStack');
        if (!toastStack) {
            toastStack = document.createElement('div');
            toastStack.id = 'acpToastStack';
            toastStack.className = 'acp-toast-stack';
            toastStack.setAttribute('aria-live', 'polite');
            toastStack.setAttribute('aria-atomic', 'false');
            document.body.appendChild(toastStack);
        }
        return toastStack;
    }

    function dismissToast(el) {
        if (!el || el.classList.contains('acp-toast-out')) return;
        el.classList.add('acp-toast-out');
        window.setTimeout(function () {
            if (el.parentNode) el.parentNode.removeChild(el);
        }, reduceMotion ? 0 : 220);
    }

    function toast(message, type, options) {
        if (!message) return null;

        type = TOAST_ICONS[type] ? type : 'info';
        options = options || {};

        var duration = typeof options.duration === 'number' ? options.duration : 4000;
        var title = options.title || TOAST_TITLES[type];

        var stack = ensureToastStack();

        var el = document.createElement('div');
        el.className = 'acp-toast acp-toast-' + type;
        el.setAttribute('role', type === 'danger' ? 'alert' : 'status');

        var icon = document.createElement('span');
        icon.className = 'acp-toast-icon';
        icon.innerHTML = '<i class="bi ' + TOAST_ICONS[type] + '"></i>';

        var body = document.createElement('div');
        body.className = 'acp-toast-body';

        var titleEl = document.createElement('div');
        titleEl.className = 'acp-toast-title';
        titleEl.textContent = title;

        var msgEl = document.createElement('div');
        msgEl.className = 'acp-toast-msg';
        msgEl.textContent = String(message);

        body.appendChild(titleEl);
        body.appendChild(msgEl);

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'acp-toast-close';
        close.setAttribute('aria-label', 'Close');
        close.innerHTML = '<i class="bi bi-x-lg"></i>';
        close.addEventListener('click', function () { dismissToast(el); });

        var bar = document.createElement('span');
        bar.className = 'acp-toast-bar';
        bar.style.setProperty('--acp-toast-life', duration + 'ms');

        el.appendChild(icon);
        el.appendChild(body);
        el.appendChild(close);
        el.appendChild(bar);

        stack.appendChild(el);

        var timer = window.setTimeout(function () { dismissToast(el); }, duration);

        // Pause auto-dismiss while hovering (keeps messages readable)
        el.addEventListener('mouseenter', function () {
            window.clearTimeout(timer);
            bar.style.animationPlayState = 'paused';
        });

        el.addEventListener('mouseleave', function () {
            bar.style.animationPlayState = 'running';
            timer = window.setTimeout(function () { dismissToast(el); }, Math.min(duration, 2500));
        });

        return el;
    }

    function countUp(root) {
        if (reduceMotion) return;

        var scope = root || document;
        var els = scope.querySelectorAll('[data-countup], .stat-card-amount-lg');

        Array.prototype.forEach.call(els, function (el) {
            if (el.getAttribute('data-acp-counted') === '1') return;
            el.setAttribute('data-acp-counted', '1');

            var raw = (el.textContent || '').trim();
            var match = raw.match(/-?\d[\d,]*\.?\d*/);
            if (!match) return;

            var value = parseFloat(match[0].replace(/,/g, ''));
            if (!isFinite(value) || value === 0) return;

            var prefix = raw.slice(0, match.index);
            var suffix = raw.slice(match.index + match[0].length);
            var decimals = (match[0].split('.')[1] || '').length;
            var duration = parseInt(el.getAttribute('data-countup-duration'), 10) || 900;
            var start = null;

            function frame(now) {
                if (start === null) start = now;
                var progress = Math.min((now - start) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                var current = value * eased;

                el.textContent = prefix +
                    current.toLocaleString('en-US', {
                        minimumFractionDigits: decimals,
                        maximumFractionDigits: decimals
                    }) + suffix;

                if (progress < 1) {
                    window.requestAnimationFrame(frame);
                } else {
                    el.textContent = raw;
                }
            }

            window.requestAnimationFrame(frame);
        });
    }

    function staggerRows() {
        if (reduceMotion) return;

        var rows = document.querySelectorAll('#content .row');
        Array.prototype.forEach.call(rows, function (row) {
            if (row.children.length > 8) return;
            if (!row.querySelector('.stat-card-v2')) return;
            row.classList.add('acp-stagger');
        });
    }

    function initReveal() {
        var els = document.querySelectorAll('[data-reveal]');
        if (!els.length) return;

        if (reduceMotion || !('IntersectionObserver' in window)) {
            Array.prototype.forEach.call(els, function (el) {
                el.classList.add('acp-reveal', 'acp-revealed');
            });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('acp-revealed');
                observer.unobserve(entry.target);
            });
        }, {
            rootMargin: '0px 0px -8% 0px',
            threshold: 0.08
        });

        Array.prototype.forEach.call(els, function (el) {
            el.classList.add('acp-reveal');
            observer.observe(el);
        });
    }

    /**
     * Progressive enhancement: session flash alerts (server-rendered) become
     * premium toasts. If JS is disabled, the alert stays visible.
     */
    function enhanceFlash() {
        var alerts = document.querySelectorAll('[data-acp-flash]');
        Array.prototype.forEach.call(alerts, function (el) {
            var type = el.getAttribute('data-acp-flash') || 'info';
            if (type === 'error') type = 'danger';

            var clone = el.cloneNode(true);
            Array.prototype.forEach.call(
                clone.querySelectorAll('.btn-close, i'),
                function (node) { node.parentNode.removeChild(node); }
            );

            var message = (clone.textContent || '').replace(/\s+/g, ' ').trim();
            if (message) {
                toast(message, type, {
                    title: type === 'danger' ? 'Error' : 'Success',
                    duration: 6000
                });
            }

            el.parentNode.removeChild(el);
        });
    }

    function loading(element, on) {
        if (!element) return;
        element.classList.toggle('acp-loading', !!on);
        element.disabled = !!on;
    }

    function init() {
        enhanceFlash();
        staggerRows();
        countUp(document);
        initReveal();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.ACP = {
        toast: toast,
        countUp: countUp,
        reveal: initReveal,
        loading: loading
    };
})();
