<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { confirmDialog } from '@/lib/alerts';
import { primaryButton } from '@/lib/ui';
import { Head, Link, router } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

defineProps<{
    couriers: { id: number; name: string; phone: string; open_orders_count: number }[];
}>();

const remove = async (id: number, name: string) => {
    const ok = await confirmDialog({
        title: 'Delete courier?',
        text: `"${name}" will be removed. Past orders stay, but will show no courier.`,
        confirmText: 'Yes, delete',
        danger: true,
    });

    if (ok) {
        router.delete(`/admin/couriers/${id}`, { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="Couriers" />

    <div class="mx-auto max-w-4xl p-4 sm:p-6">
        <div class="mb-5 flex items-center justify-between gap-3">
            <h1 class="font-display text-3xl font-semibold text-sage-900">Couriers</h1>
            <Link href="/admin/couriers/create" :class="primaryButton">Add courier</Link>
        </div>

        <div class="overflow-x-auto rounded-xl border border-sage-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-sage-50 text-xs uppercase tracking-wider text-sage-700">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">WhatsApp / phone</th>
                        <th class="px-4 py-3">Orders in progress</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="c in couriers" :key="c.id" class="border-t border-sage-100 hover:bg-sage-50">
                        <td class="px-4 py-3 font-medium text-sage-900">{{ c.name }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ c.phone }}</td>
                        <td class="px-4 py-3">{{ c.open_orders_count }}</td>
                        <td class="space-x-3 whitespace-nowrap px-4 py-3 text-right">
                            <Link :href="`/admin/couriers/${c.id}/edit`" class="text-sage-800 underline">Edit</Link>
                            <button class="text-red-600 hover:underline" @click="remove(c.id, c.name)">Delete</button>
                        </td>
                    </tr>
                    <tr v-if="couriers.length === 0">
                        <td colspan="4" class="px-4 py-10 text-center text-sage-700">
                            No couriers yet. Add the delivery people or companies you use.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>