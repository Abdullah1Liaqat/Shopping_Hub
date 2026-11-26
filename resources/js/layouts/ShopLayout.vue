<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const cartCount = computed(() => (page.props.cartCount as number) ?? 0);
const user = computed(() => (page.props.auth as any)?.user);
</script>

<template>
    <div class="min-h-screen bg-white text-black">
        <header class="border-b">
            <nav class="mx-auto flex max-w-6xl items-center justify-between p-4">
                <a href="/shop" class="text-xl font-bold">My Shop</a>
                <div class="flex items-center gap-4 text-sm">
                    <a href="/track">Track order</a>
                    <a href="/cart">Cart ({{ cartCount }})</a>
                    <template v-if="user">
                        <span>Hi, {{ user.name }}</span>
                        <a href="/my-orders">My orders</a>
                        <Link href="/logout" method="post" as="button">Log out</Link>
                    </template>
                    <template v-else>
                        <a href="/login">Log in</a>
                        <a href="/register">Register</a>
                    </template>
                </div>
            </nav>
        </header>
        <main>
            <slot />
        </main>
    </div>
</template>