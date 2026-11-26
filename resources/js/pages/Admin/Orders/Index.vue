<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

defineProps<{
    orders: {
        data: {
            id: number;
            tracking_code: string;
            name: string;
            phone: string;
            total: string;
            status: string;
            created_at: string;
        }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();
</script>

<template>

    <Head title="Orders" />

    <div class="mx-auto max-w-5xl p-6">
        <h1 class="mb-6 text-3xl font-bold">Orders</h1>

        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b">
                    <th class="py-2">Code</th>
                    <th>Customer</th>
                    <th>Phone</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="order in orders.data" :key="order.id" class="border-b hover:bg-gray-50">
                    <td class="py-2 font-mono">
                        <Link :href="`/admin/orders/${order.tracking_code}`" class="underline">{{ order.tracking_code }}
                        </Link>
                    </td>
                    <td>{{ order.name }}</td>
                    <td>{{ order.phone }}</td>
                    <td>{{ new Date(order.created_at).toLocaleDateString() }}</td>
                    <td>${{ Number(order.total).toFixed(2) }}</td>
                    <td class="capitalize">{{ order.status === 'pending' ? 'Order placed' : order.status }}</td>
                </tr>
            </tbody>
        </table>

        <div class="mt-6 flex gap-4 text-sm">
            <Link v-if="orders.prev_page_url" :href="orders.prev_page_url" class="underline">← Newer</Link>
            <Link v-if="orders.next_page_url" :href="orders.next_page_url" class="underline">Older →</Link>
        </div>
    </div>
</template>