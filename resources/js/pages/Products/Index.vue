<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import ShopLayout from '@/layouts/ShopLayout.vue';

defineOptions({ layout: ShopLayout });

defineProps<{
    products: {
        id: number;
        name: string;
        slug: string;
        description: string;
        price: string;
        image: string | null;
        stock: number;
    }[];
}>();
</script>

<template>

    <Head title="Shop" />

    <div class="mx-auto max-w-6xl p-6">
        <h1 class="mb-6 text-3xl font-bold">Shop</h1>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="product in products" :key="product.id" class="overflow-hidden rounded-lg border">
                <img :src="product.image ?? ''" :alt="product.name" class="h-48 w-full object-cover" />
                <div class="p-4">
                    <h2 class="text-lg font-semibold">{{ product.name }}</h2>
                    <p class="mt-1 line-clamp-2 text-sm text-gray-600">{{ product.description }}</p>
                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-lg font-bold">${{ product.price }}</span>
                        <button class="rounded bg-black px-3 py-1 text-white disabled:opacity-50"
                            :disabled="product.stock === 0">
                            Add to cart
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>