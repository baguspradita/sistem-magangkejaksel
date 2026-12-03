// Minimalist Vanilla JS / Alpine event helpers for shadcn dialogs and interactive UI
const DIALOG_FOCUSABLE_SELECTOR = [
    'a[href]',
    'area[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
    '[contenteditable="true"]',
].join(', ');

const dialogReturnFocusMap = new Map();
const openDialogStack = [];

function isDialogElementOpen(el) {
    if (!el) {
        return false;
    }

    if (el.classList.contains('hidden') || el.style.display === 'none') {
        return false;
    }

    return window.getComputedStyle(el).display !== 'none';
}

function getVisibleFocusableElements(container) {
    if (!container) {
        return [];
    }

    return Array.from(container.querySelectorAll(DIALOG_FOCUSABLE_SELECTOR)).filter((el) => {
        const style = window.getComputedStyle(el);

        return (
            el.offsetParent !== null &&
            !el.hasAttribute('disabled') &&
            el.getAttribute('aria-hidden') !== 'true' &&
            style.display !== 'none' &&
            style.visibility !== 'hidden'
        );
    });
}

function ensureDialogContainerFocusable(dialog) {
    if (dialog && !dialog.hasAttribute('tabindex')) {
        dialog.setAttribute('tabindex', '-1');
    }

    return dialog;
}

function hasAnyOpenDialog() {
    const dialogs = document.querySelectorAll('.ui-dialog, .dialog-root, [role="dialog"]');
    return Array.from(dialogs).some((dialog) => isDialogElementOpen(dialog));
}

function syncBodyScrollLock() {
    if (!document.body) {
        return;
    }

    document.body.classList.toggle('overflow-hidden', hasAnyOpenDialog());
}

function getTopmostOpenDialog() {
    for (let i = openDialogStack.length - 1; i >= 0; i -= 1) {
        const stackedEl = document.getElementById(openDialogStack[i]);
        if (stackedEl && isDialogElementOpen(stackedEl)) {
            return stackedEl;
        }
    }

    const openDialogs = Array.from(document.querySelectorAll('.ui-dialog, .dialog-root, [role="dialog"]')).filter(
        (el) => el.id !== 'global-confirm-dialog' && isDialogElementOpen(el),
    );

    return openDialogs.length > 0 ? openDialogs[openDialogs.length - 1] : null;
}

function focusFirstDialogElement(el) {
    if (!el) {
        return;
    }

    const focusable = getVisibleFocusableElements(el);
    if (focusable.length > 0) {
        focusable[0].focus();
        return;
    }

    ensureDialogContainerFocusable(el).focus();

    window.requestAnimationFrame(() => {
        if (!isDialogElementOpen(el)) {
            return;
        }

        const deferredFocusable = getVisibleFocusableElements(el);
        const active = document.activeElement;
        if (deferredFocusable.length > 0 && (!active || !el.contains(active) || active === el)) {
            deferredFocusable[0].focus();
        }
    });
}

function trapFocusInDialog(event, dialog) {
    const focusable = getVisibleFocusableElements(dialog);
    if (focusable.length === 0) {
        event.preventDefault();
        ensureDialogContainerFocusable(dialog)?.focus();
        return;
    }

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const activeEl = document.activeElement;

    if (!dialog.contains(activeEl) || activeEl === dialog) {
        event.preventDefault();
        (event.shiftKey ? last : first).focus();
        return;
    }

    if (event.shiftKey && activeEl === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && activeEl === last) {
        event.preventDefault();
        first.focus();
    }
}

window.openDialog = function (id) {
    const el = document.getElementById(id);
    if (el) {
        const activeEl = document.activeElement;
        if (activeEl instanceof HTMLElement && !el.contains(activeEl)) {
            dialogReturnFocusMap.set(id, activeEl);
        }

        el.classList.remove('hidden');
        el.style.display = 'block';
        el.setAttribute('aria-hidden', 'false');

        const existingIndex = openDialogStack.indexOf(id);
        if (existingIndex !== -1) {
            openDialogStack.splice(existingIndex, 1);
        }
        openDialogStack.push(id);
        syncBodyScrollLock();

        window.dispatchEvent(new CustomEvent('open-dialog', { detail: id }));
        focusFirstDialogElement(el);
        return;
    }

    window.dispatchEvent(new CustomEvent('open-dialog', { detail: id }));
};

