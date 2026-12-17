/**
 * Global number formatting (commas / thousands separator).
 *
 * - Number inputs: 1000 -> 1,000 as you type (input ko text + inputmode bana kar).
 * - parseFloat()/parseInt() commas ko ignore karte hain, is liye har purana hisab
 *   (POS totals, purchase/sale rows, returns) bina break hue chalta rehta hai.
 * - Form submit / FormData / form.submit() par commas hata kar server ko raw
 *   number jata hai, taake Laravel validation fail na ho.
 * - window.fmtNum(value, decimals) dynamic totals ke liye.
 * - data-no-format attribute wale inputs ko chhoda jata hai.
 */
(function () {
    'use strict';

    if (window.__numberFormatLoaded) {
        return;
    }
    window.__numberFormatLoaded = true;

    var nativeParseFloat = window.parseFloat;
    var nativeParseInt = window.parseInt;

    function stripCommas(value) {
        return typeof value === 'string' ? value.replace(/,/g, '') : value;
    }

    window.parseFloat = function (value) {
        return nativeParseFloat(stripCommas(value));
    };

    window.parseInt = function (value, radix) {
        return nativeParseInt(stripCommas(value), radix);
    };

    window.numValue = function (value) {
        if (typeof value === 'number') {
            return isFinite(value) ? value : 0;
        }
        var parsed = nativeParseFloat(stripCommas(String(value == null ? '' : value)));
        return isFinite(parsed) ? parsed : 0;
    };

    /**
     * 1234.5 -> "1,234.50" (decimals default 2)
     */
    window.fmtNum = function (value, decimals) {
        var places = (decimals === undefined || decimals === null) ? 2 : Math.max(0, parseInt(decimals, 10) || 0);
        return window.numValue(value).toLocaleString('en-US', {
            minimumFractionDigits: places,
            maximumFractionDigits: places
        });
    };

    /**
     * Quantity ke liye: 10 -> "10", 10.5 -> "10.5", 10.25 -> "10.25"
     */
    window.fmtQty = function (value) {
        var number = window.numValue(value);
        var decimals = Math.abs(number - Math.round(number)) < 0.000001 ? 0 : 2;
        return number.toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: 2
        });
    };

    /**
     * Ek input ko formatted value assign karo (programmatic calculations ke liye).
     */
    window.setNumValue = function (element, value, decimals) {
        if (!element) {
            return;
        }
        if (typeof element === 'string') {
            element = document.getElementById(element);
        }
        if (!element) {
            return;
        }
        element.value = window.fmtNum(value, decimals === undefined ? 2 : decimals);
    };

    function formatRaw(raw) {
        raw = String(raw == null ? '' : raw);
        if (raw === '') {
            return '';
        }

        var negative = raw.charAt(0) === '-';
        if (negative) {
            raw = raw.slice(1);
        }

        var firstDot = raw.indexOf('.');
        var intPart = firstDot === -1 ? raw : raw.slice(0, firstDot);
        var decPart = firstDot === -1 ? null : raw.slice(firstDot + 1);

        intPart = intPart.replace(/[^\d]/g, '');
        intPart = intPart.replace(/^0+(?=\d)/, '');
        if (decPart !== null) {
            decPart = decPart.replace(/[^\d]/g, '');
        }

        var grouped = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        var result = grouped;
        if (decPart !== null) {
            result += '.' + decPart;
        }
        if (negative) {
            result = '-' + result;
        }

        return result;
    }

    function countDigits(text) {
        var matches = String(text || '').match(/\d/g);
        return matches ? matches.length : 0;
    }

    function caretAfterDigits(value, digitCount) {
        var position = 0;
        var seen = 0;
        while (position < value.length && seen < digitCount) {
            if (/\d/.test(value.charAt(position))) {
                seen++;
            }
            position++;
        }
        return position;
    }

    function isFormattable(element) {
        if (!element || element.tagName !== 'INPUT') {
            return false;
        }
        if (element.hasAttribute('data-no-format') || element.dataset.noFormat === '1') {
            return false;
        }
        return element.type === 'number' || element.classList.contains('num-input');
    }

    function setupInput(element) {
        if (!element || element.tagName !== 'INPUT' || element.dataset.numReady === '1') {
            return;
        }
        if (element.hasAttribute('data-no-format')) {
            return;
        }
        if (element.type !== 'number' && !element.classList.contains('num-input')) {
            return;
        }

        element.dataset.numReady = '1';
        element.classList.add('num-input');

        if (element.type === 'number') {
            // type="number" me commas allowed nahi hote, is liye text input bana dete hain.
            element.type = 'text';
            element.setAttribute('inputmode', 'decimal');
            if (!element.hasAttribute('autocomplete')) {
                element.setAttribute('autocomplete', 'off');
            }
        }

        if (element.value !== '') {
            element.value = formatRaw(element.value);
        }
    }

    function formatLiveInput(element) {
        if (!isFormattable(element)) {
            return;
        }

        setupInput(element);

        var raw = element.value;
        if (raw === '' || /^-?\.?$/.test(raw)) {
            return;
        }

        var digitsBefore = countDigits(raw.slice(0, element.selectionStart || 0));
        var formatted = formatRaw(raw);

        if (formatted === raw) {
            return;
        }

        element.value = formatted;
        try {
            var position = caretAfterDigits(formatted, digitsBefore);
            element.setSelectionRange(position, position);
        } catch (error) {
            // Kuch input types selection support nahi karte; ignore.
        }
    }

    function rawValueOf(element) {
        return String(element.value == null ? '' : element.value).replace(/,/g, '');
    }

    function sanitizeForm(form) {
        if (!form || form.nodeType !== 1) {
            return;
        }
        form.querySelectorAll('input.num-input').forEach(function (element) {
            var raw = rawValueOf(element);
            if (element.value !== raw) {
                element.value = raw;
            }
        });
    }

    window.sanitizeNumberForm = sanitizeForm;

    function setupAll(root) {
        if (!root || !root.querySelectorAll) {
            return;
        }
        root.querySelectorAll('input[type="number"], input.num-input').forEach(setupInput);
    }

    // Purane forms jo form.submit() se submit hote hain, un ke liye bhi safe.
    var nativeFormSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        sanitizeForm(this);
        return nativeFormSubmit.apply(this, arguments);
    };

    // Ajax wale forms (new FormData(form)) ke liye bhi commas remove.
    var NativeFormData = window.FormData;
    if (NativeFormData) {
        window.FormData = function FormData(form, submitter) {
            if (form && form.nodeType === 1) {
                sanitizeForm(form);
            }
            return submitter && NativeFormData.prototype.constructor
                ? new NativeFormData(form, submitter)
                : new NativeFormData(form);
        };
        window.FormData.prototype = NativeFormData.prototype;
    }

    // Native submit event capture phase: page ke apne handlers se pehle values saaf.
    document.addEventListener('submit', function (event) {
        if (event.target && event.target.tagName === 'FORM') {
            sanitizeForm(event.target);
        }
    }, true);

    // Focus par dynamic (baad me bane) number inputs ko text me convert karo.
    document.addEventListener('focusin', function (event) {
        if (isFormattable(event.target)) {
            setupInput(event.target);
        }
    }, true);

    // Capture phase me format karo, taake page calculations ko numeric value mile.
    document.addEventListener('input', function (event) {
        if (isFormattable(event.target)) {
            formatLiveInput(event.target);
        }
    }, true);

    function boot() {
        setupAll(document);

        if (window.MutationObserver) {
            var observer = new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    mutation.addedNodes.forEach(function (node) {
                        if (node.nodeType !== 1) {
                            return;
                        }
                        if (node.matches && node.matches('input[type="number"]')) {
                            setupInput(node);
                        }
                        setupAll(node);
                    });
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
