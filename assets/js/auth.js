/**
 * AgriAssist - Authentication AJAX & OTP Countdown Handler
 */

'use strict';

(function () {
    const initAuthHandlers = () => {
        document.querySelectorAll('.ajax-auth-form').forEach((form) => {
            if (form.dataset.authBound === '1') {
                return;
            }
            form.dataset.authBound = '1';

            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const password = form.querySelector('#regPassword, #newPassword');
                const confirmPassword = form.querySelector('#regConfirmPassword, #confirmNewPassword');
                if (password && confirmPassword) {
                    confirmPassword.setCustomValidity(
                        confirmPassword.value !== password.value ? 'Passwords do not match.' : ''
                    );
                }

                form.classList.add('was-validated');
                if (!form.checkValidity()) {
                    return;
                }

                const alertBox = form.querySelector('.auth-feedback');
                const submitBtn = form.querySelector('button[type="submit"]');
                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
                let redirecting = false;

                if (alertBox) {
                    alertBox.className = 'auth-feedback d-none';
                    alertBox.textContent = '';
                }

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Processing...';
                }

                try {
                    const response = await fetch(form.getAttribute('action') || '', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: new FormData(form),
                    });

                    const contentType = response.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        throw new Error('Unexpected non-JSON response from server.');
                    }

                    const data = await response.json();

                    if (alertBox) {
                        alertBox.className = data.success
                            ? 'alert agri-alert agri-alert-success auth-feedback mb-3'
                            : 'alert agri-alert agri-alert-danger auth-feedback mb-3';
                        alertBox.textContent = data.message || (data.success ? 'Success.' : 'Request failed.');

                        if (data.verify_url) {
                            const link = document.createElement('a');
                            link.href = data.verify_url;
                            link.className = 'd-inline-block mt-2 fw-bold text-decoration-underline';
                            link.textContent = 'Go to OTP Verification & Resend';
                            alertBox.appendChild(document.createElement('br'));
                            alertBox.appendChild(link);
                        }
                    }

                    if (data.success && data.redirect) {
                        redirecting = true;
                        setTimeout(() => {
                            window.location.href = data.redirect;
                        }, 1200);
                    }
                } catch (err) {
                    if (alertBox) {
                        alertBox.className = 'alert agri-alert agri-alert-danger auth-feedback mb-3';
                        alertBox.textContent = 'Network or server error. Please try again.';
                    }
                } finally {
                    if (submitBtn && !redirecting) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnHtml;
                    }
                }
            });
        });

        // OTP Resend button + 60-second cooldown timer
        const resendBtn = document.getElementById('resendOtpBtn');
        const countdownEl = document.getElementById('resendCountdown');
        if (resendBtn && countdownEl && resendBtn.dataset.resendBound !== '1') {
            resendBtn.dataset.resendBound = '1';
            let secondsLeft = parseInt(resendBtn.getAttribute('data-cooldown') || '60', 10);

            const updateTimer = () => {
                if (secondsLeft > 0) {
                    resendBtn.disabled = true;
                    countdownEl.textContent = `Resend available in ${secondsLeft}s`;
                    secondsLeft -= 1;
                    setTimeout(updateTimer, 1000);
                } else {
                    resendBtn.disabled = false;
                    countdownEl.textContent = '';
                }
            };
            updateTimer();

            resendBtn.addEventListener('click', async () => {
                const endpoint = resendBtn.getAttribute('data-endpoint');
                const purpose = resendBtn.getAttribute('data-purpose') || 'registration';
                const csrf = resendBtn.getAttribute('data-csrf') || '';
                const alertBox = document.querySelector('.auth-feedback');

                resendBtn.disabled = true;
                const formData = new FormData();
                formData.append('purpose', purpose);
                formData.append('csrf_token', csrf);

                try {
                    const resp = await fetch(endpoint, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    const data = await resp.json();

                    if (alertBox) {
                        alertBox.className = data.success
                            ? 'alert agri-alert agri-alert-success auth-feedback mb-3'
                            : 'alert agri-alert agri-alert-danger auth-feedback mb-3';
                        alertBox.textContent = data.message || 'Unable to resend OTP.';
                    }

                    if (data.success) {
                        secondsLeft = 60;
                        updateTimer();
                    } else {
                        resendBtn.disabled = false;
                    }
                } catch (err) {
                    resendBtn.disabled = false;
                }
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAuthHandlers);
    } else {
        initAuthHandlers();
    }
})();
