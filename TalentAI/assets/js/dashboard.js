/**
 * TalentAI - Dashboard Interactions & Confirmations
 */
document.addEventListener('DOMContentLoaded', function () {
    const sidebarToggle = document.getElementById('sidebarMobileToggle');
    const sidebar = document.getElementById('dashboardSidebar');

    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
        });
    }

    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (event) {
            const msg = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // Live table quick filter if present
    const tableFilter = document.getElementById('tableQuickSearch');
    if (tableFilter) {
        tableFilter.addEventListener('input', function () {
            const query = tableFilter.value.toLowerCase().trim();
            document.querySelectorAll('.filterable-table tbody tr').forEach(function (row) {
                const text = row.textContent.toLowerCase();
                row.style.display = text.indexOf(query) !== -1 ? '' : 'none';
            });
        });
    }
});