window.closeDialog = function (id) {
    const el = document.getElementById(id);
    if (el) {
        el.style.display = 'none';
        el.setAttribute('aria-hidden', 'true');
    }

    const stackIndex = openDialogStack.indexOf(id);
    if (stackIndex !== -1) {
        openDialogStack.splice(stackIndex, 1);
    }

    window.dispatchEvent(new CustomEvent('close-dialog', { detail: id }));
    syncBodyScrollLock();

    const returnFocusEl = dialogReturnFocusMap.get(id);
    dialogReturnFocusMap.delete(id);
    if (returnFocusEl instanceof HTMLElement && returnFocusEl.isConnected) {
        returnFocusEl.focus();
    }
};

// Global Confirm Dialog State & Helper
let pendingConfirmCallback = null;
let confirmReturnFocus = null;

window.closeConfirmDialog = function () {
    const dialog = document.getElementById('global-confirm-dialog');
    const confirmBtn = document.getElementById('confirm-dialog-confirm-btn');
    if (dialog) {
        dialog.style.display = 'none';
        dialog.classList.add('hidden');
        dialog.setAttribute('aria-hidden', 'true');
    }
    if (confirmBtn) {
        confirmBtn.onclick = null;
    }
    pendingConfirmCallback = null;
    syncBodyScrollLock();

    if (confirmReturnFocus instanceof HTMLElement && confirmReturnFocus.isConnected) {
        confirmReturnFocus.focus();
    }
    confirmReturnFocus = null;
};

window.confirmAction = function (target, options = {}) {
    let confirmTriggerEl = null;
    if (target instanceof HTMLElement) {
        if (target.tagName !== 'FORM') {
            confirmTriggerEl = target;
        } else if (document.activeElement instanceof HTMLElement && document.activeElement !== document.body) {
            confirmTriggerEl = document.activeElement;
        }

        options = {
            title: target.dataset.confirmTitle,
            message: target.dataset.confirmMessage,
            confirmText: target.dataset.confirmText,
            cancelText: target.dataset.confirmCancelText,
            variant: target.dataset.confirmVariant,
            ...options,
        };
        const explicitTarget = target.dataset.confirmTarget || target.getAttribute('data-confirm-target');
        target = explicitTarget || (target instanceof HTMLFormElement ? target : null);
    } else if (document.activeElement instanceof HTMLElement && document.activeElement !== document.body) {
        confirmTriggerEl = document.activeElement;
    }

    const title = options.title || 'Konfirmasi Tindakan';
    const message = options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
    const confirmText = options.confirmText || 'Lanjutkan';
    const cancelText = options.cancelText || 'Batal';
    const variant = options.variant || 'destructive';

    const dialog = document.getElementById('global-confirm-dialog');
    const titleEl = document.getElementById('confirm-dialog-title');
    const messageEl = document.getElementById('confirm-dialog-message');
    const confirmBtn = document.getElementById('confirm-dialog-confirm-btn');
    const cancelBtn = document.getElementById('confirm-dialog-cancel-btn');
    const iconBox = document.getElementById('confirm-dialog-icon-box');

    if (!dialog || !confirmBtn) {
        console.error('Confirmation dialog is unavailable; the requested action was not submitted.');
        return false;
    }

    if (titleEl) titleEl.textContent = title;
    if (messageEl) messageEl.textContent = message;
    if (confirmBtn) {
        confirmBtn.textContent = confirmText;
        confirmBtn.disabled = false;
    }
    if (cancelBtn) cancelBtn.textContent = cancelText;

    // Reset button & icon variant styling
    if (confirmBtn) {
        const baseClass = 'inline-flex min-h-11 sm:min-h-9 items-center justify-center rounded-lg px-3.5 py-2 text-xs font-semibold text-white shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0F3E2C] focus-visible:ring-offset-2 transition-colors cursor-pointer ';
        if (variant === 'destructive') {
            confirmBtn.className = baseClass + 'bg-rose-600 hover:bg-rose-700';
            if (iconBox) iconBox.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600';
        } else if (variant === 'warning') {
            confirmBtn.className = baseClass + 'bg-amber-600 hover:bg-amber-700';
            if (iconBox) iconBox.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600';
        } else {
            confirmBtn.className = baseClass + 'bg-[#0F3E2C] hover:bg-[#0a2d20]';
            if (iconBox) iconBox.className = 'flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-[#0F3E2C]';
        }
    }

    pendingConfirmCallback = () => {
        window.closeConfirmDialog();
        if (typeof target === 'function') {
            target();
            return;
        }

        const form = typeof target === 'string' ? querySelectorSafe(target) : target;
        if (form instanceof HTMLFormElement) {
            if (form.dataset.submitting === 'true') {
                return;
            }
            if (shouldHandleFormLoading(form, confirmTriggerEl)) {
                lockFormForSubmission(form, confirmTriggerEl);
            }
            form.submit();
        } else if (target && typeof target.submit === 'function') {
            target.submit();
        }
    };

    confirmBtn.onclick = pendingConfirmCallback;

    confirmReturnFocus = document.activeElement;
    dialog.classList.remove('hidden');
    dialog.style.display = 'block';
    dialog.setAttribute('aria-hidden', 'false');
    syncBodyScrollLock();
    (cancelBtn || confirmBtn).focus();
    return false;
};

