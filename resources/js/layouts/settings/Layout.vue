<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'My orders',
        href: '/my-orders',
    },
    {
        title: 'Profile',
        href: editProfile(),
    },
    {
        title: 'Security',
        href: editSecurity(),
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="mx-auto max-w-5xl px-4 py-8">
        <h1 class="font-display text-3xl font-semibold text-sage-900">Account</h1>
        <p class="mt-1 text-sm text-sage-700">Manage your orders, profile and password</p>

        <div class="mt-6 flex flex-col gap-6 lg:flex-row lg:items-start">
            <aside class="w-full lg:w-56 lg:shrink-0">
                <nav class="flex gap-1 overflow-x-auto rounded-xl border border-sage-200 bg-white p-2 lg:flex-col"
                    aria-label="Account">
                    <Link v-for="item in sidebarNavItems" :key="toUrl(item.href)" :href="item.href"
                        class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition"
                        :class="isCurrentOrParentUrl(item.href) ? 'bg-sage-600 text-white' : 'text-sage-800 hover:bg-sage-50'">
                        {{ item.title }}
                    </Link>
                </nav>
            </aside>

            <div class="min-w-0 flex-1 rounded-xl border border-sage-200 bg-white p-5 sm:p-6">
                <section class="max-w-xl space-y-12">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>