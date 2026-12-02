/**
 * NexAI Vanilla JavaScript Interactions & Client-Side Validation
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Top Navigation Toggle
    const navToggle = document.getElementById('navMobileToggle');
    const primaryNav = document.getElementById('primaryNav');
    if (navToggle && primaryNav) {
        navToggle.addEventListener('click', () => {
            primaryNav.classList.toggle('open');
        });
    }

    // 2. Dashboard Sidebar Drawer Toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('dashboardSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebarToggle && sidebar) {
        const closeSidebar = () => {
            sidebar.classList.remove('open');
            if (backdrop) backdrop.classList.remove('open');
        };
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('open');
        });
        if (backdrop) {
            backdrop.addEventListener('click', closeSidebar);
        }
    }

    // 3. Dismissible Flash Alerts
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alert = btn.closest('.alert');
            if (alert) alert.remove();
        });
    });

    // 4. Password Visibility Toggle
    document.querySelectorAll('.password-toggle').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.previousElementSibling;
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            btn.textContent = isHidden ? 'Hide' : 'Show';
        });
    });

    // 5. Registration Role Switcher (Freelancer vs Client fields)
    const roleRadios = document.querySelectorAll('input[name="role"]');
    const orgFieldGroup = document.getElementById('orgFieldGroup');
    const primaryNameLabel = document.getElementById('primaryNameLabel');
    const primaryNameInput = document.getElementById('full_name');
    const orgInput = document.getElementById('organisation_name');

    if (roleRadios.length && orgFieldGroup) {
        const syncRoleFields = () => {
            const selected = document.querySelector('input[name="role"]:checked')?.value || 'FREELANCER';
            if (selected === 'CLIENT') {
                orgFieldGroup.style.display = 'block';
                if (orgInput) orgInput.required = true;
                if (primaryNameLabel) primaryNameLabel.textContent = 'Primary Contact Name';
                if (primaryNameInput) primaryNameInput.placeholder = 'e.g. Dr. Priya Menon';
            } else {
                orgFieldGroup.style.display = 'none';
                if (orgInput) orgInput.required = false;
                if (primaryNameLabel) primaryNameLabel.textContent = 'Full Name';
                if (primaryNameInput) primaryNameInput.placeholder = 'e.g. Kasun Rajapaksa';
            }
        };
        roleRadios.forEach((r) => r.addEventListener('change', syncRoleFields));
        syncRoleFields();
    }

    // 6. Confirmation Prompts for Sensitive Actions
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (e) => {
            const message = el.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
            if (!window.confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 7. Generic Client-Side Form Validation
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            let valid = true;
            form.querySelectorAll('.form-error.js-error').forEach((err) => err.remove());
            form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));

            const addError = (field, message) => {
                valid = false;
                field.classList.add('is-invalid');
                const span = document.createElement('span');
                span.className = 'form-error js-error';
                span.textContent = message;
                const holder = field.closest('.password-field') || field;
                holder.insertAdjacentElement('afterend', span);
            };

            form.querySelectorAll('input[required], select[required], textarea[required]').forEach((field) => {
                if (field.offsetParent === null) return; // skip hidden role-specific fields
                if (!field.value.trim()) {
                    addError(field, 'This field is required.');
                }
            });

            const emailField = form.querySelector('input[type="email"]');
            if (emailField && emailField.value.trim() !== '') {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(emailField.value.trim())) {
                    addError(emailField, 'Please enter a valid email address.');
                }
            }

            const pwField = form.querySelector('input[name="password"]');
            const confirmField = form.querySelector('input[name="confirm_password"]');
            if (pwField && confirmField && pwField.value !== '') {
                if (pwField.value.length < 8) {
                    addError(pwField, 'Password must be at least 8 characters long.');
                } else if (pwField.value !== confirmField.value) {
                    addError(confirmField, 'Passwords do not match.');
                }
            }

            form.querySelectorAll('input[type="number"][data-positive]').forEach((numField) => {
                if (numField.value !== '' && parseFloat(numField.value) <= 0) {
                    addError(numField, 'Value must be greater than zero.');
                }
            });

            if (!valid) {
                e.preventDefault();
            }
        });
    });

    // 8. Tabs (used in Admin / Proposals / Profiles)
    document.querySelectorAll('[data-tab-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const group = btn.closest('[data-tab-group]') || document;
            const targetId = btn.getAttribute('data-tab-target');
            group.querySelectorAll('[data-tab-target]').forEach((b) => b.classList.remove('active'));
            group.querySelectorAll('.tab-panel').forEach((p) => p.classList.remove('active'));
            btn.classList.add('active');
            const target = document.getElementById(targetId);
            if (target) target.classList.add('active');
        });
    });

    // 9. Modals
    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modal = document.getElementById(trigger.getAttribute('data-modal-open'));
            if (modal) modal.classList.add('open');
        });
    });
    document.querySelectorAll('[data-modal-close]').forEach((closer) => {
        closer.addEventListener('click', () => {
            const modal = closer.closest('.modal-overlay');
            if (modal) modal.classList.remove('open');
        });
    });
    document.querySelectorAll('.modal-overlay').forEach((overlay) => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.classList.remove('open');
        });
    });

    // 10. Live Client-Side Table / Card Filter
    document.querySelectorAll('[data-live-filter]').forEach((input) => {
        const selector = input.getAttribute('data-live-filter');
        input.addEventListener('input', () => {
            const query = input.value.trim().toLowerCase();
            document.querySelectorAll(selector).forEach((item) => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(query) ? '' : 'none';
            });
        });
    });

    // 11. Pure HTML5 Canvas Bar Chart Renderer (Zero External Libraries)
    document.querySelectorAll('canvas[data-bar-chart]').forEach((canvas) => {
        let payload;
        try {
            payload = JSON.parse(canvas.getAttribute('data-bar-chart'));
        } catch {
            return;
        }
        if (!payload || !Array.isArray(payload.labels) || payload.labels.length === 0) return;

        const ctx = canvas.getContext('2d');
        const width = canvas.width;
        const height = canvas.height;
        const padLeft = 48;
        const padRight = 20;
        const padTop = 22;
        const padBottom = 46;
        const chartW = width - padLeft - padRight;
        const chartH = height - padTop - padBottom;
        const maxVal = Math.max(...payload.values, 1);
        const barCount = payload.labels.length;
        const slotW = chartW / barCount;
        const barW = Math.min(46, slotW * 0.56);

        ctx.clearRect(0, 0, width, height);
        ctx.font = '12px Segoe UI, sans-serif';

        // Gridlines
        for (let i = 0; i <= 4; i++) {
            const y = padTop + (chartH / 4) * i;
            const val = Math.round(maxVal * (1 - i / 4));
            ctx.strokeStyle = '#e2e8f0';
            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(width - padRight, y);
            ctx.stroke();

            ctx.fillStyle = '#64748b';
            ctx.textAlign = 'right';
            ctx.fillText(String(val), padLeft - 8, y + 4);
        }

        // Bars
        const colors = ['#4f46e5', '#7c3aed', '#2563eb', '#0ea5e9', '#10b981', '#f59e0b'];
        payload.labels.forEach((label, idx) => {
            const val = Number(payload.values[idx] || 0);
            const barH = (val / maxVal) * chartH;
            const x = padLeft + slotW * idx + (slotW - barW) / 2;
            const y = padTop + chartH - barH;

            ctx.fillStyle = colors[idx % colors.length];
            ctx.beginPath();
            ctx.roundRect(x, y, barW, barH, [6, 6, 0, 0]);
            ctx.fill();

            ctx.fillStyle = '#0b132b';
            ctx.textAlign = 'center';
            ctx.fillText(String(val), x + barW / 2, Math.max(14, y - 6));

            ctx.fillStyle = '#475569';
            const shortLabel = label.length > 13 ? label.slice(0, 12) + '…' : label;
            ctx.fillText(shortLabel, x + barW / 2, height - 16);
        });
    });
});