document.addEventListener('keydown', (e) => {
    const confirmDialog = document.getElementById('global-confirm-dialog');
    const isConfirmOpen = isDialogElementOpen(confirmDialog);

    if (e.key === 'Tab') {
        const activeDialog = isConfirmOpen ? confirmDialog : getTopmostOpenDialog();
        if (activeDialog) {
            trapFocusInDialog(e, activeDialog);
        }
        return;
    }

    if (e.key === 'Escape') {
        if (isConfirmOpen) {
            e.preventDefault();
            if (window.closeConfirmDialog) {
                window.closeConfirmDialog();
            }
            return;
        }

        const activeDialog = getTopmostOpenDialog();
        if (activeDialog) {
            e.preventDefault();
            if (activeDialog.id && window.closeDialog) {
                window.closeDialog(activeDialog.id);
            } else {
                activeDialog.style.display = 'none';
                activeDialog.setAttribute('aria-hidden', 'true');
                syncBodyScrollLock();
            }
        }
    }
});

// Global Form Double-Submit Protection & Loading State
const SUBMITTING_SPINNER_HTML = '<span class="inline-block h-3.5 w-3.5 shrink-0 animate-spin rounded-full border-2 border-current border-t-transparent" aria-hidden="true"></span>';
let formSubmitProtectionInitialized = false;

function shouldHandleFormLoading(form, submitter = null) {
    if (!(form instanceof HTMLFormElement)) {
        return false;
    }

    const method = (form.getAttribute('method') || form.method || 'get').trim().toLowerCase();
    if (method === 'get') {
        return false;
    }

    if (form.hasAttribute('data-no-loading') || submitter?.hasAttribute?.('data-no-loading')) {
        return false;
    }

    const formTarget = (submitter?.getAttribute?.('formtarget') || form.getAttribute('target') || '').trim().toLowerCase();
    return formTarget !== '_blank';
}

function getFormSubmitControls(form, submitter = null) {
    const controls = new Set();

    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((el) => {
        controls.add(el);
    });

    if (form.id) {
        document.querySelectorAll(`[form="${escapeCssIdentifier(form.id)}"]`).forEach((el) => {
            const tag = (el.tagName || '').toUpperCase();
            const type = (el.getAttribute('type') || (tag === 'BUTTON' ? 'submit' : '')).toLowerCase();
            if ((tag === 'BUTTON' || tag === 'INPUT') && type === 'submit') {
                controls.add(el);
            }
        });
    }

    if (submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) {
        controls.add(submitter);
    }

    return Array.from(controls);
}

function mirrorSubmitterPayload(form, submitter) {
    form.querySelectorAll('input[data-submitter-mirror="true"]').forEach((el) => el.remove());

    if (!(submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement)) {
        return;
    }

    const name = (submitter.getAttribute('name') || '').trim();
    if (!name) {
        return;
    }

    const mirror = document.createElement('input');
    mirror.type = 'hidden';
    mirror.name = name;
    mirror.value = submitter.value ?? '';
    mirror.setAttribute('data-submitter-mirror', 'true');
    form.appendChild(mirror);
}

