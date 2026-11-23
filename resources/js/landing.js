import './app.js';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-inquiry-form]');

    if (!form) {
        return;
    }

    const submitButton = form.querySelector('[data-inquiry-submit]');
    form.addEventListener('submit', () => {
        submitButton.disabled = true;
        submitButton.textContent = 'Submitting...';
    });
});
