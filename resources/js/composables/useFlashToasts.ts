import { toast } from '@/lib/alerts';
import { router, usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted } from 'vue';

type Flash = { success?: string; error?: string } | undefined;

// Shows the success / error messages that controllers send with ->with('success', '...')
export function useFlashToasts() {
    const page = usePage();

    const show = (flash: Flash) => {
        if (flash?.success) toast.fire({ icon: 'success', title: flash.success });
        if (flash?.error) toast.fire({ icon: 'error', title: flash.error });
    };

    let stop: (() => void) | undefined;

    onMounted(() => {
        show(page.props.shopFlash as Flash);
        stop = router.on('success', (event) => show((event.detail.page.props as any).shopFlash));
    });

    onUnmounted(() => stop?.());
}