function applyButtonLoadingVisual(control) {
    if (!(control instanceof HTMLButtonElement || control instanceof HTMLInputElement)) {
        return;
    }

    if (control.dataset.loadingActive === 'true') {
        return;
    }

    control.dataset.loadingActive = 'true';
    control.setAttribute('aria-busy', 'true');

    const loadingText = (control.dataset.loadingText || '').trim();

    if (control.tagName === 'INPUT') {
        control.dataset.originalValue = control.value;
        control.value = loadingText || 'Memproses...';
        return;
    }

    control.dataset.originalHtml = control.innerHTML;
    const hasVisibleText = control.textContent.trim().length > 0;
    if (hasVisibleText || loadingText !== '') {
        const labelSpan = document.createElement('span');
        labelSpan.textContent = loadingText || 'Memproses...';
        control.innerHTML = SUBMITTING_SPINNER_HTML;
        control.appendChild(labelSpan);
    } else {
        control.innerHTML = `${SUBMITTING_SPINNER_HTML}<span class="sr-only">Memproses...</span>`;
    }
}

function lockFormForSubmission(form, submitter = null) {
    form.dataset.submitting = 'true';
    mirrorSubmitterPayload(form, submitter);

    const controls = getFormSubmitControls(form, submitter);
    const primaryControl = submitter || controls[0] || null;
    if (primaryControl) {
        applyButtonLoadingVisual(primaryControl);
    }

    // Disable controls on the next tick so native form submission keeps all payload values intact
    window.setTimeout(() => {
        if (form.dataset.submitting !== 'true') {
            return;
        }

        controls.forEach((control) => {
            if (!control.disabled) {
                control.dataset.disabledBySubmit = 'true';
                control.disabled = true;
            }
            control.setAttribute('aria-busy', 'true');
        });
    }, 0);
}

function resetFormSubmissionLocks() {
    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
        delete form.dataset.submitting;
        form.querySelectorAll('input[data-submitter-mirror="true"]').forEach((el) => el.remove());
    });

    document.querySelectorAll('[data-disabled-by-submit="true"]').forEach((control) => {
        control.disabled = false;
        control.removeAttribute('aria-busy');
        delete control.dataset.disabledBySubmit;
    });

    document.querySelectorAll('[data-loading-active="true"]').forEach((control) => {
        control.removeAttribute('aria-busy');
        delete control.dataset.loadingActive;
        if (control.tagName === 'INPUT' && control.dataset.originalValue !== undefined) {
            control.value = control.dataset.originalValue;
            delete control.dataset.originalValue;
        } else if (control.dataset.originalHtml !== undefined) {
            control.innerHTML = control.dataset.originalHtml;
            delete control.dataset.originalHtml;
        }
    });
}

function initFormSubmitProtection() {
    if (formSubmitProtectionInitialized) {
        return;
    }

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement)) {
            return;
        }

        const submitter = event.submitter || null;
        if (!shouldHandleFormLoading(form, submitter)) {
            return;
        }

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        lockFormForSubmission(form, submitter);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            resetFormSubmissionLocks();
        }
    });

    formSubmitProtectionInitialized = true;
}

// Global Input Guards, Chained Date Sync, and File Upload Validation
const DEFAULT_PHONE_MAX_LENGTH = 15;
const DEFAULT_NIM_NISN_MAX_LENGTH = 50;
const DEFAULT_FILE_LABEL_TEXT = 'Belum ada berkas dipilih';

const ALLOWED_NAVIGATION_KEYS = new Set([
    'Backspace',
    'Delete',
    'Tab',
    'Enter',
    'Escape',
    'ArrowLeft',
    'ArrowRight',
    'ArrowUp',
    'ArrowDown',
    'Home',
    'End',
]);

let inputGuardsInitialized = false;

function isAllowedControlKey(event) {
    if (event.isComposing || ALLOWED_NAVIGATION_KEYS.has(event.key)) {
        return true;
    }

    // Allow Ctrl/Meta shortcuts (A/C/V/X/Z/Y and browser shortcuts), excluding AltGr combos
    if ((event.ctrlKey || event.metaKey) && !event.altKey) {
        return true;
    }

    return Boolean(event.key && event.key.length > 1);
}

