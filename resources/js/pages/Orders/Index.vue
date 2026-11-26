<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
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

    <div class="mx-auto max-w-3xl p-6">
        <h1 class="mb-6 text-3xl font-bold">My orders</h1>

        <div v-if="orders.length === 0" class="text-gray-600">
            You haven't placed any orders yet. <Link href="/shop" class="underline">Go shopping</Link>
        </div>

        <Link v-for="order in orders" :key="order.id" :href="`/orders/${order.tracking_code}`"
            class="mb-3 flex items-center justify-between rounded border p-4 hover:bg-gray-50">
            <div>
                <p class="font-mono font-bold">{{ order.tracking_code }}</p>
                <p class="text-sm text-gray-600">{{ new Date(order.created_at).toLocaleDateString() }}</p>
            </div>
            <div class="text-right">
                <p class="font-semibold">${{ Number(order.total).toFixed(2) }}</p>
                <p class="text-sm capitalize text-gray-600">{{ order.status }}</p>
            </div>
        </Link>
    </div>
</template>