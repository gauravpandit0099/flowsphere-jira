/* flowsphere ui interactions */
(function () {
    /* toggle password visibility */
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) return;
            var hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            button.textContent = hidden ? '🙈' : '👁';
            button.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
        });
    });

    /* update password strength meter */
    var meterInput = document.querySelector('[data-password-strength]');
    if (meterInput) {
        var fill = document.getElementById('strengthFill');
        var label = document.getElementById('strengthLabel');

        var evaluate = function (value) {
            var score = 0;
            if (value.length >= 8) score++;
            if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
            if (/\d/.test(value)) score++;
            if (/[^A-Za-z0-9]/.test(value) || value.length >= 12) score++;
            return score;
        };

        var updateMeter = function () {
            var val = meterInput.value || '';
            var score = val.length === 0 ? 0 : evaluate(val);
            var map = [
                { width: '0%', color: '#cbd5e1', text: '' },
                { width: '25%', color: '#be123c', text: 'Weak' },
                { width: '50%', color: '#d97706', text: 'Fair' },
                { width: '75%', color: '#0d9488', text: 'Good' },
                { width: '100%', color: 'linear-gradient(90deg, #0f766e, #059669)', text: 'Strong' },
            ];
            var state = map[score] || map[0];
            if (fill) {
                fill.style.width = state.width;
                fill.style.background = state.color;
            }
            if (label) label.textContent = state.text;
        };

        meterInput.addEventListener('input', updateMeter);
        updateMeter();
    }

    /* card hover tilt effect */
    var tiltCard = document.querySelector('[data-tilt-card]');
    if (tiltCard) {
        tiltCard.addEventListener('mousemove', function (event) {
            var rect = tiltCard.getBoundingClientRect();
            var x = (event.clientX - rect.left) / rect.width - 0.5;
            var y = (event.clientY - rect.top) / rect.height - 0.5;
            tiltCard.style.animation = 'none';
            tiltCard.style.transform = 'rotateY(' + (x * 8).toFixed(2) + 'deg) rotateX(' + (-y * 6).toFixed(2) + 'deg) translateY(-3px)';
        });
        tiltCard.addEventListener('mouseleave', function () {
            tiltCard.style.transform = '';
            tiltCard.style.animation = '';
        });
    }

    /* mobile nav drawer toggle */
    var mobileBtn = document.getElementById('mobileNavBtn');
    var mobileDrawer = document.getElementById('mobileNavDrawer');
    if (mobileBtn && mobileDrawer) {
        mobileBtn.addEventListener('click', function () {
            mobileDrawer.classList.toggle('is-open');
        });
    }

    /* toggle user dropdown menu */
    var userBtn = document.getElementById('userMenuBtn');
    var userDrop = document.getElementById('userDropdown');
    if (userBtn && userDrop) {
        userBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            userDrop.classList.toggle('is-open');
        });
        document.addEventListener('click', function () {
            userDrop.classList.remove('is-open');
        });
    }

    /* quick search command modal */
    var modal = document.getElementById('cmdModal');
    var openTriggers = document.querySelectorAll('[data-open-cmd]');
    var closeTriggers = document.querySelectorAll('[data-close-cmd]');
    var cmdInput = document.getElementById('cmdInput');

    var setModal = function (open) {
        if (!modal) return;
        modal.classList.toggle('is-open', open);
        document.body.classList.toggle('fs-scroll-locked', open || Boolean(document.querySelector('.fs-modal-backdrop.is-open')));
        if (open && cmdInput) setTimeout(function () { cmdInput.focus(); }, 60);
    };

    openTriggers.forEach(function (el) {
        el.addEventListener('click', function () { setModal(true); });
    });
    closeTriggers.forEach(function (el) {
        el.addEventListener('click', function () { setModal(false); });
    });
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) setModal(false);
        });
    }
    document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            setModal(true);
        }
        if (e.key === 'Escape') setModal(false);
    });

    /* preview selected avatar image */
    var avatarInput = document.getElementById('avatarInput');
    var avatarPreview = document.getElementById('avatarPreview');
    if (avatarInput && avatarPreview) {
        avatarInput.addEventListener('change', function () {
            var file = avatarInput.files && avatarInput.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (ev) {
                avatarPreview.innerHTML = '<img src="' + ev.target.result + '" alt="Avatar preview" />';
            };
            reader.readAsDataURL(file);
        });
    }

    /* ajax auth form submit handler */
    document.querySelectorAll('form[data-ajax-auth]').forEach(function (form) {
        var submitBtn = form.querySelector('button[type="submit"]');
        var alertBox = form.closest('.fs-auth-card')?.querySelector('[data-ajax-alert]');
        var authCard = form.closest('.fs-auth-card');
        var originalBtnHtml = submitBtn ? submitBtn.innerHTML : '';
        var loadingText = form.getAttribute('data-loading-text') || 'Please wait...';
        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        var clearErrors = function () {
            form.querySelectorAll('.fs-input, .fs-input-group').forEach(function (el) {
                el.classList.remove('is-invalid');
            });
            form.querySelectorAll('[data-error-for]').forEach(function (el) {
                el.textContent = '';
            });
            if (alertBox) alertBox.innerHTML = '';
            if (authCard) authCard.classList.remove('has-errors');
        };

        var showAlert = function (type, message) {
            if (!alertBox || !message) return;
            var cls = type === 'success' ? 'fs-alert-success' : 'fs-alert-error';
            var prefix = type === 'success' ? '✓ ' : '';
            alertBox.innerHTML = '<div class="fs-alert ' + cls + '" role="alert"><span></span></div>';
            alertBox.querySelector('span').textContent = prefix + message;
        };

        var shakeCard = function () {
            if (!authCard) return;
            void authCard.offsetWidth;
            authCard.classList.add('has-errors');
        };

        var showFieldErrors = function (errors) {
            var firstMessage = '';
            Object.keys(errors || {}).forEach(function (field) {
                var messages = errors[field];
                var text = Array.isArray(messages) ? messages[0] : String(messages);
                if (!firstMessage) firstMessage = text;

                var input = form.querySelector('[name="' + field + '"]');
                if (input && input.type !== 'checkbox') {
                    var group = input.closest('.fs-input-group');
                    if (group) group.classList.add('is-invalid');
                    else input.classList.add('is-invalid');
                }

                var errorEl = form.querySelector('[data-error-for="' + field + '"]');
                if (errorEl) errorEl.textContent = text;
            });
            return firstMessage;
        };

        var setLoading = function (loading, text) {
            if (!submitBtn) return;
            submitBtn.disabled = loading;
            submitBtn.classList.toggle('is-loading', loading);
            if (loading) {
                submitBtn.innerHTML = '<span class="fs-spinner" aria-hidden="true"></span><span></span>';
                submitBtn.querySelector('span:last-child').textContent = text || loadingText;
            } else {
                submitBtn.innerHTML = originalBtnHtml;
            }
        };

        /* clear field error while typing */
        form.querySelectorAll('input').forEach(function (input) {
            var clearOne = function () {
                input.classList.remove('is-invalid');
                var group = input.closest('.fs-input-group');
                if (group) group.classList.remove('is-invalid');
                var err = form.querySelector('[data-error-for="' + input.name + '"]');
                if (err) err.textContent = '';
            };
            input.addEventListener('input', clearOne);
            input.addEventListener('change', clearOne);
        });

        /* instant client validation before request */
        var validateLocal = function () {
            var errors = {};
            var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            form.querySelectorAll('[required]').forEach(function (field) {
                var name = field.name;
                if (field.type === 'checkbox') {
                    if (!field.checked) errors[name] = ['You must agree to the Terms & Privacy Policy.'];
                    return;
                }
                var val = (field.value || '').trim();
                if (!val) {
                    var label = form.querySelector('label[for="' + field.id + '"]');
                    var title = label ? label.childNodes[0].textContent.trim() : 'This field';
                    errors[name] = [title + ' is required.'];
                } else if (field.type === 'email' && !emailPattern.test(val)) {
                    errors[name] = ['Please enter a valid email address.'];
                }
            });

            var pwd = form.querySelector('[name="password"]');
            var confirm = form.querySelector('[name="password_confirmation"]');
            if (confirm && pwd && pwd.value && confirm.value && pwd.value !== confirm.value) {
                errors.password_confirmation = ['Passwords do not match.'];
            }

            return errors;
        };

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            clearErrors();

            var localErrors = validateLocal();
            if (Object.keys(localErrors).length > 0) {
                var firstErr = showFieldErrors(localErrors);
                showAlert('error', firstErr);
                shakeCard();
                return;
            }

            setLoading(true, loadingText);

            fetch(form.action, {
                method: (form.getAttribute('method') || 'POST').toUpperCase(),
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
                credentials: 'same-origin',
            })
                .then(function (response) {
                    return response.json().catch(function () { return {}; }).then(function (data) {
                        return { ok: response.ok, status: response.status, data: data };
                    });
                })
                .then(function (result) {
                    if (result.ok) {
                        var redirectUrl = result.data.data && result.data.data.redirect;
                        if (redirectUrl) {
                            setLoading(true, 'Redirecting...');
                            window.location.href = redirectUrl;
                            return;
                        }
                        showAlert('success', result.data.message || 'Success!');
                        setLoading(false);
                        return;
                    }

                    var fieldErrors = result.data.errors || {};
                    var message = showFieldErrors(fieldErrors) || result.data.message || 'Please check your input and try again.';
                    showAlert('error', message);
                    shakeCard();
                    setLoading(false);
                })
                .catch(function () {
                    showAlert('error', 'Network error. Please check your connection and try again.');
                    shakeCard();
                    setLoading(false);
                });
        });
    });
    /* auto dismiss floating toast messages */
    document.querySelectorAll('[data-toast]').forEach(function (toast) {
        var dismiss = function () {
            toast.classList.add('is-hiding');
            setTimeout(function () { toast.remove(); }, 260);
        };
        var closeBtn = toast.querySelector('[data-toast-close]');
        if (closeBtn) closeBtn.addEventListener('click', dismiss);
        setTimeout(dismiss, 4200);
    });
})();
