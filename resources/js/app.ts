import { createInertiaApp } from '@inertiajs/vue3';
import { createApp } from 'vue';
import ToastHost from '@/components/ToastHost.vue';
import { initializeTheme } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import ShopLayout from '@/layouts/ShopLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { initializeFlashToast } from '@/lib/flashToast';

const appName =
    (typeof document !== 'undefined'
        ? document.querySelector<HTMLMetaElement>('meta[name="app-name"]')?.content
        : null) ||
    import.meta.env.VITE_APP_NAME ||
    'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
            case name.startsWith('teams/'):
                return [ShopLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#5b724d',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// This will listen for flash toast data from the server...
initializeFlashToast();

// Notification stack (bottom right). It lives in its own small Vue app so it is
// always on screen, whichever layout a page uses.
if (typeof document !== 'undefined') {
    const host = document.createElement('div');
    document.body.appendChild(host);
    createApp(ToastHost).mount(host);
}
