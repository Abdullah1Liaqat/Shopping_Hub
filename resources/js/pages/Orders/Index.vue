<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice, statusClass, statusLabel } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

defineProps<{
    orders: {
        id: number;
        tracking_code: string;
        total: string;
        status: string;
        created_at: string;
    }[];
}>();
</script>

<template>

    <Head title="My orders" />

    <div class="mx-auto max-w-2xl px-4 py-8">
        <h1 class="mb-6 font-display text-3xl font-semibold text-sage-900">My orders</h1>

        <div v-if="orders.length === 0"
            class="rounded-xl border border-dashed border-sage-300 bg-white p-10 text-center text-sage-800">
            You haven't placed any orders yet.
            <Link href="/shop" class="font-medium underline">Go shopping</Link>
        </div>

        <Link v-for="order in orders" :key="order.id" :href="`/orders/${order.tracking_code}`"
            class="mb-3 flex items-center justify-between gap-4 rounded-xl border border-sage-200 bg-white p-4 transition hover:-translate-y-0.5 hover:shadow-md">
            <div>
                <p class="font-mono font-bold tracking-wider text-sage-900">{{ order.tracking_code }}</p>
                <p class="text-sm text-sage-700">{{ new Date(order.created_at).toLocaleDateString() }}</p>
            </div>
            <div class="text-right">
                <p class="font-display text-lg font-semibold text-sage-800">{{ formatPrice(order.total) }}</p>
                <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-medium"
                    :class="statusClass(order.status)">
                    {{ statusLabel(order.status) }}
                </span>
            </div>
        </Link>
    </div>
</template>