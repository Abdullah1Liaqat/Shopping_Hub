<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmDialog } from '@/lib/alerts';

defineOptions({ layout: ShopLayout });

defineProps<{
    products: {
        data: { id: number; name: string; price: string; stock: number; image: string | null }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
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

    <div class="mx-auto max-w-5xl p-6">
        <div class="mb-6 flex items-center justify-between">
            <h1 class="text-3xl font-bold">Products</h1>
            <Link href="/admin/products/create" class="rounded bg-black px-4 py-2 text-white">Add product</Link>
        </div>

        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b">
                    <th class="py-2">Photo</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="product in products.data" :key="product.id" class="border-b">
                    <td class="py-2"><img :src="product.image ?? ''" class="h-12 w-12 rounded object-cover" /></td>
                    <td>{{ product.name }}</td>
                    <td>${{ Number(product.price).toFixed(2) }}</td>
                    <td>{{ product.stock }}</td>
                    <td class="space-x-3 text-right">
                        <Link :href="`/admin/products/${product.id}/edit`" class="underline">Edit</Link>
                        <button class="text-red-600" @click="remove(product.id, product.name)">Delete</button>
                    </td>
                </tr>
            </tbody>
        </table>

        <div class="mt-6 flex gap-4 text-sm">
            <Link v-if="products.prev_page_url" :href="products.prev_page_url" class="underline">← Newer</Link>
            <Link v-if="products.next_page_url" :href="products.next_page_url" class="underline">Older →</Link>
        </div>
    </div>
</template>