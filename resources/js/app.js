import './loading-overlay.js';
import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import Swal from 'sweetalert2';

window.Swal = Swal;

const invalidForms = new WeakSet();

document.addEventListener('invalid', (event) => {
    const field = event.target;
    if (!(field instanceof HTMLElement)) {
        return;
    }

    field.classList.add('is-invalid');
    field.dataset.clientInvalid = 'true';
    event.preventDefault();

    const form = field.closest('form');
    if (!form || invalidForms.has(form)) {
        return;
    }

    invalidForms.add(form);
    const fieldLabel = field.labels?.[0]?.textContent?.trim()
        || field.getAttribute('aria-label')
        || field.name
        || 'This field';
    window.Swal.fire({
        icon: 'warning',
        title: 'Check this field',
        text: `${fieldLabel}: ${field.validationMessage || 'Please enter a valid value.'}`,
        confirmButtonColor: '#176b52',
        confirmButtonText: 'Okay',
    }).then(() => invalidForms.delete(form));
}, true);

const clearClientInvalidState = (event) => {
    const field = event.target;
    if (field instanceof HTMLElement && field.dataset.clientInvalid === 'true' && field.checkValidity()) {
        field.classList.remove('is-invalid');
        delete field.dataset.clientInvalid;
    }
};

document.addEventListener('input', clearClientInvalidState);
document.addEventListener('change', clearClientInvalidState);

const readStoredTheme = () => {
    try {
        return window.localStorage.getItem('rentease-theme');
    } catch (error) {
        console.warn('Unable to read the saved theme preference.', error);
        return null;
    }
};

const saveTheme = (theme) => {
    try {
        window.localStorage.setItem('rentease-theme', theme);
    } catch (error) {
        console.warn('Unable to save the theme preference.', error);
    }
};

const initializePasswordToggles = () => {
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (!(input instanceof HTMLInputElement) || !input.parentElement) {
            return;
        }

        const parent = input.parentElement;
        const feedback = input.nextElementSibling instanceof HTMLElement
            && input.nextElementSibling.classList.contains('invalid-feedback')
            ? input.nextElementSibling
            : null;
        const wrapper = document.createElement('div');
        wrapper.className = 'password-toggle-field';
        parent.insertBefore(wrapper, input);
        wrapper.append(input);

        const toggle = document.createElement('button');
        toggle.className = 'password-toggle-button';
        toggle.type = 'button';
        toggle.setAttribute('aria-pressed', 'false');
        toggle.setAttribute('aria-label', 'Show password');
        toggle.title = 'Show password';
        toggle.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
        wrapper.append(toggle);

        if (feedback) {
            wrapper.append(feedback);
        }

        toggle.addEventListener('click', () => {
            const isVisible = input.type === 'password';
            input.type = isVisible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(isVisible));
            toggle.setAttribute('aria-label', isVisible ? 'Hide password' : 'Show password');
            toggle.title = isVisible ? 'Hide password' : 'Show password';
            toggle.innerHTML = isVisible
                ? '<i class="bi bi-eye-slash" aria-hidden="true"></i>'
                : '<i class="bi bi-eye" aria-hidden="true"></i>';
            input.focus();
        });
    });
};

document.documentElement.dataset.theme = readStoredTheme() === 'dark' ? 'dark' : 'light';

const initializeThemeToggles = () => {
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const updateThemeButton = () => {
            const isDark = document.documentElement.dataset.theme === 'dark';
            button.setAttribute('aria-pressed', String(isDark));
            button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            button.innerHTML = isDark
                ? '<i class="bi bi-sun-fill" aria-hidden="true"></i>'
                : '<i class="bi bi-moon-stars-fill" aria-hidden="true"></i>';
        };

        button.addEventListener('click', () => {
            const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = nextTheme;
            saveTheme(nextTheme);
            updateThemeButton();
        });

        updateThemeButton();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeThemeToggles, { once: true });
} else {
    initializeThemeToggles();
}

