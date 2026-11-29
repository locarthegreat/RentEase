import './app.js';
import { Modal } from 'bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const passwordResetLink = document.querySelector('[data-password-reset-link]');
    if (passwordResetLink) {
        passwordResetLink.addEventListener('click', (event) => {
            event.preventDefault();

            const destination = new URL(passwordResetLink.href);
            const email = document.querySelector('#username')?.value.trim();
            if (email) {
                destination.searchParams.set('email', email);
            }

            window.location.assign(destination.toString());
        });
    }

    if (document.body.dataset.showInvitationModal === 'true') {
        const invitationModal = document.getElementById('invitationCodeModal');
        Modal.getOrCreateInstance(invitationModal).show();
    }

    const loginLockout = document.querySelector('[data-login-lockout]');
    if (loginLockout) {
        const passwordInput = document.querySelector('#password');
        const submitButton = document.querySelector('button[type="submit"]');
        const countdown = loginLockout.querySelector('[data-login-countdown]');
        let remainingSeconds = Number(loginLockout.dataset.loginLockout);

        const updateLoginLockout = () => {
            const minutes = Math.floor(remainingSeconds / 60);
            const seconds = String(remainingSeconds % 60).padStart(2, '0');
            countdown.textContent = `${String(minutes).padStart(2, '0')}:${seconds}`;

            if (remainingSeconds <= 0) {
                window.clearInterval(lockoutInterval);
                passwordInput.disabled = false;
                submitButton.disabled = false;
                loginLockout.innerHTML = '<i class="bi bi-unlock-fill me-1" aria-hidden="true"></i>You may try again now.';
                return;
            }

            remainingSeconds--;
        };

        const lockoutInterval = window.setInterval(updateLoginLockout, 1000);
        updateLoginLockout();
    }

    const resendForm = document.querySelector('[data-otp-resend]');
    if (resendForm) {
        let remainingSeconds = Number(resendForm.dataset.cooldownSeconds);
        const countdown = resendForm.querySelector('[data-otp-resend-countdown]');
        const button = resendForm.querySelector('[data-otp-resend-button]');

        if (countdown && button) {
            const updateResendCooldown = () => {
                const minutes = Math.floor(remainingSeconds / 60);
                const seconds = String(remainingSeconds % 60).padStart(2, '0');
                countdown.textContent = `${String(minutes).padStart(2, '0')}:${seconds}`;

                if (remainingSeconds <= 0) {
                    window.clearInterval(resendInterval);
                    button.disabled = false;
                    button.textContent = 'Resend code';
                    return;
                }

                remainingSeconds--;
            };

            const resendInterval = window.setInterval(updateResendCooldown, 1000);
            updateResendCooldown();
        }
    }

    const genderSelect = document.querySelector('#gender');
    const roomSelect = document.querySelector('#room_id');

    if (!genderSelect || !roomSelect) {
        return;
    }

    const roomOptions = Array.from(roomSelect.querySelectorAll('[data-room-gender]'));
    const roomPlaceholder = roomSelect.querySelector('[data-room-placeholder]');

    const filterRooms = () => {
        const selectedGender = genderSelect.value.toLowerCase();
        let visibleRooms = 0;

        roomOptions.forEach((option) => {
            const isVisible = selectedGender !== '' && (option.dataset.roomGender === selectedGender || option.dataset.roomGender === '');
            option.hidden = !isVisible;

            if (isVisible) {
                visibleRooms++;
            }

            if (!isVisible && option.selected) {
                roomSelect.value = '';
            }
        });

        roomPlaceholder.textContent = selectedGender === ''
            ? 'Choose your gender first...'
            : visibleRooms > 0 ? 'Choose an available room...' : 'No available rooms for this gender';
        roomPlaceholder.hidden = false;
    };

    genderSelect.addEventListener('change', filterRooms);
    filterRooms();
});
