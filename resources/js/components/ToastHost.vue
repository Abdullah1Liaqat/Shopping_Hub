<script setup lang="ts">
import ToastCard from '@/components/ToastCard.vue';
import { toasts } from '@/lib/toastStore';
</script>

<template>
    <div class="pointer-events-none fixed bottom-4 right-4 z-[1100] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2">
        <ToastCard v-for="t in toasts" :key="t.id" :toast="t" />
    </div>
</template>
