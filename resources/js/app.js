const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

async function submitJson(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(payload),
    });

    let data = {};
    try {
        data = await response.json();
    } catch {
        data = { message: 'Terjadi kesalahan saat memproses permintaan.' };
    }

    return { response, data };
}

function showFormFeedback(form, message, errors = {}) {
    const messageElement = form.querySelector('[data-form-message]');
    const errorsElement = form.querySelector('[data-form-errors]');

    if (messageElement) {
        messageElement.textContent = message || '';
        messageElement.hidden = !message;
        messageElement.classList.toggle('is-error', Object.keys(errors).length > 0);
    }

    if (errorsElement) {
        errorsElement.replaceChildren();
        Object.entries(errors).forEach(([field, messages]) => {
            const item = document.createElement('li');
            item.textContent = `${field.replaceAll('_', ' ')}: ${messages.join(' ')}`;
            errorsElement.append(item);
        });
        errorsElement.hidden = errorsElement.childElementCount === 0;
    }
}

function setFormBusy(form, busy, label) {
    const button = form.querySelector('[type="submit"]');

    if (!button) return;

    button.disabled = busy;
    if (!button.dataset.originalLabel) {
        button.dataset.originalLabel = button.textContent.trim();
    }
    button.textContent = busy ? 'Memproses…' : label || button.dataset.originalLabel;
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        if (!input) return;

        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        button.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});

const registerForm = document.querySelector('[data-register-form]');
if (registerForm) {
    const emailInput = registerForm.elements.email;
    const otpButton = registerForm.querySelector('[data-send-email-otp]');

    otpButton.addEventListener('click', async () => {
        showFormFeedback(registerForm, '');
        if (!emailInput.reportValidity()) return;

        otpButton.disabled = true;
        otpButton.textContent = 'Mengirim…';
        let emailSent = false;
        try {
            const { response, data } = await submitJson(otpButton.dataset.url || '/register/email-otp', {
                email: emailInput.value.trim(),
            });
            showFormFeedback(registerForm, data.message || 'Permintaan OTP tidak berhasil.', data.errors || {});
            emailSent = response.ok;
        } catch {
            showFormFeedback(registerForm, 'Tidak dapat terhubung. Periksa koneksi lalu coba lagi.');
        } finally {
            otpButton.disabled = false;
            otpButton.textContent = emailSent ? 'Kirim ulang OTP' : 'Kirim OTP email';
        }
    });

    registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        showFormFeedback(registerForm, '');

        if (!registerForm.reportValidity()) return;

        registerForm.elements.name.value = registerForm.elements.nama_pic.value.trim();
        const payload = Object.fromEntries(new FormData(registerForm).entries());
        delete payload._token;
        delete payload.consent;

        setFormBusy(registerForm, true);
        try {
            const { response, data } = await submitJson('/register', payload);
            showFormFeedback(registerForm, data.message || '', data.errors || {});
            if (response.ok && data.redirect) {
                window.location.assign(data.redirect);
            }
        } catch {
            showFormFeedback(registerForm, 'Tidak dapat terhubung. Periksa koneksi lalu coba lagi.');
        } finally {
            setFormBusy(registerForm, false);
        }
    });
}

const loginForm = document.querySelector('[data-login-form]');
if (loginForm) {
    const otpSection = loginForm.querySelector('[data-login-otp]');
    const credentialFields = [
        loginForm.elements.email,
        loginForm.elements.password,
    ];
    let awaitingTwoFactor = false;

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        showFormFeedback(loginForm, '');

        if (!awaitingTwoFactor && !loginForm.reportValidity()) return;
        if (awaitingTwoFactor && !loginForm.elements.code.reportValidity()) return;

        const payload = awaitingTwoFactor
            ? { code: loginForm.elements.code.value }
            : {
                email: loginForm.elements.email.value.trim(),
                password: loginForm.elements.password.value,
                media: loginForm.elements.media?.value || undefined,
                single_session: loginForm.elements.single_session.checked,
            };

        setFormBusy(loginForm, true);
        try {
            const url = awaitingTwoFactor ? '/2fa/verify' : '/login';
            const { response, data } = await submitJson(url, payload);
            if (response.ok && data.redirect) {
                if (data.two_factor_required) {
                    awaitingTwoFactor = true;
                    credentialFields.forEach((field) => { field.disabled = true; });
                    otpSection.hidden = false;
                    loginForm.elements.code.required = true;
                    loginForm.querySelector('[data-submit-label]').textContent = 'Verifikasi & masuk →';
                    loginForm.elements.code.focus();
                    showFormFeedback(loginForm, data.message);
                } else {
                    window.location.assign(data.redirect);
                }
            } else {
                showFormFeedback(loginForm, data.message || 'Login tidak berhasil.', data.errors || {});
            }
        } catch {
            showFormFeedback(loginForm, 'Tidak dapat terhubung. Periksa koneksi lalu coba lagi.');
        } finally {
            setFormBusy(loginForm, false, awaitingTwoFactor ? 'Verifikasi & masuk →' : 'Masuk →');
        }
    });
}
