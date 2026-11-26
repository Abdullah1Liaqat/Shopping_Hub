<script setup lang="ts">
import { usePage, Head, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const cartCount = computed(() => (page.props.cartCount as number) ?? 0);
const addToCart = (id: number) => {
    router.post(`/cart/${id}`, {}, { preserveScroll: true });
};
</script>

<template>
    <div class="min-h-screen bg-white text-black">
        <header class="border-b">
            <nav class="mx-auto flex max-w-6xl items-center justify-between p-4">
                <a href="/shop" class="text-xl font-bold">My Shop</a>
                <div class="flex gap-4 text-sm">
                    <a href="/cart">Cart ({{ cartCount }})</a>
                    <a href="/track">Track order</a>
                    <a href="/login">Log in</a>
                    <a href="/register">Register</a>
                </div>
            </nav>
        </header>
        <main>
            <slot />
        </main>
    </div>
</template>