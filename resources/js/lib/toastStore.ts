import { reactive } from 'vue';

export type ToastIcon = 'success' | 'error' | 'info' | 'warning';

export type ToastItem = { id: number; icon: ToastIcon; title: string };

// Shared by the toast stack (ToastHost). Notifications never touch SweetAlert2,
// so an open confirmation is never closed by a notification.
export const toasts = reactive<ToastItem[]>([]);

const MAX_VISIBLE = 4;
let counter = 0;

export const pushToast = (options: { icon?: ToastIcon; title: string }): number => {
    const id = ++counter;

    toasts.push({ id, icon: options.icon ?? 'info', title: options.title });

    // Keep the stack short: drop the oldest ones
    while (toasts.length > MAX_VISIBLE) {
        toasts.shift();
    }

    return id;
};

export const dismissToast = (id: number): void => {
    const index = toasts.findIndex((t) => t.id === id);

    if (index !== -1) {
        toasts.splice(index, 1);
    }
};