function escapeCssIdentifier(value) {
    if (typeof CSS !== 'undefined' && typeof CSS.escape === 'function') {
        return CSS.escape(value);
    }

    return String(value).replace(/([^\w-])/g, '\\$1');
}

function querySelectorSafe(selector, root = document) {
    if (!selector || !root || typeof root.querySelector !== 'function') {
        return null;
    }

    try {
        return root.querySelector(selector);
    } catch {
        return null;
    }
}

function getGuardedInputTarget(target) {
    if (!target || typeof target.getAttribute !== 'function') {
        return null;
    }

    const tagName = (target.tagName || '').toUpperCase();
    if (tagName !== 'INPUT' && tagName !== 'TEXTAREA') {
        return null;
    }

    const guardType = target.dataset?.inputGuard || target.getAttribute('data-input-guard');
    if (!guardType) {
        return null;
    }

    return { element: target, guardType: guardType.trim() };
}

function resolveMaxLength(input, defaultMaxLength = null) {
    const attr = input.getAttribute('maxlength');
    if (attr !== null && attr !== '') {
        const parsed = Number.parseInt(attr, 10);
        if (!Number.isNaN(parsed) && parsed > 0) {
            return parsed;
        }
    }

    return defaultMaxLength;
}

function updateInputValueSafely(input, nextValue) {
    if (input.value === nextValue) {
        return;
    }

    let selectionStart = null;
    if (input.type !== 'number') {
        try {
            selectionStart = input.selectionStart;
        } catch {
            selectionStart = null;
        }
    }

    const previousLength = input.value.length;
    input.value = nextValue;

    if (selectionStart !== null && document.activeElement === input) {
        const delta = nextValue.length - previousLength;
        const nextCursor = Math.max(0, Math.min(nextValue.length, selectionStart + delta));
        try {
            input.setSelectionRange(nextCursor, nextCursor);
        } catch {
            // Some input types do not support selection ranges
        }
    }
}

function handlePhoneKeydown(event, input) {
    if (/^[0-9]$/.test(event.key)) {
        return;
    }

    if (event.key === '+') {
        const value = input.value || '';
        const selectionStart = typeof input.selectionStart === 'number' ? input.selectionStart : 0;
        const selectionEnd = typeof input.selectionEnd === 'number' ? input.selectionEnd : selectionStart;
        const selectionIncludesPlus = value.slice(selectionStart, selectionEnd).includes('+');
        const hasRemainingPlus = value.includes('+') && !selectionIncludesPlus;

        if (selectionStart === 0 && !hasRemainingPlus) {
            return;
        }
    }

    event.preventDefault();
}

function sanitizePhoneValue(input) {
    const maxLength = resolveMaxLength(input, DEFAULT_PHONE_MAX_LENGTH);
    let sanitized = (input.value || '')
        .replace(/[^0-9+]+/g, '')
        .replace(/(?!^)\+/g, '');

    if (maxLength !== null) {
        sanitized = sanitized.slice(0, maxLength);
    }

    updateInputValueSafely(input, sanitized);
}

function sanitizeDigitsValue(input) {
    const maxLength = resolveMaxLength(input, null);
    let sanitized = (input.value || '').replace(/\D+/g, '');

    if (maxLength !== null) {
        sanitized = sanitized.slice(0, maxLength);
    }

    updateInputValueSafely(input, sanitized);
}

function sanitizeNimNisnValue(input) {
    const maxLength = resolveMaxLength(input, DEFAULT_NIM_NISN_MAX_LENGTH);
    let sanitized = (input.value || '').replace(/[^A-Za-z0-9/.-]+/g, '');

    if (maxLength !== null) {
        sanitized = sanitized.slice(0, maxLength);
    }

    updateInputValueSafely(input, sanitized);
}

function clampIntegerValue(input, rawValue, isNativeNumber, isBlur) {
    let numericValue = Number(rawValue);
    if (!Number.isFinite(numericValue)) {
        return isNativeNumber ? '' : rawValue;
    }

    let value = rawValue;
    if (isNativeNumber && !Number.isInteger(numericValue)) {
        numericValue = Math.trunc(numericValue);
        value = String(numericValue);
    }

    const maxAttr = input.getAttribute('max');
    if (maxAttr !== null && maxAttr !== '') {
        const max = Number(maxAttr);
        if (Number.isFinite(max) && numericValue > max) {
            numericValue = max;
            value = String(max);
        }
    }

    if (isBlur) {
        const minAttr = input.getAttribute('min');
        if (minAttr !== null && minAttr !== '') {
            const min = Number(minAttr);
            if (Number.isFinite(min) && numericValue < min) {
                value = String(min);
            }
        } else if (numericValue < 0) {
            value = '0';
        }
    }

    return value;
}