document.addEventListener('DOMContentLoaded', () => {
    initializePasswordToggles();

    const validationModal = document.body.dataset.validationModal;
    const validationScope = validationModal ? document.getElementById(validationModal) : null;
    const validationFields = validationScope || document;

    document.querySelectorAll('[data-invalid-inputs] [data-invalid-name]').forEach((errorField) => {
        const name = errorField.dataset.invalidName;
        const bracketName = name.replace(/\.(\d+)/g, '[$1]');
        const field = Array.from(validationFields.querySelectorAll('input, select, textarea'))
            .find((input) => input.name === name || input.name === bracketName || input.id === name);
        field?.classList.add('is-invalid');
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const modal = form.closest('.modal');
            if (!modal?.id) {
                return;
            }

            let modalInput = form.querySelector('input[name="form_modal"]');
            if (!modalInput) {
                modalInput = document.createElement('input');
                modalInput.type = 'hidden';
                modalInput.name = 'form_modal';
                form.append(modalInput);
            }

            modalInput.value = modal.id;
        });
    });

    document.querySelectorAll('[data-confirm-payment]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const confirmations = {
                cash: {
                    text: 'This will record the entered cash and/or advance credit against the selected billing.',
                    confirmButtonText: 'Yes, record payment',
                },
                advance: {
                    text: "This will add the entered amount to the selected tenant's advance payment credit.",
                    confirmButtonText: 'Yes, add advance payment',
                },
                billing: {
                    text: 'This will apply any selected advance credit and continue to PayMongo for the remaining amount.',
                    confirmButtonText: 'Yes, continue',
                },
            };
            const confirmation = confirmations[form.dataset.confirmPayment];

            if (!confirmation) {
                return;
            }

            window.Swal.fire({
                icon: 'question',
                title: 'Are you sure?',
                text: confirmation.text,
                showCancelButton: true,
                confirmButtonColor: '#176b52',
                cancelButtonColor: '#718078',
                confirmButtonText: confirmation.confirmButtonText,
                cancelButtonText: 'Cancel',
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('[data-confirm-logout]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            window.Swal.fire({
                icon: 'warning',
                title: 'Log out?',
                text: `Are you sure you want to log out of your ${form.dataset.logoutRole || 'account'} account?`,
                showCancelButton: true,
                confirmButtonColor: '#176b52',
                cancelButtonColor: '#718078',
                confirmButtonText: 'Yes, log out',
                cancelButtonText: 'Stay logged in',
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('[data-confirm-admin-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            window.Swal.fire({
                icon: 'warning',
                title: 'Remove administrator?',
                text: 'This account will no longer be able to access the admin portal.',
                showCancelButton: true,
                confirmButtonColor: '#a76258',
                cancelButtonColor: '#718078',
                confirmButtonText: 'Remove account',
                cancelButtonText: 'Cancel',
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('[data-confirm-room-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            window.Swal.fire({ icon: 'warning', title: 'Delete empty room?', text: 'This cannot be undone.', showCancelButton: true, confirmButtonColor: '#a76258', cancelButtonColor: '#718078', confirmButtonText: 'Delete room' }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        });
    });

    document.querySelectorAll('[data-confirm-billing-delete]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            window.Swal.fire({
                icon: 'warning',
                title: 'Delete billing?',
                text: 'This billing record will be permanently deleted.',
                showCancelButton: true,
                confirmButtonColor: '#a76258',
                cancelButtonColor: '#718078',
                confirmButtonText: 'Delete billing',
                cancelButtonText: 'Cancel',
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    });

    document.querySelectorAll('[data-confirm-overdue-reminder]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            window.Swal.fire({
                icon: 'warning',
                title: 'Send overdue reminder?',
                text: 'The tenant will receive an overdue notice with their billing breakdown.',
                showCancelButton: true,
                confirmButtonColor: '#a76258',
                cancelButtonColor: '#718078',
                confirmButtonText: 'Send reminder',
                cancelButtonText: 'Cancel',
            }).then((result) => {
                if (! result.isConfirmed) {
                    return;
                }

                window.Swal.fire({
                    title: 'Sending overdue reminder…',
                    text: 'Please wait while the billing notice is emailed.',
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    didOpen: () => window.Swal.showLoading(),
                });
                form.submit();
            });
        });
    });

    document.querySelectorAll('[data-confirm-all-overdue-reminders]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            window.Swal.fire({
                icon: 'warning',
                title: 'Send all overdue reminders?',
                text: 'Every tenant with an overdue billing will receive an individual reminder email.',
                showCancelButton: true,
                confirmButtonColor: '#a76258',
                cancelButtonColor: '#718078',
                confirmButtonText: 'Send all reminders',
                cancelButtonText: 'Cancel',
            }).then((result) => {
                if (! result.isConfirmed) {
                    return;
                }

                window.Swal.fire({
                    title: 'Sending overdue reminders…',
                    text: 'Please wait while the reminder emails are sent.',
                    allowEscapeKey: false,
                    allowOutsideClick: false,
                    didOpen: () => window.Swal.showLoading(),
                });
                form.submit();
            });
        });
    });

    const alerts = document.querySelectorAll('[data-swal-type][data-swal-message]');
    const firstAlert = alerts[0];

    if (!firstAlert) {
        return;
    }

    let countdownInterval;
    const remainingAttempts = firstAlert.dataset.swalAttempts;
    const alertText = Array.from(alerts, (alert) => alert.dataset.swalMessage).join('\n');

    window.Swal.fire({
        icon: firstAlert.dataset.swalType,
        title: firstAlert.dataset.swalTitle || { success: 'Success', warning: 'Please note', error: 'Something went wrong' }[firstAlert.dataset.swalType] || 'Notice',
        text: remainingAttempts === '' || remainingAttempts === undefined
            ? alertText
            : `${alertText}\n\nYou have ${remainingAttempts} login ${remainingAttempts === '1' ? 'try' : 'tries'} left.`,
        confirmButtonColor: '#176b52',
        confirmButtonText: 'Okay',
        timer: firstAlert.dataset.swalTimer ? Number(firstAlert.dataset.swalTimer) * 1000 : firstAlert.dataset.swalType === 'success' ? 4200 : undefined,
        timerProgressBar: Boolean(firstAlert.dataset.swalTimer) || firstAlert.dataset.swalType === 'success',
        didOpen: () => {
            if (!firstAlert.dataset.swalTimer) {
                return;
            }

            const title = window.Swal.getTitle();
            const updateCountdown = () => {
                const seconds = Math.ceil((window.Swal.getTimerLeft() ?? 0) / 1000);
                const minutes = Math.floor(seconds / 60);
                const remainingSeconds = String(seconds % 60).padStart(2, '0');

                if (title) {
                    title.textContent = `Try again in ${minutes}:${remainingSeconds}`;
                }
            };

            updateCountdown();
            countdownInterval = window.setInterval(updateCountdown, 1000);
        },
        willClose: () => window.clearInterval(countdownInterval),
    });
});
