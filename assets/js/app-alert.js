(function (global) {
    'use strict';

    const ICONS = {
        success: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>',
        error: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>',
        warning: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.3 3.9 2.8 17a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"></path><path d="M12 9v4m0 4h.01"></path></svg>',
        info: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5m0-8h.01"></path></svg>',
        question: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M9.6 9a2.5 2.5 0 1 1 4.2 1.8c-1.1 1-1.8 1.4-1.8 2.7m0 3h.01"></path></svg>'
    };

    const ICON_COLORS = {
        success: 'success',
        error: 'error',
        warning: 'warning',
        info: 'info',
        question: 'info'
    };

    let activeDialog = null;
    let toastViewport = null;

    function appendRichText(target, value) {
        const template = document.createElement('template');
        template.innerHTML = String(value ?? '');
        const allowed = new Set(['SPAN', 'BR', 'B', 'STRONG', 'EM', 'SMALL']);

        function appendNode(node, parent) {
            if (node.nodeType === Node.TEXT_NODE) {
                parent.appendChild(document.createTextNode(node.textContent || ''));
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE) return;
            if (!allowed.has(node.tagName)) {
                parent.appendChild(document.createTextNode(node.textContent || ''));
                return;
            }

            const clean = document.createElement(node.tagName.toLowerCase());
            const classes = Array.from(node.classList).filter(name => /^[a-zA-Z0-9_:-]+$/.test(name));
            if (classes.length) clean.className = classes.join(' ');
            node.childNodes.forEach(child => appendNode(child, clean));
            parent.appendChild(clean);
        }

        template.content.childNodes.forEach(node => appendNode(node, target));
    }

    function createElement(tag, className, text) {
        const element = document.createElement(tag);
        if (className) element.className = className;
        if (text !== undefined) element.textContent = text;
        return element;
    }

    function createInput(options) {
        if (!options.input) return null;

        const group = createElement('div', 'app-alert-input-group');
        const inputId = `app-alert-input-${Date.now()}`;
        if (options.inputLabel) {
            const label = createElement('label', 'app-alert-input-label', options.inputLabel);
            label.htmlFor = inputId;
            group.appendChild(label);
        }

        let input;
        if (options.input === 'textarea') {
            input = createElement('textarea', 'app-alert-input');
            input.rows = 3;
        } else if (options.input === 'select' || options.input === 'radio') {
            input = createElement(options.input === 'select' ? 'select' : 'div', 'app-alert-input-options');
            if (options.input === 'select') {
                const placeholder = createElement('option', '', options.inputPlaceholder || 'Seleccione una opción');
                placeholder.value = '';
                input.appendChild(placeholder);
            }
            const entries = Object.entries(options.inputOptions || {});
            entries.forEach(([value, labelText]) => {
                if (options.input === 'select') {
                    const option = createElement('option', '', labelText);
                    option.value = value;
                    input.appendChild(option);
                } else {
                    const label = createElement('label', 'app-alert-radio-option');
                    const radio = document.createElement('input');
                    radio.type = 'radio';
                    radio.name = inputId;
                    radio.value = value;
                    label.append(radio, document.createTextNode(String(labelText)));
                    input.appendChild(label);
                }
            });
        } else {
            input = document.createElement('input');
            input.type = options.input === 'email' || options.input === 'number' || options.input === 'password'
                || options.input === 'url' || options.input === 'tel' || options.input === 'file'
                || options.input === 'checkbox' || options.input === 'range'
                ? options.input
                : 'text';
            input.className = 'app-alert-input';
        }

        input.id = inputId;
        if (options.inputPlaceholder && options.input !== 'select') input.placeholder = options.inputPlaceholder;
        if (options.inputValue !== undefined && options.input !== 'file') {
            if (options.input === 'checkbox') input.checked = Boolean(options.inputValue);
            else if (options.input === 'radio') {
                input.querySelectorAll('input[type="radio"]').forEach(radio => {
                    radio.checked = radio.value === String(options.inputValue);
                });
            } else input.value = String(options.inputValue);
        }
        if (options.inputAttributes && typeof options.inputAttributes === 'object') {
            Object.entries(options.inputAttributes).forEach(([name, value]) => {
                if (/^[a-zA-Z_:][a-zA-Z0-9_.:-]*$/.test(name)) input.setAttribute(name, String(value));
            });
        }
        group.appendChild(input);
        return { group, input };
    }

    function inputValue(context) {
        const input = context.input;
        if (!input) return undefined;
        if (context.options.input === 'radio') return input.querySelector('input:checked')?.value || '';
        if (context.options.input === 'checkbox') return input.checked;
        if (context.options.input === 'file') return input.files?.[0] || null;
        return input.value;
    }

    function createToast(options) {
        if (!toastViewport) {
            toastViewport = createElement('div', 'app-alert-toast-viewport');
            toastViewport.setAttribute('aria-live', 'polite');
            toastViewport.setAttribute('aria-relevant', 'additions');
            document.body.appendChild(toastViewport);
        }

        const type = ICON_COLORS[options.icon] || 'info';
        const toast = createElement('div', `app-alert-toast app-alert-toast--${type}`);
        toast.setAttribute('role', options.icon === 'error' ? 'alert' : 'status');
        const icon = createElement('span', 'app-alert-toast-icon');
        icon.innerHTML = ICONS[options.icon] || ICONS.info;
        toast.appendChild(icon);

        const message = createElement('div', 'app-alert-toast-message');
        appendRichText(message, options.title || options.text || '');
        toast.appendChild(message);

        const close = createElement('button', 'app-alert-toast-close', '×');
        close.type = 'button';
        close.setAttribute('aria-label', 'Cerrar notificación');
        toast.appendChild(close);

        const progress = createElement('span', 'app-alert-toast-progress');
        toast.appendChild(progress);
        toastViewport.appendChild(toast);

        const duration = Math.max(1000, Number(options.timer) || 3500);
        progress.style.animationDuration = `${duration}ms`;
        let resolveToast;
        const result = new Promise(resolve => { resolveToast = resolve; });
        let timer = global.setTimeout(dismiss, duration);

        function dismiss() {
            if (!toast.isConnected) return;
            global.clearTimeout(timer);
            toast.classList.add('app-alert-toast--leaving');
            global.setTimeout(() => {
                toast.remove();
                if (toastViewport && !toastViewport.childElementCount) {
                    toastViewport.remove();
                    toastViewport = null;
                }
                resolveToast({ isDismissed: true, dismiss: 'timer' });
            }, 180);
        }

        close.addEventListener('click', () => {
            global.clearTimeout(timer);
            dismiss();
        });
        return result;
    }

    function fire(configuration = {}) {
        const options = typeof configuration === 'string' ? { text: configuration } : { ...configuration };
        if (options.toast) return createToast(options);

        if (activeDialog) closeDialog(activeDialog, { isDismissed: true, dismiss: 'superseded' });

        const previouslyFocused = document.activeElement;
        const backdrop = createElement('div', 'app-alert-backdrop');
        const dialog = createElement('section', 'app-alert-dialog');
        dialog.setAttribute('role', options.showCancelButton ? 'alertdialog' : 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('tabindex', '-1');
        if (options.width) {
            const width = String(options.width);
            if (/^\d+(?:\.\d+)?(?:px|rem|em|%)$/.test(width)) dialog.style.width = width;
        }
        if (options.html || options.input === 'textarea' || options.input === 'select' || options.width) {
            dialog.classList.add('app-alert-dialog--wide');
        }

        const header = createElement('header', 'app-alert-header');
        const title = createElement('h2', 'app-alert-title');
        appendRichText(title, options.title || '');
        header.appendChild(title);
        if (options.showCloseButton) {
            const closeButton = createElement('button', 'app-alert-close', '×');
            closeButton.type = 'button';
            closeButton.setAttribute('aria-label', 'Cerrar');
            header.appendChild(closeButton);
        }
        dialog.appendChild(header);

        const body = createElement('div', 'app-alert-body');
        const iconType = options.icon && ICONS[options.icon] ? options.icon : '';
        if (iconType) {
            const icon = createElement('span', `app-alert-icon app-alert-icon--${ICON_COLORS[iconType]}`);
            icon.innerHTML = ICONS[iconType];
            body.appendChild(icon);
        }

        const content = createElement('div', 'app-alert-content');
        if (options.html !== undefined) content.innerHTML = String(options.html);
        else if (options.text) content.textContent = String(options.text);
        if (options.imageUrl) {
            const image = document.createElement('img');
            image.className = 'app-alert-image';
            image.src = String(options.imageUrl);
            image.alt = String(options.imageAlt || '');
            content.prepend(image);
        }
        const input = createInput(options);
        if (input) content.appendChild(input.group);
        body.appendChild(content);
        dialog.appendChild(body);

        const validation = createElement('div', 'app-alert-validation');
        validation.setAttribute('role', 'alert');
        validation.setAttribute('aria-live', 'assertive');
        dialog.appendChild(validation);

        if (options.footer) {
            const footer = createElement('footer', 'app-alert-footer-note');
            footer.innerHTML = String(options.footer);
            dialog.appendChild(footer);
        }

        const actions = createElement('div', 'app-alert-actions');
        const cancel = options.showCancelButton
            ? createElement('button', 'app-alert-button app-alert-button--cancel', options.cancelButtonText || 'Cancelar')
            : null;
        const deny = options.showDenyButton
            ? createElement('button', 'app-alert-button app-alert-button--deny', options.denyButtonText || 'No')
            : null;
        const confirm = options.showConfirmButton === false
            ? null
            : createElement('button', 'app-alert-button app-alert-button--confirm', options.confirmButtonText || 'Aceptar');

        if (cancel) {
            cancel.type = 'button';
            actions.appendChild(cancel);
        }
        if (deny) {
            deny.type = 'button';
            actions.appendChild(deny);
        }
        if (confirm) {
            confirm.type = 'button';
            actions.appendChild(confirm);
        }
        if (options.reverseButtons) actions.classList.add('app-alert-actions--reverse');
        if (cancel || deny || confirm) dialog.appendChild(actions);

        const context = {
            backdrop,
            dialog,
            options,
            input: input ? input.input : null,
            validation,
            confirm,
            resolve: null,
            loading: false,
            close: null,
            previouslyFocused
        };
        activeDialog = context;
        context.close = result => closeDialog(context, result);

        let resolveDialog;
        const resultPromise = new Promise(resolve => { resolveDialog = resolve; });
        context.resolve = resolveDialog;
        document.body.appendChild(backdrop);
        backdrop.appendChild(dialog);
        document.body.classList.add('app-alert-open');

        const applyDismiss = (reason) => {
            context.close({ isConfirmed: false, isDenied: false, isDismissed: true, dismiss: reason });
        };
        const outsideAllowed = () => typeof options.allowOutsideClick === 'function'
            ? options.allowOutsideClick()
            : options.allowOutsideClick !== false;
        const escapeAllowed = () => typeof options.allowEscapeKey === 'function'
            ? options.allowEscapeKey()
            : options.allowEscapeKey !== false;

        const onBackdropClick = event => {
            if (event.target === backdrop && outsideAllowed()) applyDismiss('backdrop');
        };
        const onKeyDown = event => {
            if (event.key === 'Escape' && escapeAllowed()) {
                event.preventDefault();
                applyDismiss('esc');
            }
            if (event.key === 'Enter' && context.confirm && event.target === context.input) {
                event.preventDefault();
                confirmDialog();
            }
        };
        context.cleanup = () => {
            backdrop.removeEventListener('click', onBackdropClick);
            document.removeEventListener('keydown', onKeyDown);
        };
        backdrop.addEventListener('click', onBackdropClick);
        document.addEventListener('keydown', onKeyDown);
        if (cancel) cancel.addEventListener('click', () => applyDismiss('cancel'));
        if (deny) deny.addEventListener('click', () => {
            context.close({ isConfirmed: false, isDenied: true, isDismissed: false });
        });
        if (confirm) confirm.addEventListener('click', confirmDialog);
        const closeButton = header.querySelector('.app-alert-close');
        if (closeButton) closeButton.addEventListener('click', () => applyDismiss('close'));

        function showValidationMessage(message) {
            validation.textContent = String(message || '');
            validation.classList.toggle('app-alert-validation--visible', Boolean(message));
            if (context.input) context.input.focus();
            return false;
        }

        async function confirmDialog() {
            if (!confirm || context.loading) return;
            validation.textContent = '';
            validation.classList.remove('app-alert-validation--visible');
            let value = inputValue(context);

            try {
                if (typeof options.inputValidator === 'function') {
                    const validationMessage = await options.inputValidator(value);
                    if (validationMessage) {
                        showValidationMessage(validationMessage);
                        return;
                    }
                }
                if (typeof options.preConfirm === 'function') {
                    if (options.showLoaderOnConfirm) showLoading();
                    const confirmedValue = await options.preConfirm(value);
                    if (validation.textContent || confirmedValue === false) {
                        if (context.loading) setLoading(false);
                        return;
                    }
                    if (confirmedValue !== undefined) value = confirmedValue;
                }
            } catch (error) {
                if (context.loading) setLoading(false);
                console.error('Error al confirmar el diálogo:', error);
                showValidationMessage(error instanceof Error ? error.message : 'No se pudo completar la acción.');
                return;
            }

            context.close({ isConfirmed: true, isDenied: false, isDismissed: false, value });
        }

        if (typeof options.didOpen === 'function') {
            try {
                options.didOpen(dialog);
            } catch (error) {
                console.error('Error al abrir el diálogo:', error);
            }
        }
        if (context.input) context.input.focus();
        else if (confirm) confirm.focus();
        else dialog.focus();

        return resultPromise;
    }

    function setLoading(loading) {
        if (!activeDialog) return;
        activeDialog.loading = loading;
        const dialog = activeDialog.dialog;
        dialog.classList.toggle('app-alert-dialog--loading', loading);
        if (activeDialog.confirm) activeDialog.confirm.disabled = loading;
        if (loading) {
            if (!dialog.querySelector('.app-alert-spinner')) {
                const spinner = createElement('span', 'app-alert-spinner');
                spinner.setAttribute('aria-hidden', 'true');
                const body = dialog.querySelector('.app-alert-body');
                if (body) body.prepend(spinner);
            }
        } else {
            dialog.querySelector('.app-alert-spinner')?.remove();
        }
    }

    function closeDialog(context, result) {
        if (!context || activeDialog !== context) return;
        activeDialog = null;
        if (typeof context.cleanup === 'function') context.cleanup();
        if (typeof context.options.willClose === 'function') {
            try { context.options.willClose(context.dialog); } catch (error) { console.error(error); }
        }
        context.backdrop.remove();
        document.body.classList.remove('app-alert-open');
        if (typeof context.options.didClose === 'function') {
            try { context.options.didClose(); } catch (error) { console.error(error); }
        }
        if (context.previouslyFocused && typeof context.previouslyFocused.focus === 'function') {
            context.previouslyFocused.focus();
        }
        if (context.resolve) context.resolve(result);
    }

    const AppAlert = {
        fire,
        alert(title, text, icon = 'info') {
            return fire({ title, text, icon });
        },
        confirm(title, text, options = {}) {
            return fire({
                title,
                text,
                icon: options.icon || 'warning',
                ...options,
                showCancelButton: true,
                confirmButtonText: options.confirmButtonText || 'Sí, continuar',
                cancelButtonText: options.cancelButtonText || 'Cancelar'
            }).then(result => result.isConfirmed);
        },
        toast(message, type = 'info', duration = 3500) {
            return fire({ toast: true, title: message, icon: type, timer: duration });
        },
        showValidationMessage(message) {
            if (!activeDialog) return false;
            const validation = activeDialog.dialog.querySelector('.app-alert-validation');
            if (!validation) return false;
            validation.textContent = String(message || '');
            validation.classList.toggle('app-alert-validation--visible', Boolean(message));
            activeDialog.input?.focus();
            return false;
        },
        showLoading() {
            setLoading(true);
        },
        close() {
            if (activeDialog) {
                closeDialog(activeDialog, { isConfirmed: false, isDenied: false, isDismissed: true, dismiss: 'close' });
            }
        },
        isVisible() {
            return Boolean(activeDialog);
        },
        isLoading() {
            return Boolean(activeDialog && activeDialog.loading);
        },
        getPopup() {
            return activeDialog ? activeDialog.dialog : null;
        },
        getHtmlContainer() {
            return activeDialog ? activeDialog.dialog.querySelector('.app-alert-content') : null;
        },
        getInput() {
            return activeDialog ? activeDialog.input : null;
        }
    };

    global.AppAlert = AppAlert;
})(window);