function sanitizeIntegerInput(input, isBlur) {
    const isNativeNumber = (input.type || '').toLowerCase() === 'number';
    let value = input.value || '';

    if (!isNativeNumber) {
        value = value.replace(/\D+/g, '');
        const maxLength = resolveMaxLength(input, null);
        if (maxLength !== null) {
            value = value.slice(0, maxLength);
        }
    } else if (isBlur && input.validity?.badInput) {
        input.value = '';
        return;
    }

    if (value !== '') {
        value = clampIntegerValue(input, value, isNativeNumber, isBlur);
    }

    updateInputValueSafely(input, value);
}

function handleInputGuardKeydown(event) {
    const guarded = getGuardedInputTarget(event.target);
    if (!guarded || guarded.element.readOnly || guarded.element.disabled) {
        return;
    }

    if (isAllowedControlKey(event)) {
        return;
    }

    const { element, guardType } = guarded;

    if (guardType === 'phone') {
        handlePhoneKeydown(event, element);
        return;
    }

    if (guardType === 'digits' || guardType === 'integer') {
        if (!/^[0-9]$/.test(event.key)) {
            event.preventDefault();
        }
        return;
    }

    if (guardType === 'nim-nisn') {
        if (!/^[A-Za-z0-9/.-]$/.test(event.key)) {
            event.preventDefault();
        }
    }
}

function handleInputGuardValue(event, isBlur) {
    const guarded = getGuardedInputTarget(event.target);
    if (!guarded) {
        return;
    }

    const { element, guardType } = guarded;

    if (guardType === 'phone') {
        sanitizePhoneValue(element);
    } else if (guardType === 'digits') {
        sanitizeDigitsValue(element);
    } else if (guardType === 'integer') {
        sanitizeIntegerInput(element, isBlur);
    } else if (guardType === 'nim-nisn') {
        sanitizeNimNisnValue(element);
    }
}

function isDateBeforeMin(targetValue, minVal, targetType) {
    if (!targetValue || !minVal) {
        return false;
    }

    if (targetType === 'datetime-local' && targetValue.includes('T') && minVal.includes('T')) {
        const targetTime = Date.parse(targetValue);
        const minTime = Date.parse(minVal);
        if (!Number.isNaN(targetTime) && !Number.isNaN(minTime)) {
            return targetTime < minTime;
        }
    }

    return targetValue < minVal;
}

function syncDateMin(targetEl) {
    if (!targetEl || typeof targetEl.getAttribute !== 'function') {
        return;
    }

    const sourceSelector = (targetEl.dataset?.dateMinFrom || targetEl.getAttribute('data-date-min-from') || '').trim();
    if (!sourceSelector) {
        return;
    }

    if (targetEl.dataset && targetEl.dataset.baseMin === undefined) {
        targetEl.dataset.baseMin = targetEl.getAttribute('min') || '';
    }

    const sourceEl = querySelectorSafe(sourceSelector);
    if (!sourceEl) {
        return;
    }

    const targetType = (targetEl.type || targetEl.getAttribute('type') || '').toLowerCase();
    const sourceType = (sourceEl.type || sourceEl.getAttribute('type') || '').toLowerCase();
    const sourceValue = (sourceEl.value || '').trim();
    const targetValue = (targetEl.value || '').trim();

    if (sourceValue === '') {
        const baseMin = targetEl.dataset?.baseMin || '';
        if (baseMin) {
            targetEl.min = baseMin;
        } else {
            targetEl.min = '';
            targetEl.removeAttribute('min');
        }

        if (typeof targetEl.setCustomValidity === 'function') {
            if (baseMin && targetValue !== '' && isDateBeforeMin(targetValue, baseMin, targetType)) {
                targetEl.setCustomValidity(`Nilai tidak boleh lebih awal dari ${baseMin.replace('T', ' ')}.`);
            } else {
                targetEl.setCustomValidity('');
            }
        }
        return;
    }

    let minVal = sourceValue;
    if (targetType === 'date' && (sourceType === 'datetime-local' || sourceValue.includes('T'))) {
        minVal = sourceValue.split('T')[0];
    } else if (targetType === 'datetime-local' && (sourceType === 'date' || !sourceValue.includes('T'))) {
        if (/^\d{4}-\d{2}-\d{2}$/.test(sourceValue)) {
            minVal = `${sourceValue}T00:00`;
        }
    }

    targetEl.min = minVal;

    if (typeof targetEl.setCustomValidity === 'function') {
        if (targetValue === '') {
            targetEl.setCustomValidity('');
        } else if (isDateBeforeMin(targetValue, minVal, targetType)) {
            targetEl.setCustomValidity(`Nilai tidak boleh lebih awal dari ${minVal.replace('T', ' ')}.`);
        } else {
            targetEl.setCustomValidity('');
        }
    }
}

