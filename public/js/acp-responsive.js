(function () {
    'use strict';

    var menuButton = document.querySelector('[data-acp-mobile-menu]');
    var sidebarToggle = document.getElementById('sidebarCollapse');
    var sidebar = document.getElementById('sidebar');
    var backdrop = document.getElementById('sidebarBackdrop');

    if (menuButton && sidebarToggle) {
        menuButton.addEventListener('click', function () {
            sidebarToggle.click();
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth < 1280) return;

        if (sidebar) sidebar.classList.remove('active', 'show');
        if (backdrop) backdrop.classList.remove('active', 'show');
        document.body.classList.remove('sidebar-open');
    });
})();
