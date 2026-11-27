<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted } from 'vue';
import { toast } from '@/lib/alerts';

const page = usePage();
const cartCount = computed(() => (page.props.cartCount as number) ?? 0);
const user = computed(() => (page.props.auth as any)?.user);
const isAdmin = computed(() => !!page.props.isAdmin);

type Flash = { success?: string; error?: string } | undefined;

const showFlash = (flash: Flash) => {
    if (flash?.success) toast.fire({ icon: 'success', title: flash.success });
    if (flash?.error) toast.fire({ icon: 'error', title: flash.error });
};

let stopListening: (() => void) | undefined;

onMounted(() => {
    showFlash(page.props.shopFlash as Flash);

    stopListening = router.on('success', (event) => {
        showFlash((event.detail.page.props as any).shopFlash);
    });
});

onUnmounted(() => stopListening?.());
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
                        <Link href="/settings/profile">Account</Link>
                        <template v-if="user?.is_admin">
                            <a href="/admin/orders">Admin: Orders</a>
                            <a href="/admin/products">Admin: Products</a>
                            <Link href="/admin/categories">Admin: Categories</Link>
                        </template>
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