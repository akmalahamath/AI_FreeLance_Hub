/**
 * TalentAI - Main Frontend Interactions
 */
document.addEventListener('DOMContentLoaded', function () {
    // Mobile navbar toggle
    const navToggle = document.getElementById('navToggle');
    const mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            const isOpen = mainNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Dismissible flash alerts
    document.querySelectorAll('.alert-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const alert = btn.closest('.alert');
            if (alert) {
                alert.remove();
            }
        });
    });

    // Role switcher tabs on login & register pages
    const roleTabs = document.querySelectorAll('[data-role-tab]');
    const roleInput = document.getElementById('roleInput');
    if (roleTabs.length > 0 && roleInput) {
        roleTabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                const selectedRole = tab.getAttribute('data-role-tab');
                roleTabs.forEach(function (t) {
                    t.classList.remove('active');
                });
                tab.classList.add('active');
                roleInput.value = selectedRole;

                // Toggle role-specific fields on register page
                document.querySelectorAll('[data-role-fields]').forEach(function (block) {
                    const target = block.getAttribute('data-role-fields');
                    const active = target === selectedRole;
                    block.style.display = active ? '' : 'none';
                    block.querySelectorAll('input, select, textarea').forEach(function (el) {
                        if (el.hasAttribute('data-required-when-visible')) {
                            el.required = active;
                        }
                    });
                });
            });
        });
    }

    // Demo credential quick-fill on login page
    document.querySelectorAll('[data-demo-role]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const role = btn.getAttribute('data-demo-role');
            const email = btn.getAttribute('data-demo-email');
            const pass = btn.getAttribute('data-demo-pass');

            const targetTab = document.querySelector('[data-role-tab="' + role + '"]');
            if (targetTab) {
                targetTab.click();
            }
            const emailField = document.getElementById('loginEmail');
            const passField = document.getElementById('loginPassword');
            if (emailField) emailField.value = email;
            if (passField) passField.value = pass;
        });
    });
});
