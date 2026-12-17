/* ==========================================================================
   Ali Cut Peace — PWA Install Manager (Add to Home Screen — Zero APK)
   Registers /sw.js, handles native beforeinstallprompt on Android/Chrome/Edge,
   and shows a clean guided prompt on iOS Safari or HTTP fallback.
   ========================================================================== */
(function () {
    'use strict';

    var deferredPrompt = null;
    var isStandalone =
        window.matchMedia('(display-mode: standalone)').matches ||
        window.navigator.standalone === true;

    var isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent || '');
    var isSafari = /^((?!chrome|android).)*safari/i.test(window.navigator.userAgent || '');

    // Register Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }

    function getInstallButtons() {
        return Array.from(document.querySelectorAll('[data-acp-install-btn]'));
    }

    function showInstallUI() {
        if (isStandalone) return;
        getInstallButtons().forEach(function (btn) {
            btn.classList.remove('d-none');
        });
        var banner = document.getElementById('acpInstallBanner');
        var dismissed = false;
        try { dismissed = localStorage.getItem('acp-install-dismissed') === '1'; } catch (e) {}
        if (banner && !dismissed) {
            banner.classList.add('is-visible');
        }
    }

    function hideInstallUI() {
        getInstallButtons().forEach(function (btn) {
            btn.classList.add('d-none');
        });
        var banner = document.getElementById('acpInstallBanner');
        if (banner) banner.classList.remove('is-visible');
    }

    function openGuideModal() {
        var existing = document.getElementById('acpPwaGuideModal');
        if (!existing) {
            var html =
                '<div class="modal fade" id="acpPwaGuideModal" tabindex="-1" aria-hidden="true">' +
                    '<div class="modal-dialog modal-dialog-centered">' +
                        '<div class="modal-content">' +
                            '<div class="modal-header" style="background:linear-gradient(135deg,#0b1629,#162c4d);color:#fff;border-bottom:2px solid rgba(212,175,55,0.45);">' +
                                '<h6 class="modal-title fw-bold mb-0 text-white"><i class="bi bi-phone-fill text-warning me-2"></i>Install Mobile App</h6>' +
                                '<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>' +
                            '</div>' +
                            '<div class="modal-body p-3">' +
                                '<p class="small text-muted mb-3">Koi APK download karne ki zaroorat nahi — seedha apne mobile ki Home Screen par app icon add karein:</p>' +
                                (isIos
                                    ? '<ol class="small ps-3 mb-0 d-flex flex-column gap-2">' +
                                          '<li>Safari ke neeche <strong>Share</strong> <i class="bi bi-box-arrow-up text-primary"></i> icon par tap karein.</li>' +
                                          '<li>Neeche scroll karke <strong>"Add to Home Screen"</strong> select karein.</li>' +
                                          '<li>Upar right par <strong>"Add"</strong> par tap karein — App icon home screen par aa jayega!</li>' +
                                      '</ol>'
                                    : '<ol class="small ps-3 mb-0 d-flex flex-column gap-2">' +
                                          '<li>Browser ke upar right corner me <strong>Menu (⋮)</strong> par tap karein.</li>' +
                                          '<li><strong>"Add to Home screen"</strong> ya <strong>"Install app"</strong> par tap karein.</li>' +
                                          '<li><strong>"Install / Add"</strong> confirm karein — Full screen app ready!</li>' +
                                      '</ol>') +
                            '</div>' +
                            '<div class="modal-footer py-2">' +
                                '<button type="button" class="btn btn-primary btn-sm px-4" data-bs-dismiss="modal">Samajh Aa Gaya</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            document.body.insertAdjacentHTML('beforeend', html);
            existing = document.getElementById('acpPwaGuideModal');
        }
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(existing).show();
        }
    }

    function triggerInstall() {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then(function (choice) {
                if (choice && choice.outcome === 'accepted') {
                    hideInstallUI();
                }
                deferredPrompt = null;
            }).catch(function () {});
        } else {
            openGuideModal();
        }
    }

    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        showInstallUI();
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        hideInstallUI();
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (isStandalone) {
            document.documentElement.classList.add('acp-standalone-app');
            hideInstallUI();
            return;
        }

        // Always show the Install App button on mobile (even on iOS Safari or local HTTP where beforeinstallprompt doesn't auto-fire)
        if (window.innerWidth <= 991 || (isIos && isSafari)) {
            showInstallUI();
        }

        document.addEventListener('click', function (e) {
            var installTrigger = e.target.closest('[data-acp-install-btn]');
            if (installTrigger) {
                e.preventDefault();
                triggerInstall();
                return;
            }
            var dismissBtn = e.target.closest('[data-acp-install-dismiss]');
            if (dismissBtn) {
                try { localStorage.setItem('acp-install-dismissed', '1'); } catch (err) {}
                var banner = document.getElementById('acpInstallBanner');
                if (banner) banner.classList.remove('is-visible');
            }
        });
    });
})();
