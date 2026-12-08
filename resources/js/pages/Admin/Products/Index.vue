<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { confirmDialog } from '@/lib/alerts';
import { formatPrice } from '@/lib/format';
import { primaryButton } from '@/lib/ui';
import type { Paginated } from '@/types/pagination';
import { Head, Link, router } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

defineProps<{
    products: Paginated<{
        id: number;
        name: string;
        price: string;
        stock: number;
        is_low_stock: boolean;
        image: string | null;
        category: { name: string } | null;
    }>;
}>();

const remove = async (id: number, name: string) => {
    const ok = await confirmDialog({
        title: 'Delete product?',
        text: `"${name}" will be removed permanently.`,
        confirmText: 'Yes, delete',
        danger: true,
    });

    if (ok) {
        router.delete(`/admin/products/${id}`, { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Products" />

    <div class="mx-auto max-w-6xl p-4 sm:p-6">
        <div class="mb-5 flex items-center justify-between gap-3">
            <h1 class="font-display text-3xl font-semibold text-sage-900">
                Products
            </h1>
            <Link href="/admin/products/create" :class="primaryButton"
                >Add product</Link
            >
        </div>

        <div class="overflow-x-auto rounded-xl border border-sage-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead
                    class="bg-sage-50 text-xs tracking-wider text-sage-700 uppercase"
                >
                    <tr>
                        <th class="px-4 py-3">Product</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Price</th>
                        <th class="px-4 py-3">Stock</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="product in products.data"
                        :key="product.id"
                        class="border-t border-sage-100 hover:bg-sage-50"
                    >
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div
                                    class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-sage-50"
                                >
                                    <img
                                        v-if="product.image"
                                        :src="product.image"
                                        class="h-full w-full object-cover"
                                    />
                                </div>
                                <span class="font-medium text-sage-900">{{
                                    product.name
                                }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sage-800">
                            {{ product.category?.name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ formatPrice(product.price) }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
                                :class="
                                    product.stock === 0
                                        ? 'bg-red-50 text-red-700'
                                        : product.is_low_stock
                                          ? 'bg-amber-100 text-amber-800'
                                          : 'bg-sage-100 text-sage-800'
                                "
                            >
                                {{
                                    product.stock === 0
                                        ? 'Sold out'
                                        : product.stock
                                }}
                            </span>
                        </td>
                        <td
                            class="space-x-3 px-4 py-3 text-right whitespace-nowrap"
                        >
                            <Link
                                :href="`/admin/products/${product.id}/edit`"
                                class="text-sage-800 underline"
                                >Edit
                            </Link>
                            <button
                                class="text-red-600 hover:underline"
                                @click="remove(product.id, product.name)"
                            >
                                Delete
                            </button>
                        </td>
                    </tr>
                    <tr v-if="products.data.length === 0">
                        <td
                            colspan="5"
                            class="px-4 py-10 text-center text-sage-700"
                        >
                            No products yet.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :paginator="products" />
    </div>
</template>
