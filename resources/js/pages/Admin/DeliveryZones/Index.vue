<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { confirmDialog } from '@/lib/alerts';
import { formatPrice } from '@/lib/format';
import { primaryButton } from '@/lib/ui';
import { Head, Link, router } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

defineProps<{
    zones: {
        id: number;
        name: string;
        base_fee: string;
        extra_kg_fee: string;
        is_default: boolean;
        cities: { id: number; name: string }[];
    }[];
}>();

const remove = async (id: number, name: string) => {
    const ok = await confirmDialog({
        title: 'Delete zone?',
        text: `"${name}" and its city list will be removed. Past orders keep their delivery fee.`,
        confirmText: 'Yes, delete',
        danger: true,
    });

    if (ok) {
        router.delete(`/admin/delivery-zones/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Delivery rates" />

    <div class="mx-auto max-w-5xl p-4 sm:p-6">
        <div class="mb-2 flex items-center justify-between gap-3">
            <h1 class="font-display text-3xl font-semibold text-sage-900">Delivery rates</h1>
            <Link href="/admin/delivery-zones/create" :class="primaryButton">Add zone</Link>
        </div>
        <p class="mb-5 max-w-2xl text-sm text-sage-700">
            One zone per distance band. Enter your courier's own tariff: the price for the first kg and the price for each extra kg.
            The customer types a city. A city listed in a zone uses that zone; any other city uses the default zone.
        </p>

        <div class="overflow-x-auto rounded-xl border border-sage-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-sage-50 text-xs uppercase tracking-wider text-sage-700">
                    <tr>
                        <th class="px-4 py-3">Zone</th>
                        <th class="px-4 py-3">First kg</th>
                        <th class="px-4 py-3">Each extra kg</th>
                        <th class="px-4 py-3">Cities</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="z in zones" :key="z.id" class="border-t border-sage-100 align-top hover:bg-sage-50">
                        <td class="px-4 py-3 font-medium text-sage-900">
                            {{ z.name }}
                            <span v-if="z.is_default" class="ml-1 rounded-full bg-sage-100 px-2 py-0.5 text-xs font-medium text-sage-800">
                                default
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3">{{ formatPrice(z.base_fee) }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ formatPrice(z.extra_kg_fee) }}</td>
                        <td class="px-4 py-3 text-sage-800">
                            <span v-if="z.cities.length === 0" class="text-sage-600">
                                {{ z.is_default ? 'All other cities' : 'No cities yet' }}
                            </span>
                            <template v-else>
                                {{ z.cities.slice(0, 6).map((c) => c.name).join(', ') }}
                                <span v-if="z.cities.length > 6" class="text-sage-600"> and {{ z.cities.length - 6 }} more</span>
                                <span v-if="z.is_default" class="text-sage-600">, and all other cities</span>
                            </template>
                        </td>
                        <td class="space-x-3 whitespace-nowrap px-4 py-3 text-right">
                            <Link :href="`/admin/delivery-zones/${z.id}/edit`" class="text-sage-800 underline">Edit</Link>
                            <button class="text-red-600 hover:underline" @click="remove(z.id, z.name)">Delete</button>
                        </td>
                    </tr>
                    <tr v-if="zones.length === 0">
                        <td colspan="5" class="px-4 py-10 text-center text-sage-700">
                            No zones yet. Until you add one, delivery is free for every order.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
