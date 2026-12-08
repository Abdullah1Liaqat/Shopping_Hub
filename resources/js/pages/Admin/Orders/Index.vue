<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { formatPrice, statusClass, statusLabel } from '@/lib/format';
import { inputClass, primaryButton } from '@/lib/ui';
import type { Paginated } from '@/types/pagination';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    orders: Paginated<{
        id: number;
        tracking_code: string;
        name: string;
        phone: string;
        total: string;
        status: string;
        created_at: string;
    }>;
    filters: { status: string | null; q: string };
    counts: Record<string, number>;
}>();

const search = ref(props.filters.q);

const allCount = computed(() => Object.values(props.counts).reduce((sum, n) => sum + Number(n), 0));

const tabs = [
    { key: null, label: 'All' },
    { key: 'pending', label: 'Order placed' },
    { key: 'confirmed', label: 'Confirmed' },
    { key: 'dispatched', label: 'Dispatched' },
    { key: 'delivered', label: 'Delivered' },
    { key: 'cancelled', label: 'Cancelled' },
    { key: 'returned', label: 'Returned' },
];

const countFor = (key: string | null) => (key ? Number(props.counts[key] ?? 0) : allCount.value);

const go = (status: string | null, q: string) => {
    router.get(
        '/admin/orders',
        { status: status ?? undefined, q: q || undefined },
        { preserveState: true, replace: true },
    );
};
</script>

<template>

    <Head title="Orders" />

    <div class="mx-auto max-w-6xl p-4 sm:p-6">
        <h1 class="mb-5 font-display text-3xl font-semibold text-sage-900">Orders</h1>

        <div class="mb-4 flex flex-wrap gap-2">
            <button v-for="tab in tabs" :key="tab.label" class="rounded-full border px-4 py-1.5 text-sm transition"
                :class="filters.status === tab.key ? 'border-sage-600 bg-sage-600 text-white' : 'border-sage-300 text-sage-800 hover:bg-sage-100'"
                @click="go(tab.key, search)">
                {{ tab.label }} <span class="opacity-70">({{ countFor(tab.key) }})</span>
            </button>
        </div>

        <div class="mb-5 flex max-w-md gap-2">
            <input v-model="search" placeholder="Search code, name, phone or email" :class="inputClass"
                @keyup.enter="go(filters.status, search)" />
            <button :class="primaryButton" @click="go(filters.status, search)">Search</button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-sage-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-sage-50 text-xs uppercase tracking-wider text-sage-700">
                    <tr>
                        <th class="px-4 py-3">Code</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="order in orders.data" :key="order.id" class="border-t border-sage-100 hover:bg-sage-50">
                        <td class="px-4 py-3 font-mono font-semibold">
                            <Link :href="`/admin/orders/${order.tracking_code}`" class="text-sage-800 underline">
                                {{ order.tracking_code }}
                            </Link>
                        </td>
                        <td class="px-4 py-3">{{ order.name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ order.phone }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ new Date(order.created_at).toLocaleDateString() }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 font-medium">{{ formatPrice(order.total) }}</td>
                        <td class="px-4 py-3">
                            <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="statusClass(order.status)">
                                {{ statusLabel(order.status) }}
                            </span>
                        </td>
                    </tr>
                    <tr v-if="orders.data.length === 0">
                        <td colspan="6" class="px-4 py-10 text-center text-sage-700">No orders found.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :paginator="orders" />
    </div>
</template>