<script setup lang="ts">
import ProductCard from '@/components/ProductCard.vue';
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    products: {
        id: number;
        name: string;
        slug: string;
        price: string;
        image: string | null;
        stock: number;
        is_low_stock: boolean;
    }[];
}>();

const page = usePage();
const ids = computed(() => (page.props.wishlistIds as number[]) ?? []);
// A card disappears as soon as its heart is un-clicked
const visible = computed(() => props.products.filter((p) => ids.value.includes(p.id)));
</script>

<template>

    <Head title="Wishlist" />

    <div class="mx-auto max-w-6xl px-4 py-8">
        <h1 class="mb-6 font-display text-3xl font-semibold text-sage-900">Your wishlist</h1>

        <div v-if="visible.length === 0"
            class="rounded-xl border border-dashed border-sage-300 bg-white p-12 text-center">
            <p class="text-sage-800">Nothing saved yet. Tap the heart on any product to keep it here.</p>
            <Link href="/shop"
                class="mt-4 inline-block rounded-full bg-sage-600 px-6 py-2.5 font-medium text-white hover:bg-sage-700">
                Browse products
            </Link>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <ProductCard v-for="product in visible" :key="product.id" :product="product" />
        </div>
    </div>
</template>