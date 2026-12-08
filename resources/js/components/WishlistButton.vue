<script setup lang="ts">
import { confirmDialog } from '@/lib/alerts';
import { router, usePage } from '@inertiajs/vue3';
import { Heart } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

const props = defineProps<{ productId: number }>();

const page = usePage();
const user = computed(() => (page.props.auth as any)?.user);
const serverSaved = computed(() => ((page.props.wishlistIds as number[]) ?? []).includes(props.productId));

// What the heart shows. It changes instantly on click, before the server answers.
const saved = ref(serverSaved.value);

let timer: ReturnType<typeof setTimeout> | undefined;
let seq = 0;
let active = 0; // number of the request currently in flight (0 = none)

// Follow the server, but never while the latest click is still waiting or being sent
watch(serverSaved, (value) => {
    if (!timer && !active) saved.value = value;
});

const send = () => {
    timer = undefined;

    if (saved.value === serverSaved.value && !active) return;

    const mine = ++seq;
    active = mine;

    router.put(
        `/wishlist/${props.productId}`,
        { saved: saved.value },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['wishlistIds', 'shopFlash'],
            onFinish: () => {
                if (active !== mine) return; // a newer request took over

                active = 0;

                if (!timer) saved.value = serverSaved.value;
            },
        },
    );
};

const toggle = async () => {
    if (!user.value) {
        const ok = await confirmDialog({
            title: 'Log in to save items',
            text: 'Log in or create an account to keep a wishlist.',
            confirmText: 'Log in',
        });

        if (ok) router.visit('/login');

        return;
    }

    saved.value = !saved.value;

    clearTimeout(timer);
    timer = setTimeout(send, 300);
};
</script>

<template>
    <button type="button"
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-sage-300 bg-white text-sage-700 transition hover:bg-sage-50"
        :aria-label="saved ? 'Remove from wishlist' : 'Save to wishlist'"
        :title="saved ? 'Remove from wishlist' : 'Save to wishlist'" @click="toggle">
        <Heart class="h-4 w-4" :class="saved ? 'fill-red-500 text-red-500' : ''" />
    </button>
</template>