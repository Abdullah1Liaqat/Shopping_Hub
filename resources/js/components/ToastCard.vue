<script setup lang="ts">
import { dismissToast, type ToastItem } from '@/lib/toastStore';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const props = defineProps<{ toast: ToastItem }>();

const DURATION = 3500;

let remaining = DURATION;
let startedAt = 0;
let timer: ReturnType<typeof setTimeout> | undefined;
const paused = ref(false);

const start = () => {
    startedAt = Date.now();
    timer = setTimeout(() => dismissToast(props.toast.id), remaining);
    paused.value = false;
};

const pause = () => {
    clearTimeout(timer);
    remaining -= Date.now() - startedAt;
    paused.value = true;
};

onMounted(start);
onBeforeUnmount(() => clearTimeout(timer));

const badge = computed(
    () =>
        ({
            success: 'bg-sage-600',
            error: 'bg-red-600',
            warning: 'bg-amber-500',
            info: 'bg-sky-600',
        })[props.toast.icon],
);

const glyph = computed(() => ({ success: '✓', error: '!', warning: '!', info: 'i' })[props.toast.icon]);
</script>

<template>
    <div
        class="pointer-events-auto relative overflow-hidden rounded-lg border border-sage-200 bg-white shadow-lg"
        role="status"
        @mouseenter="pause"
        @mouseleave="start"
    >
        <div class="flex items-start gap-3 p-3 pr-10">
            <span
                class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white"
                :class="badge"
            >
                {{ glyph }}
            </span>
            <p class="text-sm leading-snug text-sage-900">{{ toast.title }}</p>
        </div>

        <button
            type="button"
            class="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full text-lg leading-none text-sage-600 hover:bg-sage-100"
            aria-label="Dismiss notification"
            @click="dismissToast(toast.id)"
        >
            ×
        </button>

        <div class="h-0.5 bg-sage-100">
            <div class="toast-progress h-full bg-sage-500" :style="{ animationPlayState: paused ? 'paused' : 'running' }" />
        </div>
    </div>
</template>

<style scoped>
.toast-progress {
    transform-origin: left;
    animation: toast-shrink 3500ms linear forwards;
}

@keyframes toast-shrink {
    from {
        transform: scaleX(1);
    }
    to {
        transform: scaleX(0);
    }
}
</style>
