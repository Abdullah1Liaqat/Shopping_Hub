import Swal from 'sweetalert2';

export const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
});

export const confirmDialog = async (options: {
    title: string;
    text: string;
    confirmText?: string;
    danger?: boolean;
}): Promise<boolean> => {
    const result = await Swal.fire({
        title: options.title,
        text: options.text,
        icon: options.danger ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: options.confirmText ?? 'Yes',
        confirmButtonColor: options.danger ? '#dc2626' : '#111827',
    });

    return result.isConfirmed;
};

export const promptText = async (title: string, value = ''): Promise<string | null> => {
    const result = await Swal.fire({
        title,
        input: 'text',
        inputValue: value,
        showCancelButton: true,
        confirmButtonColor: '#111827',
        inputValidator: (v) => (!v.trim() ? 'Name is required' : null),
    });

    return result.isConfirmed ? String(result.value).trim() : null;
};