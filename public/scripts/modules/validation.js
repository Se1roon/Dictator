// Client-side validation for forms marked data-validate.
//
// The rules come from the fields themselves: HTML attributes (required, type="email", minlength,
// maxlength) and data-rule for what HTML can't say (password, endpoint, file, see rules.js).
// The messages come from the server too, in the page's language: data-error-<problem> attributes,
// e.g. data-error-required="Enter your email." (helper errorMessages() in src/core/helpers.php).
//
// Errors appear under the field, like the server's own: <p class="form__error" id="<field id>-error">,
// linked with aria-describedby and marked aria-invalid, so screen readers read them with the field.
// Fields are checked on submit, when leaving a field that was changed, and while typing in a field
// that already shows an error (so the message goes away as soon as it's fixed).
//
// Without JavaScript the browser's own checks (the same attributes) apply; the server checks everything anyway.

import { characterCount, endpointProblem, fileProblem, passwordProblem } from './rules.js';
import { message } from './messages.js';

const changedFields = new WeakSet();

export function initValidation() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.noValidate = true; // our messages replace the browser's bubbles

        // Capture: runs before other submit handlers (fetch-form.js), which then see defaultPrevented
        form.addEventListener('submit', (event) => {
            if (!validateForm(form)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, { capture: true });

        form.addEventListener('input', (event) => {
            changedFields.add(event.target);

            if (event.target.getAttribute('aria-invalid') === 'true')
                validateField(event.target);
        });

        form.addEventListener('change', (event) => {
            changedFields.add(event.target);
            validateField(event.target);
            revalidateDependents(form, event.target);
        });

        form.addEventListener('focusout', (event) => {
            if (changedFields.has(event.target))
                validateField(event.target);
        });
    });
}

/**
 * Checks every field of the form and shows the messages. Moves focus to the first invalid field.
 *
 * @returns {boolean} true when the form can be sent
 */
export function validateForm(form) {
    let firstInvalid = null;

    for (const field of form.elements) {
        if (!validateField(field) && firstInvalid === null)
            firstInvalid = field;
    }

    firstInvalid?.focus();

    return firstInvalid === null;
}

/**
 * Checks one field and shows or clears its message.
 *
 * @returns {boolean} true when the field is valid (or isn't checked at all)
 */
export function validateField(field) {
    const problem = problemOf(field);

    if (problem === null) {
        clearFieldError(field);
        return true;
    }

    showFieldError(field, messageFor(field, problem));
    return false;
}

/**
 * The first problem with a field's value, or null. Problem codes match data-error-<code>.
 */
function problemOf(field) {
    if (!isCheckable(field))
        return null;

    const value = field.type === 'file' || field.type === 'checkbox' ? '' : field.value;

    if (field.validity.valueMissing || (field.required && value !== '' && value.trim() === ''))
        return 'required';

    if (field.type === 'file') {
        const file = field.files[0];
        return file ? fileProblem(file, field.accept, Number(field.dataset.maxBytes ?? Infinity)) : null;
    }

    if (value === '')
        return null; // optional and empty

    if (field.validity.typeMismatch || field.validity.patternMismatch)
        return 'invalid';

    // minlength / maxlength by hand: the browser skips them for values it didn't see typed
    if (field.minLength > 0 && characterCount(value) < field.minLength)
        return 'too_short';

    if (field.maxLength > 0 && characterCount(value) > field.maxLength)
        return 'too_long';

    switch (field.dataset.rule) {
        case 'password':
            return passwordProblem(value);
        case 'endpoint':
            return endpointProblem(value.trim(), protocolFor(field));
        default:
            return null;
    }
}

function isCheckable(field) {
    return field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement
        ? !field.disabled && field.type !== 'hidden' && field.willValidate
        : false;
}

/**
 * The protocol an endpoint is checked against: the value of the select named in data-rule-protocol.
 */
function protocolFor(field) {
    return document.getElementById(field.dataset.ruleProtocol)?.value ?? 'https';
}

/**
 * When the protocol changes, an endpoint that was already checked is checked again.
 */
function revalidateDependents(form, changed) {
    if (!changed.id)
        return;

    form.querySelectorAll(`[data-rule-protocol="${CSS.escape(changed.id)}"]`).forEach((field) => {
        if (changedFields.has(field) || field.getAttribute('aria-invalid') === 'true')
            validateField(field);
    });
}

/**
 * data-error-too-short for "too_short", with data-error-invalid and a general text as fallbacks.
 */
function messageFor(field, problem) {
    const key = (code) => 'error' + code.split('_').map((part) => part[0].toUpperCase() + part.slice(1)).join('');

    return field.dataset[key(problem)]
        ?? field.dataset[key(problem === 'required' ? 'required' : 'invalid')]
        ?? message(problem === 'required' ? 'required' : 'invalid');
}

/**
 * Shows a message under a field (also used for errors the server sends back, see fetch-form.js).
 */
export function showFieldError(field, text) {
    if (!field.id)
        return;

    const id = `${field.id}-error`;
    let error = document.getElementById(id);

    if (!error) {
        error = document.createElement('p');
        error.className = 'form__error';
        error.id = id;

        const container = field.closest('.form__field') ?? field.parentElement;
        const hint = container.querySelector('.form__hint');

        if (hint && hint.parentElement === container)
            hint.before(error);
        else
            container.append(error);
    }

    error.textContent = text;
    error.hidden = false;
    field.setAttribute('aria-invalid', 'true');
    setDescribedBy(field, id, true);
}

export function clearFieldError(field) {
    if (!field.id || field.getAttribute('aria-invalid') !== 'true')
        return;

    const id = `${field.id}-error`;
    document.getElementById(id)?.remove();
    field.removeAttribute('aria-invalid');
    setDescribedBy(field, id, false);
}

/**
 * Adds or removes one id in aria-describedby, keeping the others (e.g. the field's hint).
 */
function setDescribedBy(field, id, present) {
    const ids = (field.getAttribute('aria-describedby') ?? '').split(/\s+/).filter((existing) => existing && existing !== id);

    if (present)
        ids.unshift(id);

    if (ids.length > 0)
        field.setAttribute('aria-describedby', ids.join(' '));
    else
        field.removeAttribute('aria-describedby');
}
