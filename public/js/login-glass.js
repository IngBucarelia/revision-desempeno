document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('login-form');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const togglePasswordBtn = document.getElementById('toggle-password');
    const submitBtn = document.getElementById('login-submit');

    if (!form || !emailInput || !passwordInput) {
        return;
    }

    // Mostrar u ocultar contraseña de forma accesible
    if (togglePasswordBtn) {
        togglePasswordBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            togglePasswordBtn.setAttribute('aria-pressed', String(isHidden));
            togglePasswordBtn.setAttribute(
                'aria-label',
                isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña'
            );
        });
    }

    const getClientErrorElement = (input) =>
        document.getElementById(`${input.id}-client-error`);

    const getValidationMessage = (input) => {
        if (input.validity.valueMissing) {
            return input.id === 'email'
                ? 'Ingresa tu correo electrónico.'
                : 'Ingresa tu contraseña.';
        }
        if (input.validity.typeMismatch && input.type === 'email') {
            return 'Ingresa un correo electrónico válido (por ejemplo, usuario@empresa.com).';
        }
        return '';
    };

    const showFieldError = (input, message) => {
        const errorBox = getClientErrorElement(input);
        const textNode = errorBox ? errorBox.querySelector('[data-error-text]') : null;
        if (!errorBox || !textNode) {
            return;
        }
        textNode.textContent = message;
        errorBox.hidden = false;
        input.setAttribute('aria-invalid', 'true');
    };

    const clearFieldError = (input) => {
        const errorBox = getClientErrorElement(input);
        const textNode = errorBox ? errorBox.querySelector('[data-error-text]') : null;
        if (errorBox && textNode) {
            textNode.textContent = '';
            errorBox.hidden = true;
        }
        if (!input.dataset.serverError) {
            input.removeAttribute('aria-invalid');
        }
    };

    const validateField = (input) => {
        const message = getValidationMessage(input);
        if (message) {
            showFieldError(input, message);
            return false;
        }
        clearFieldError(input);
        return true;
    };

    // Validar al salir del campo solo si el usuario interactuó, limpiar mientras escribe
    [emailInput, passwordInput].forEach((input) => {
        let touched = false;

        input.addEventListener('input', () => {
            delete input.dataset.serverError;
            if (input.checkValidity()) {
                clearFieldError(input);
            } else if (touched && input.getAttribute('aria-invalid') === 'true') {
                validateField(input);
            }
        });

        input.addEventListener('blur', () => {
            if (input.value.trim() !== '') {
                touched = true;
                validateField(input);
            }
        });
    });

    // Control de envío: enfocar primer campo inválido y evitar doble envío válido
    form.addEventListener('submit', (event) => {
        const fields = [emailInput, passwordInput];
        let firstInvalid = null;

        fields.forEach((field) => {
            if (!validateField(field) && !firstInvalid) {
                firstInvalid = field;
            }
        });

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Ingresando...';
        }
    });
});