function syncAllDateMins() {
    document.querySelectorAll('[data-date-min-from]').forEach((targetEl) => {
        syncDateMin(targetEl);
    });
}

function handleDateSyncEvent(event) {
    const changedEl = event.target;
    if (!changedEl || typeof changedEl.matches !== 'function') {
        return;
    }

    if (changedEl.hasAttribute('data-date-min-from')) {
        syncDateMin(changedEl);
    }

    document.querySelectorAll('[data-date-min-from]').forEach((targetEl) => {
        const selector = (targetEl.dataset?.dateMinFrom || targetEl.getAttribute('data-date-min-from') || '').trim();
        if (!selector) {
            return;
        }

        try {
            if (changedEl.matches(selector)) {
                syncDateMin(targetEl);
            }
        } catch {
            // Ignore malformed selectors
        }
    });
}

function formatMaxFileSize(maxKb) {
    if (maxKb >= 1024) {
        const mb = maxKb % 1024 === 0 ? String(maxKb / 1024) : (maxKb / 1024).toFixed(1);
        return `${mb} MB (${maxKb} KB)`;
    }

    return `${maxKb} KB`;
}

function validateSelectedFile(file, allowedExtensions, maxKb) {
    if (allowedExtensions.length > 0) {
        const nameParts = (file.name || '').split('.');
        const extension = nameParts.length > 1 ? nameParts.pop().toLowerCase() : '';
        if (!extension || !allowedExtensions.includes(extension)) {
            const listLabel = allowedExtensions.map((ext) => ext.toUpperCase()).join(', ');
            return `Format berkas "${file.name}" tidak didukung. Ekstensi yang diizinkan: ${listLabel}.`;
        }
    }

    if (Number.isFinite(maxKb) && maxKb > 0 && file.size > maxKb * 1024) {
        return `Ukuran berkas "${file.name}" melebihi batas maksimal ${formatMaxFileSize(maxKb)}.`;
    }

    return '';
}

function getFileFieldContainer(input) {
    const explicitWrapper = input.closest('[data-document-field], [data-file-field], [data-file-wrapper]');
    if (explicitWrapper) {
        return explicitWrapper;
    }

    if (input.parentElement?.tagName === 'LABEL') {
        return input.parentElement.parentElement;
    }

    return input.parentElement;
}

function findExistingFileErrorElement(input) {
    const targetSelector = (input.dataset?.fileErrorTarget || input.getAttribute('data-file-error-target') || '').trim();
    if (targetSelector) {
        const explicitTarget = querySelectorSafe(targetSelector);
        if (explicitTarget) {
            return explicitTarget;
        }
    }

    const container = getFileFieldContainer(input);
    return container ? container.querySelector('[data-file-error]') : null;
}

function createFileErrorElement(input) {
    const errorEl = document.createElement('p');
    errorEl.setAttribute('data-file-error', '');
    errorEl.setAttribute('data-file-error-generated', 'true');
    errorEl.setAttribute('role', 'alert');
    errorEl.className = 'mt-1 text-xs text-rose-700';

    const anchor = input.parentElement?.tagName === 'LABEL' ? input.parentElement : input;
    anchor.insertAdjacentElement('afterend', errorEl);
    return errorEl;
}

