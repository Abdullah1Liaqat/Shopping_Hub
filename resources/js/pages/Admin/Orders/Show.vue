<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { confirmDialog } from '@/lib/alerts';


defineOptions({ layout: AdminLayout });

const props = defineProps<{
    order: {
        id: number;
        tracking_code: string;
        name: string;
        email: string;
        phone: string;
        address: string;
        total: string;
        status: string;
        items: { id: number; name: string; price: string; quantity: number }[];
    };
}>();

const form = useForm({ status: props.order.status });

const save = async () => {
    if (form.status === 'cancelled') {
        const ok = await confirmDialog({
            title: 'Cancel this order?',
            text: 'Items go back into stock and the customer is emailed. This cannot be undone.',
            confirmText: 'Yes, cancel order',
            danger: true,
        });

        if (!ok) return;
    } else if (form.status !== 'pending') {
        const ok = await confirmDialog({
            title: `Mark as ${form.status}?`,
            text: 'If the status changed, the customer gets an email.',
            confirmText: 'Yes, update',
        });

        if (!ok) return;
    }

    form.patch(`/admin/orders/${props.order.tracking_code}`, { preserveScroll: true });
};
</script>

<template>

    <Head :title="`Order ${order.tracking_code}`" />

    <div class="mx-auto max-w-3xl p-6">
        <Link href="/admin/orders" class="text-sm text-gray-600">← All orders</Link>
        <h1 class="mt-2 text-3xl font-bold">Order {{ order.tracking_code }}</h1>

        <div class="mt-6 rounded border p-4 text-sm">
            <p class="font-semibold">{{ order.name }}</p>
            <p>{{ order.phone }} · {{ order.email }}</p>
            <p class="mt-1">{{ order.address }}</p>
        </div>

        <div class="mt-6">
            <div v-for="item in order.items" :key="item.id" class="flex justify-between border-b py-2">
                <span>{{ item.name }} × {{ item.quantity }}</span>
                <span>${{ (Number(item.price) * item.quantity).toFixed(2) }}</span>
            </div>
            <p class="mt-3 text-xl font-bold">Total: ${{ Number(order.total).toFixed(2) }}</p>
        </div>

        <div class="mt-8 flex items-center gap-3">
            <select v-model="form.status" class="rounded border p-2" :disabled="order.status === 'cancelled'">
                <option value="pending">Order placed</option>
                <option value="dispatched">Dispatched</option>
                <option value="delivered">Delivered</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button class="rounded bg-black px-5 py-2 text-white disabled:opacity-50"
                :disabled="form.processing || order.status === 'cancelled'" @click="save">
                Update status
            </button>
        </div>
    </div>
</template>