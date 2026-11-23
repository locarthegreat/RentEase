import './app.js';
import { Modal } from 'bootstrap';

document.addEventListener('DOMContentLoaded', () => {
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
