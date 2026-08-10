(function (window) {
    'use strict';

    var buttonStates = new WeakMap();
    var feedbackSequence = 0;

    function asElement(target) {
        return target && target.nodeType === 1 ? target : null;
    }

    function setButtonLoading(button, loading, loadingLabel) {
        button = asElement(button);
        if (!button) {
            return;
        }

        if (loading) {
            if (!buttonStates.has(button)) {
                buttonStates.set(button, {
                    disabled: button.disabled,
                    nodes: Array.prototype.slice.call(button.childNodes)
                });
            }

            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.classList.add('kj-is-loading');
            button.textContent = loadingLabel || 'Memproses...';
            return;
        }

        var state = buttonStates.get(button);
        if (state) {
            button.textContent = '';
            state.nodes.forEach(function (node) {
                button.appendChild(node);
            });
            button.disabled = state.disabled;
            buttonStates.delete(button);
        }

        button.removeAttribute('aria-busy');
        button.classList.remove('kj-is-loading');
    }

    function formControls(form) {
        return Array.prototype.slice.call(form.elements || []).filter(function (control) {
            return control && control.name;
        });
    }

    function clearFormErrors(form) {
        form = asElement(form);
        if (!form) {
            return;
        }

        formControls(form).forEach(function (control) {
            control.classList.remove('kj-is-invalid');
            control.removeAttribute('aria-invalid');

            var feedbackId = control.getAttribute('data-kj-feedback-id');
            if (feedbackId) {
                var feedback = document.getElementById(feedbackId);
                if (feedback && feedback.hasAttribute('data-kj-generated')) {
                    feedback.remove();
                }
                control.removeAttribute('data-kj-feedback-id');
                var describedBy = (control.getAttribute('aria-describedby') || '')
                    .split(/\s+/)
                    .filter(function (id) { return id && id !== feedbackId; });
                if (describedBy.length) {
                    control.setAttribute('aria-describedby', describedBy.join(' '));
                } else {
                    control.removeAttribute('aria-describedby');
                }
            }
        });
    }

    function errorMessage(value) {
        if (Array.isArray(value)) {
            return value.filter(Boolean).join(' ');
        }
        return value == null ? '' : String(value);
    }

    function setFormErrors(form, errors) {
        form = asElement(form);
        if (!form || !errors || typeof errors !== 'object') {
            return;
        }

        clearFormErrors(form);
        var firstInvalid = null;

        Object.keys(errors).forEach(function (name, index) {
            var control = form.elements.namedItem(name) || form.elements.namedItem('input[' + name + ']');
            var message = errorMessage(errors[name]);
            if (!control || !message) {
                return;
            }

            if (!control.nodeType && control.length) {
                control = control[0];
            }
            control = asElement(control);
            if (!control) {
                return;
            }

            feedbackSequence += 1;
            var feedbackId = 'kj-feedback-' + feedbackSequence + '-' + index;
            var feedback = document.createElement('p');
            feedback.id = feedbackId;
            feedback.className = 'kj-feedback kj-feedback--error';
            feedback.setAttribute('data-kj-generated', 'true');
            feedback.setAttribute('role', 'alert');
            feedback.textContent = message;

            control.classList.add('kj-is-invalid');
            control.setAttribute('aria-invalid', 'true');
            var existingDescription = control.getAttribute('aria-describedby');
            control.setAttribute('aria-describedby', existingDescription ? existingDescription + ' ' + feedbackId : feedbackId);
            control.setAttribute('data-kj-feedback-id', feedbackId);
            control.insertAdjacentElement('afterend', feedback);
            firstInvalid = firstInvalid || control;
        });

        if (firstInvalid && typeof firstInvalid.focus === 'function') {
            firstInvalid.focus();
        }
    }

    function setFormBusy(form, busy, loadingLabel) {
        form = asElement(form);
        if (!form) {
            return;
        }

        form.setAttribute('aria-busy', busy ? 'true' : 'false');
        Array.prototype.slice.call(form.querySelectorAll('[type="submit"]')).forEach(function (button) {
            setButtonLoading(button, busy, loadingLabel);
        });
    }

    window.KJPPTUI = Object.freeze({
        clearFormErrors: clearFormErrors,
        setButtonLoading: setButtonLoading,
        setFormBusy: setFormBusy,
        setFormErrors: setFormErrors
    });
}(window));
