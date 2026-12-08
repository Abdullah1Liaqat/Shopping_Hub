import { pushToast, type ToastIcon } from '@/lib/toastStore';
import Swal from 'sweetalert2';

// Notifications: small stack at the bottom right with a close button (see ToastHost).
// The same call shape as before, so toast.fire({ icon, title }) works everywhere.
export const toast = {
    fire: (options: { icon?: ToastIcon; title: string }): void => {
        pushToast(options);
    },
};

// Confirmations: small, top right, under the header, with Confirm and Cancel buttons.
const compact = Swal.mixin({
    toast: true,
    position: 'top-end',
    customClass: { container: 'shop-confirm-container' },
    showCancelButton: true,
    reverseButtons: true,
    cancelButtonText: 'Cancel',
    cancelButtonColor: '#6b7280',
});

export const confirmDialog = async (options: {
    title: string;
    text: string;
    confirmText?: string;
    danger?: boolean;
}): Promise<boolean> => {
    const result = await compact.fire({
        title: options.title,
        text: options.text,
        icon: options.danger ? 'warning' : 'question',
        confirmButtonText: options.confirmText ?? 'Yes',
        confirmButtonColor: options.danger ? '#dc2626' : '#5b724d',
        focusCancel: !!options.danger,
    });

    return result.isConfirmed;
};

export const promptText = async (title: string, value = ''): Promise<string | null> => {
    const result = await compact.fire({
        title,
        input: 'text',
        inputValue: value,
        confirmButtonText: 'Save',
        confirmButtonColor: '#5b724d',
        inputValidator: (v) => (!v.trim() ? 'Please enter a value' : null),
    });

    return result.isConfirmed ? String(result.value).trim() : null;
};
