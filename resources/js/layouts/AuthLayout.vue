<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <header class="sticky top-0 z-40 border-b border-sage-200 bg-ivory/95 backdrop-blur">
        <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
            <Link href="/shop" class="font-display text-2xl font-semibold tracking-tight text-sage-800">
                Shopping Hub
            </Link>

        </nav>
    </header>

    <AuthLayout :title="title" :description="description">
        <slot />
    </AuthLayout>
</template>