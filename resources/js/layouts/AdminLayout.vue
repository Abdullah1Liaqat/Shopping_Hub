<script setup lang="ts">
import { useFlashToasts } from '@/composables/useFlashToasts';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
useFlashToasts();

const links = [
    { href: '/admin/orders', label: 'Orders' },
    { href: '/admin/products', label: 'Products' },
    { href: '/admin/categories', label: 'Categories' },
];

const isActive = (href: string) => page.url.startsWith(href);
</script>

<template>
    <div class="min-h-screen bg-ivory font-sans text-ink md:flex">
        <aside class="bg-sage-900 text-sage-100 md:min-h-screen md:w-56 md:shrink-0">
            <div class="px-4 py-4">
                <Link href="/admin/orders" class="font-display text-xl font-semibold text-white">
                    My Shop <span class="font-sans text-xs font-normal text-sage-300">Admin</span>
                </Link>
            </div>

            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 md:flex-col md:pb-0">
                <Link v-for="link in links" :key="link.href" :href="link.href"
                    class="whitespace-nowrap rounded px-3 py-2 text-sm"
                    :class="isActive(link.href) ? 'bg-sage-700 text-white' : 'text-sage-200 hover:bg-sage-800'">
                    {{ link.label }}
                </Link>

                <Link href="/shop"
                    class="whitespace-nowrap rounded px-3 py-2 text-sm text-sage-200 hover:bg-sage-800 md:mt-6">
                    View shop
                </Link>
                <Link href="/logout" method="post" as="button"
                    class="whitespace-nowrap rounded px-3 py-2 text-left text-sm text-sage-200 hover:bg-sage-800">
                    Log out
                </Link>
            </nav>
        </aside>

        <main class="min-w-0 flex-1">
            <slot />
        </main>
    </div>
</template>