const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

async function submitJson(url, payload, method = 'POST') {
    const response = await fetch(url, {
        method,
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

async function submitFormData(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: payload,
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

    if (otpButton) {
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
    }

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

const companyProfileForm = document.querySelector('[data-company-profile-form]');
if (companyProfileForm) {
    companyProfileForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        showFormFeedback(companyProfileForm, '');

        if (!companyProfileForm.reportValidity()) return;

        const payload = Object.fromEntries(new FormData(companyProfileForm).entries());
        delete payload._token;

        setFormBusy(companyProfileForm, true);
        try {
            const { response, data } = await submitJson(companyProfileForm.dataset.url, payload, 'PATCH');
            showFormFeedback(companyProfileForm, data.message || 'Perubahan profil tidak berhasil.', data.errors || {});
        } catch {
            showFormFeedback(companyProfileForm, 'Tidak dapat terhubung. Periksa koneksi lalu coba lagi.');
        } finally {
            setFormBusy(companyProfileForm, false);
        }
    });
}

const submissionForm = document.querySelector('[data-submission-form]');
if (submissionForm) {
    const panels = [...submissionForm.querySelectorAll('[data-wizard-panel]')];
    const indicators = [...document.querySelectorAll('[data-wizard-indicator]')];
    const fileInputs = [...submissionForm.querySelectorAll('input[type="file"][data-document-id]')];
    let activeStep = 1;

    const showSubmissionFeedback = (message, errors = {}) => {
        showFormFeedback(submissionForm, message, errors);
        if (message && Object.keys(errors).length === 0) {
            submissionForm.querySelector('[data-form-message]')?.classList.add('is-error');
        }
    };

    const updateUploadProgress = () => {
        ['general', 'specific'].forEach((group) => {
            const groupInputs = fileInputs.filter((input) => input.dataset.documentGroup === group);
            const completedCount = groupInputs.filter((input) => {
                const toggle = submissionForm.querySelector(`[data-not-applicable-toggle="${input.dataset.documentId}"]`);
                const reason = submissionForm.querySelector(`[data-not-applicable-reason="${input.dataset.documentId}"]`);
                return input.files.length > 0
                    || (toggle?.checked && Boolean(reason?.value.trim()))
                    || input.dataset.requiredUpload !== 'true';
            }).length;
            const progress = submissionForm.querySelector(`[data-upload-progress="${group}"]`);
            if (progress) {
                progress.textContent = `${completedCount} dari ${groupInputs.length} terpenuhi`;
            }
        });

        fileInputs.forEach((input) => {
            const requirementId = input.dataset.documentId;
            const toggle = submissionForm.querySelector(`[data-not-applicable-toggle="${requirementId}"]`);
            const reason = submissionForm.querySelector(`[data-not-applicable-reason="${requirementId}"]`);
            const reasonWrap = submissionForm.querySelector(`[data-not-applicable-reason-wrap="${requirementId}"]`);
            const uploadControl = submissionForm.querySelector(`[data-upload-control="${requirementId}"]`);
            const fileDisplay = submissionForm.querySelector(`[data-upload-file-name="${requirementId}"]`);
            const fileSizeDisplay = submissionForm.querySelector(`[data-upload-file-size="${requirementId}"]`);
            const status = submissionForm.querySelector(`[data-document-status="${requirementId}"]`);
            const uploadAction = submissionForm.querySelector(`[data-upload-action="${requirementId}"]`);
            const preview = submissionForm.querySelector(`[data-file-name="${requirementId}"]`);
            const isNotApplicable = toggle?.checked ?? false;
            const file = input.files[0];
            const reasonText = reason?.value.trim() || '';

            input.disabled = isNotApplicable;
            if (reason) {
                reason.disabled = !isNotApplicable;
            }
            if (reasonWrap) {
                reasonWrap.hidden = !isNotApplicable;
            }
            if (uploadControl) {
                uploadControl.hidden = isNotApplicable;
            }
            if (uploadAction) {
                uploadAction.textContent = file ? 'Ganti' : 'Unggah';
            }

            if (isNotApplicable) {
                if (fileDisplay) fileDisplay.textContent = 'Tidak berlaku';
                if (fileSizeDisplay) fileSizeDisplay.textContent = reasonText ? `Alasan: ${reasonText}` : 'Alasan wajib diisi';
                if (status) {
                    status.textContent = 'Diajukan tidak berlaku';
                    status.className = 'member-status member-status-warning';
                }
                if (preview) preview.textContent = `Tidak Berlaku — ${reasonText || 'Alasan belum diisi'}`;
                return;
            }

            if (file) {
                const fileSize = file.size >= 1024 * 1024
                    ? `${(file.size / (1024 * 1024)).toFixed(1)} MB`
                    : `${Math.max(1, Math.round(file.size / 1024))} KB`;
                if (fileDisplay) fileDisplay.textContent = file.name;
                if (fileSizeDisplay) fileSizeDisplay.textContent = fileSize;
                if (status) {
                    status.textContent = 'Terunggah';
                    status.className = 'member-status';
                }
                if (preview) preview.textContent = file.name;
                return;
            }

            if (fileDisplay) {
                fileDisplay.textContent = input.dataset.requiredUpload === 'true'
                    ? 'Belum ada berkas'
                    : 'Tidak dilampirkan';
            }
            if (fileSizeDisplay) fileSizeDisplay.textContent = '';
            if (status) {
                const isOptional = input.dataset.requiredUpload !== 'true';
                status.textContent = isOptional ? 'Opsional' : 'Belum Ada';
                status.className = `member-status ${isOptional ? 'member-status-neutral' : 'member-status-warning'}`;
            }
            if (preview) {
                preview.textContent = input.dataset.requiredUpload === 'true'
                    ? 'Belum dipilih'
                    : 'Tidak dilampirkan (opsional)';
            }
        });
    };

    const setWizardStep = (step) => {
        activeStep = step;
        panels.forEach((panel) => {
            panel.hidden = Number(panel.dataset.wizardPanel) !== step;
        });
        indicators.forEach((indicator) => {
            const indicatorStep = Number(indicator.dataset.wizardIndicator);
            indicator.classList.toggle('is-current', indicatorStep === step);
            indicator.classList.toggle('is-complete', indicatorStep < step);
            if (indicatorStep === step) {
                indicator.setAttribute('aria-current', 'step');
            } else {
                indicator.removeAttribute('aria-current');
            }
        });
    };

    const validateUploads = (step) => {
        const panel = submissionForm.querySelector(`[data-wizard-panel="${step}"]`);
        const requiredUploads = [...panel.querySelectorAll('[data-required-upload="true"]')];
        const missingUpload = requiredUploads.find((input) => {
            const toggle = submissionForm.querySelector(`[data-not-applicable-toggle="${input.dataset.documentId}"]`);
            return input.files.length === 0 && !toggle?.checked;
        });

        if (missingUpload) {
            showSubmissionFeedback('Unggah semua dokumen wajib sebelum melanjutkan.');
            missingUpload.focus();
            return false;
        }

        const missingReason = [...panel.querySelectorAll('[data-not-applicable-toggle]:checked')]
            .map((toggle) => submissionForm.querySelector(`[data-not-applicable-reason="${toggle.dataset.notApplicableToggle}"]`))
            .find((reason) => !reason?.value.trim());

        if (missingReason) {
            showSubmissionFeedback('Isi alasan sebelum menandai dokumen tidak berlaku.');
            missingReason.focus();
            return false;
        }

        const oversizedUpload = [...panel.querySelectorAll('input[type="file"]')]
            .find((input) => !input.disabled && input.files[0] && input.files[0].size > 5 * 1024 * 1024);

        if (oversizedUpload) {
            showSubmissionFeedback('Ukuran setiap berkas maksimal 5 MB.');
            oversizedUpload.focus();
            return false;
        }

        return true;
    };

    submissionForm.querySelectorAll('[data-wizard-next]').forEach((button) => {
        button.addEventListener('click', () => {
            showFormFeedback(submissionForm, '');

            if (activeStep === 2 || activeStep === 3) {
                if (!validateUploads(activeStep)) return;
            }

            setWizardStep(Number(button.dataset.wizardNext));
        });
    });

    submissionForm.querySelectorAll('[data-wizard-previous]').forEach((button) => {
        button.addEventListener('click', () => {
            showFormFeedback(submissionForm, '');
            setWizardStep(Number(button.dataset.wizardPrevious));
        });
    });

    fileInputs.forEach((input) => input.addEventListener('change', () => {
        updateUploadProgress();
        showFormFeedback(submissionForm, '');
    }));

    submissionForm.querySelectorAll('[data-not-applicable-toggle]').forEach((toggle) => {
        toggle.addEventListener('change', () => {
            const input = fileInputs.find((fileInput) => fileInput.dataset.documentId === toggle.dataset.notApplicableToggle);
            if (toggle.checked && input) {
                input.value = '';
            }
            updateUploadProgress();
            showFormFeedback(submissionForm, '');
        });
    });

    submissionForm.querySelectorAll('[data-not-applicable-reason]').forEach((reason) => {
        reason.addEventListener('input', updateUploadProgress);
    });

    submissionForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        showFormFeedback(submissionForm, '');

        if (!submissionForm.reportValidity()) return;

        for (const step of [2, 3]) {
            setWizardStep(step);
            if (!validateUploads(step)) {
                return;
            }
        }
        setWizardStep(4);

        const payload = new FormData(submissionForm);
        payload.delete('_token');
        payload.delete('consent');

        setFormBusy(submissionForm, true, 'Mengirim pengajuan…');
        try {
            const { response, data } = await submitFormData(submissionForm.action, payload);
            if (response.ok) {
                window.location.assign(data.redirect || submissionForm.dataset.successUrl);
                return;
            }

            showSubmissionFeedback(data.message || 'Pengajuan tidak berhasil dikirim.', data.errors || {});
            const failedField = Object.keys(data.errors || {})[0] || '';
            if (failedField.includes('category_id')) {
                setWizardStep(1);
            } else if (failedField.startsWith('documents.')) {
                const failedRequirementId = failedField.match(/^documents\.(\d+)$/)?.[1];
                const failedInput = fileInputs.find((input) => input.dataset.documentId === failedRequirementId);
                if (failedInput) {
                    setWizardStep(failedInput.dataset.documentGroup === 'general' ? 2 : 3);
                    failedInput.focus();
                }
            } else if (failedField.startsWith('not_applicable')) {
                const failedRequirementId = failedField.match(/(?:not_applicable|not_applicable_reasons)\.(\d+)/)?.[1];
                const reason = failedRequirementId
                    ? submissionForm.querySelector(`[data-not-applicable-reason="${failedRequirementId}"]`)
                    : null;
                setWizardStep(3);
                reason?.focus();
            }
        } catch {
            showSubmissionFeedback('Tidak dapat terhubung. Periksa koneksi lalu coba lagi.');
        } finally {
            setFormBusy(submissionForm, false, 'Kirim Pengajuan →');
        }
    });

    updateUploadProgress();
    setWizardStep(activeStep);
}