function setFileError(errorEl, message) {
    if (!errorEl) {
        return;
    }

    if (message) {
        if (errorEl.classList.contains('hidden')) {
            errorEl.dataset.fileErrorAutoHide = '1';
            errorEl.classList.remove('hidden');
        }
        errorEl.textContent = message;
        return;
    }

    errorEl.textContent = '';
    if (errorEl.dataset?.fileErrorAutoHide === '1' || errorEl.hasAttribute('data-file-error-generated')) {
        errorEl.classList.add('hidden');
    }
}

function resetFileInputLabel(input) {
    let labelEl = null;

    const labelSelector = (input.dataset?.fileLabelTarget || input.getAttribute('data-file-label-target') || '').trim();
    if (labelSelector) {
        labelEl = querySelectorSafe(labelSelector);
    }

    if (!labelEl && input.id) {
        const assocLabel = querySelectorSafe(`label[for="${escapeCssIdentifier(input.id)}"]`);
        if (assocLabel) {
            labelEl = assocLabel.querySelector('[data-file-label], [class*="file-label-"], [id*="replace-label-"], span');
        }
    }

    if (!labelEl) {
        const container = getFileFieldContainer(input);
        if (container) {
            labelEl = container.querySelector('[data-file-label], [class*="file-label-"], [id*="replace-label-"]');
        }
    }

    if (!labelEl) {
        return;
    }

    labelEl.textContent = labelEl.dataset?.defaultLabel || DEFAULT_FILE_LABEL_TEXT;
    labelEl.classList.add('italic', 'text-slate-600');
    labelEl.classList.remove('text-slate-900', 'text-slate-800', 'text-slate-700', 'text-slate-500', 'font-medium');
}

function parseAllowedExtensions(input) {
    const rawExtensions = (input.dataset?.allowedExtensions || input.getAttribute('data-allowed-extensions') || '').trim();
    return rawExtensions
        .split(',')
        .map((ext) => ext.trim().toLowerCase().replace(/^\./, ''))
        .filter(Boolean);
}

function handleFileGuardChange(event) {
    const input = event.target;
    if (!input || (input.tagName || '').toUpperCase() !== 'INPUT' || (input.type || '').toLowerCase() !== 'file') {
        return;
    }

    const hasMaxKb = input.hasAttribute('data-max-kb');
    const hasAllowedExt = input.hasAttribute('data-allowed-extensions');
    if (!hasMaxKb && !hasAllowedExt) {
        return;
    }

    let errorEl = findExistingFileErrorElement(input);
    const files = input.files ? Array.from(input.files) : [];

    if (files.length === 0) {
        setFileError(errorEl, '');
        if (typeof input.setCustomValidity === 'function') {
            input.setCustomValidity('');
        }
        return;
    }

    const allowedExtensions = parseAllowedExtensions(input);
    const rawMaxKb = (input.dataset?.maxKb || input.getAttribute('data-max-kb') || '').trim();
    const maxKb = rawMaxKb !== '' ? Number(rawMaxKb) : 0;

    let errorMessage = '';
    for (const file of files) {
        errorMessage = validateSelectedFile(file, allowedExtensions, maxKb);
        if (errorMessage) {
            break;
        }
    }

    if (errorMessage) {
        input.value = '';
        resetFileInputLabel(input);
        if (!errorEl) {
            errorEl = createFileErrorElement(input);
        }
        setFileError(errorEl, errorMessage);
        return;
    }

    setFileError(errorEl, '');
    if (typeof input.setCustomValidity === 'function') {
        input.setCustomValidity('');
    }
}

function initInputGuards() {
    if (!inputGuardsInitialized) {
        document.addEventListener('keydown', handleInputGuardKeydown);
        // Capture phase ensures input/change consumers read sanitized values and cleared files
        document.addEventListener('input', (event) => {
            handleInputGuardValue(event, false);
            handleDateSyncEvent(event);
        }, true);
        document.addEventListener('blur', (event) => {
            handleInputGuardValue(event, true);
        }, true);
        document.addEventListener('change', (event) => {
            handleDateSyncEvent(event);
            handleFileGuardChange(event);
        }, true);

        inputGuardsInitialized = true;
    }

    syncAllDateMins();
}

window.syncDateMin = syncDateMin;
window.initInputGuards = initInputGuards;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initInputGuards();
        initFormSubmitProtection();
    });
} else {
    initInputGuards();
    initFormSubmitProtection();
}
