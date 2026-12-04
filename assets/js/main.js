/**
 * AgriAssist - Main Frontend JavaScript
 *
 * Handles public navbar behavior, password visibility toggles, and UI form feedback.
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {
    // Collapse mobile navbar after clicking a link
    const navbarCollapse = document.getElementById('mainNavbar');
    if (navbarCollapse && typeof bootstrap !== 'undefined') {
        const navLinks = navbarCollapse.querySelectorAll('.nav-link');
        navLinks.forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992 && navbarCollapse.classList.contains('show')) {
                    bootstrap.Collapse.getOrCreateInstance(navbarCollapse).hide();
                }
            });
        });
    }

    // Password visibility toggle buttons
    document.querySelectorAll('.password-toggle-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isPassword = input.getAttribute('type') === 'password';
            input.setAttribute('type', isPassword ? 'text' : 'password');

            const icon = btn.querySelector('i');
            if (icon) {
                icon.classList.toggle('bi-eye', !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            }
        });
    });

    // Visual-only validation preview for Phase 3 auth forms
    document.querySelectorAll('.needs-ui-validation').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            form.classList.add('was-validated');

            const password = form.querySelector('#regPassword');
            const confirmPassword = form.querySelector('#regConfirmPassword');
            if (password && confirmPassword) {
                if (confirmPassword.value !== password.value) {
                    confirmPassword.setCustomValidity('Passwords do not match.');
                } else {
                    confirmPassword.setCustomValidity('');
                }
            }

            const notice = form.querySelector('.ui-phase-notice');
            if (notice && form.checkValidity()) {
                notice.classList.remove('d-none');
            }
        });
    });
});
