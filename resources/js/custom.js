document.addEventListener('DOMContentLoaded', function () {
    // Sidebar collapse toggle
    var sidebarCollapse = document.getElementById('sidebarCollapse');
    if (sidebarCollapse) {
        sidebarCollapse.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('active');
            document.getElementById('content').classList.toggle('active');
        });
    }

    // Sidebar dropdown toggle
    document.querySelectorAll('.sidebar-dropdown > a').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            var parent = this.parentElement;
            var submenu = parent.querySelector('ul');
            if (submenu) {
                var expanded = this.getAttribute('aria-expanded') === 'true';
                this.setAttribute('aria-expanded', !expanded);
                if (submenu.style.display === 'block') {
                    submenu.style.display = 'none';
                } else {
                    submenu.style.display = 'block';
                }
            }
        });
    });

    // Confirm dialogs
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.getAttribute('data-confirm') || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    // Form submit spinner
    document.querySelectorAll('form').forEach(function (form) {
        form.addEventListener('submit', function () {
            var btn = this.querySelector('[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Processing...';
            }
        });
    });

    // DataTables initialization
    if (window.$ && $.fn && $.fn.DataTable) {
        document.querySelectorAll('.datatable').forEach(function (table) {
            if (!$.fn.dataTable.isDataTable(table)) {
                $(table).DataTable({
                    pageLength: 25,
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
                    language: { search: 'Search:' }
                });
            }
        });
    }
});