const faqSearch = document.querySelector('[data-faq-search]');
const faqForm = document.querySelector('[data-faq-form]');
const faqItems = Array.from(document.querySelectorAll('[data-faq-item]'));
const faqFilters = Array.from(document.querySelectorAll('[data-faq-filter]'));
const faqResults = document.querySelector('[data-faq-results]');
const faqEmpty = document.querySelector('[data-faq-empty]');

if (faqSearch && faqItems.length > 0) {
    let activeTopic = 'all';
    const updateFaqResults = () => {
        const query = faqSearch.value.trim().toLocaleLowerCase();
        let visibleCount = 0;

        faqItems.forEach((item) => {
            const matchesTopic = activeTopic === 'all' || item.dataset.faqTopic === activeTopic;
            const matchesQuery = item.textContent.toLocaleLowerCase().includes(query);
            item.hidden = !matchesTopic || !matchesQuery;

            if (item.hidden) {
                item.open = false;
            } else {
                visibleCount += 1;
            }
        });

        if (faqResults) {
            faqResults.textContent = `Menampilkan ${visibleCount} dari ${faqItems.length} pertanyaan.`;
        }

        if (faqEmpty) {
            faqEmpty.hidden = visibleCount > 0;
        }
    };

    faqSearch.addEventListener('input', () => {
        updateFaqResults();
    });

    faqFilters.forEach((filter) => {
        filter.addEventListener('click', () => {
            activeTopic = filter.dataset.faqFilter || 'all';

            faqFilters.forEach((button) => {
                const isActive = button === filter;
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', String(isActive));
            });

            updateFaqResults();
        });
    });

    faqForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        updateFaqResults();
    });

    document.querySelector('[data-faq-search-submit]')?.addEventListener('click', () => {
        updateFaqResults();
        faqSearch.focus();
    });

    updateFaqResults();
}
