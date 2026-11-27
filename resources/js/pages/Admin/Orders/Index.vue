<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import type { Paginated } from '@/types/pagination';
import Pagination from '@/components/Pagination.vue';

defineOptions({ layout: AdminLayout });


defineProps<{
    orders: Paginated<{
        id: number;
        tracking_code: string;
        name: string;
        phone: string;
        total: string;
        status: string;
        created_at: string;
    }>;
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

        <Pagination :paginator="orders" />
    </div>
</template>