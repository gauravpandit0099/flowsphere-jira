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
                { width: '25%', color: '#e11d48', text: 'Weak' },
                { width: '50%', color: '#d97706', text: 'Fair' },
                { width: '75%', color: '#0ea5e9', text: 'Good' },
                { width: '100%', color: 'linear-gradient(90deg, #4f46e5, #0ea5e9, #059669)', text: 'Strong' },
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
            tiltCard.style.transform = 'rotateY(' + (x * 10).toFixed(2) + 'deg) rotateX(' + (-y * 8).toFixed(2) + 'deg) translateY(-4px)';
        });
        tiltCard.addEventListener('mouseleave', function () {
            tiltCard.style.transform = '';
            tiltCard.style.animation = '';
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
})();
