<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    product: {
        id: number;
        name: string;
        description: string;
        price: string;
        image: string | null;
        stock: number;
    };
}>();

const addToCart = () => {
    router.post(`/cart/${props.product.id}`, {}, { preserveScroll: true });
};
</script>

<template>

    <Head :title="product.name" />

    <div class="mx-auto max-w-4xl p-6">
        <Link href="/shop" class="text-sm text-gray-600">← Back to shop</Link>

        <div class="mt-4 grid gap-8 md:grid-cols-2">
            <img :src="product.image ?? ''" :alt="product.name" class="w-full rounded-lg border object-cover" />

            <div>
                <h1 class="text-3xl font-bold">{{ product.name }}</h1>
                <p class="mt-2 text-2xl font-semibold">${{ product.price }}</p>
                <p class="mt-4 text-gray-700">{{ product.description }}</p>
                <p class="mt-4 text-sm" :class="product.stock > 0 ? 'text-green-700' : 'text-red-600'">
                    {{ product.stock > 0 ? `${product.stock} in stock` : 'Out of stock' }}
                </p>
                <button class="mt-6 rounded bg-black px-5 py-2 text-white disabled:opacity-50"
                    :disabled="product.stock === 0" @click="addToCart">
                    Add to cart
                </button>
            </div>
        </div>
    </div>
</template>