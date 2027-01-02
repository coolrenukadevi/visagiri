/**
 * Shared client-side behaviour for the customer login/signup/email-
 * verification/forgot-reset-password pages. Deliberately its own file
 * (not appended to assets/js/custom.js) -- none of this is needed
 * anywhere else on the site, matching how assets/js/b2b-partner-register.js
 * is its own dedicated file rather than bloating the shared bundle.
 *
 * Every form here posts JSON-returning handlers via fetch() and renders
 * the response inline (field errors, alert banners, redirects) -- no
 * classic form POST/redirect anywhere in this file.
 */
(function () {
    'use strict';

    function post(url, formEl) {
        var body = new URLSearchParams(new FormData(formEl));
        return fetch(url, { method: 'POST', body: body, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); });
    }

    function showAlert(el, message, isError) {
        if (!el) { return; }
        el.textContent = message;
        el.hidden = false;
        el.className = 'cauth-alert ' + (isError ? 'cauth-alert-error' : 'cauth-alert-success');
    }

    function clearFieldErrors(formEl) {
        formEl.querySelectorAll('.cauth-field-error').forEach(function (e) { e.textContent = ''; });
        formEl.querySelectorAll('.cauth-field.has-error').forEach(function (e) { e.classList.remove('has-error'); });
    }

    function applyFieldErrors(formEl, errors) {
        if (!errors) { return; }
        Object.keys(errors).forEach(function (name) {
            var errEl = formEl.querySelector('.cauth-field-error[data-error-for="' + name + '"]');
            if (errEl) {
                errEl.textContent = errors[name];
                var fieldWrap = errEl.closest('.cauth-field');
                if (fieldWrap) { fieldWrap.classList.add('has-error'); }
            }
        });
    }

    function setLoading(btn, labelSelector, loadingText) {
        if (!btn) { return function () {}; }
        var labelEl = btn.querySelector(labelSelector);
        var original = labelEl ? labelEl.innerHTML : btn.innerHTML;
        btn.disabled = true;
        if (labelEl) { labelEl.innerHTML = '<span class="cauth-spinner"></span> ' + loadingText; }
        return function finish() {
            btn.disabled = false;
            if (labelEl) { labelEl.innerHTML = original; }
        };
    }

    /* ---- Show / hide password ---- */
    document.querySelectorAll('.cauth-toggle-pw').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-for'));
            if (!input) { return; }
            var icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) { icon.className = 'fa-solid fa-eye-slash'; }
                btn.setAttribute('aria-label', 'Hide password');
            } else {
                input.type = 'password';
                if (icon) { icon.className = 'fa-solid fa-eye'; }
                btn.setAttribute('aria-label', 'Show password');
            }
        });
    });

    /* ---- Password strength meter ---- */
    function scorePassword(pw) {
        var score = 0;
        if (pw.length >= 8) { score++; }
        if (pw.length >= 12) { score++; }
        if (/[a-z]/.test(pw) && /[A-Z]/.test(pw)) { score++; }
        if (/\d/.test(pw) && /[^A-Za-z0-9]/.test(pw)) { score++; }
        return Math.min(score, 4);
    }
    function wireStrengthMeter(inputId, meterId, labelId) {
        var input = document.getElementById(inputId);
        var meter = document.getElementById(meterId);
        var label = document.getElementById(labelId);
        if (!input || !meter) { return; }
        var labels = ['Weak', 'Weak', 'Fair', 'Good', 'Strong'];
        var classes = ['', 'is-weak', 'is-fair', 'is-good', 'is-strong'];
        input.addEventListener('input', function () {
            if (!input.value) {
                meter.className = 'cauth-strength-meter';
                if (label) { label.textContent = 'Use 8+ characters with a mix of letters, numbers & symbols.'; }
                return;
            }
            var score = scorePassword(input.value);
            meter.className = 'cauth-strength-meter ' + classes[score];
            if (label) { label.textContent = labels[score] + ' password'; }
        });
    }
    wireStrengthMeter('csPassword', 'csStrengthMeter', 'csStrengthLabel');
    wireStrengthMeter('rpPassword', 'rpStrengthMeter', 'rpStrengthLabel');

    /* ---- Signup form ---- */
    var signupForm = document.getElementById('customerSignupForm');
    if (signupForm) {
        signupForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(signupForm);
            var alertEl = document.getElementById('signupAlert');
            alertEl.hidden = true;
            var finish = setLoading(document.getElementById('csSubmitBtn'), '.cs-btn-label', 'Creating your account&hellip;');
            post('customer-signup-handler.php', signupForm).then(function (data) {
                finish();
                if (data.success) {
                    window.location.href = data.redirect || 'customer-verify-email';
                    return;
                }
                applyFieldErrors(signupForm, data.errors);
                showAlert(alertEl, data.message, true);
                if (data.redirect) {
                    setTimeout(function () { window.location.href = data.redirect; }, 1800);
                }
            }).catch(function () {
                finish();
                showAlert(alertEl, 'Something went wrong. Please check your connection and try again.', true);
            });
        });
    }

    /* ---- Login form ---- */
    var loginForm = document.getElementById('customerLoginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(loginForm);
            var alertEl = document.getElementById('loginAlert');
            alertEl.hidden = true;
            var finish = setLoading(document.getElementById('clSubmitBtn'), '.cl-btn-label', 'Signing in&hellip;');
            post('customer-login-handler.php', loginForm).then(function (data) {
                finish();
                if (data.success) {
                    window.location.href = data.redirect || 'customer-dashboard.php';
                    return;
                }
                showAlert(alertEl, data.message, true);
                if (data.code === 'not_verified') {
                    var identifier = document.getElementById('clIdentifier').value;
                    var resendLink = document.createElement('div');
                    resendLink.style.marginTop = '8px';
                    resendLink.innerHTML = '<a href="customer-verify-email?email=' + encodeURIComponent(identifier) + '" style="color:inherit;font-weight:700;text-decoration:underline;">Resend verification email</a>';
                    alertEl.appendChild(resendLink);
                }
            }).catch(function () {
                finish();
                showAlert(alertEl, 'Something went wrong. Please check your connection and try again.', true);
            });
        });
    }

    /* ---- Forgot password form ---- */
    var forgotForm = document.getElementById('customerForgotForm');
    if (forgotForm) {
        forgotForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(forgotForm);
            var alertEl = document.getElementById('fpAlert');
            alertEl.hidden = true;
            var finish = setLoading(document.getElementById('fpSubmitBtn'), '.fp-btn-label', 'Sending&hellip;');
            post('customer-forgot-password-handler.php', forgotForm).then(function (data) {
                finish();
                if (data.success) {
                    document.getElementById('fpFormView').hidden = true;
                    document.getElementById('fpSuccessView').hidden = false;
                    return;
                }
                applyFieldErrors(forgotForm, data.errors);
                showAlert(alertEl, data.message, true);
            }).catch(function () {
                finish();
                showAlert(alertEl, 'Something went wrong. Please check your connection and try again.', true);
            });
        });
    }

    /* ---- Reset password form ---- */
    var resetForm = document.getElementById('customerResetForm');
    if (resetForm) {
        resetForm.addEventListener('submit', function (e) {
            e.preventDefault();
            clearFieldErrors(resetForm);
            var alertEl = document.getElementById('rpAlert');
            alertEl.hidden = true;
            var finish = setLoading(document.getElementById('rpSubmitBtn'), '.rp-btn-label', 'Updating&hellip;');
            post('customer-reset-password-handler.php', resetForm).then(function (data) {
                finish();
                if (data.success) {
                    document.getElementById('rpFormView').hidden = true;
                    document.getElementById('rpSuccessView').hidden = false;
                    return;
                }
                applyFieldErrors(resetForm, data.errors);
                showAlert(alertEl, data.message, true);
            }).catch(function () {
                finish();
                showAlert(alertEl, 'Something went wrong. Please check your connection and try again.', true);
            });
        });
    }

    /* ---- Resend verification (verify-email page) ---- */
    function doResend(email, btn) {
        var alertEl = document.getElementById('resendAlert');
        var originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="cauth-spinner"></span> Sending&hellip;';
        var body = new URLSearchParams();
        body.set('email', email);
        // The resend button isn't inside a <form> (it renders standalone
        // across several result states on this page), so the CSRF token
        // comes from the page's own hidden field instead of FormData.
        var csrfInput = document.querySelector('input[name="customer_csrf"], #pageCustomerCsrf');
        body.set('customer_csrf', csrfInput ? csrfInput.value : '');
        fetch('customer-resend-verification-handler.php', {
            method: 'POST',
            body: body,
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        }).then(function (r) { return r.json(); }).then(function (data) {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            showAlert(alertEl, data.message, !data.success);
        }).catch(function () {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            showAlert(alertEl, 'Something went wrong. Please try again.', true);
        });
    }
    var resendBtn = document.getElementById('resendBtn');
    if (resendBtn) {
        resendBtn.addEventListener('click', function () {
            doResend(resendBtn.getAttribute('data-email') || '', resendBtn);
        });
    }
    var resendBtnManual = document.getElementById('resendBtnManual');
    if (resendBtnManual) {
        resendBtnManual.addEventListener('click', function () {
            var input = document.getElementById('resendEmailInput');
            doResend(input ? input.value.trim() : '', resendBtnManual);
        });
    }
})();
