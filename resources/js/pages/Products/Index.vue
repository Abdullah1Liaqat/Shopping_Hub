<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

type Category = { id: number; name: string; slug: string; children?: Category[] };

defineProps<{
    products: {
        data: {
            id: number;
            name: string;
            slug: string;
            description: string;
            price: string;
            image: string | null;
            stock: number;
        }[];
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    categories: Category[];
    activeCategory: string | null;
}>();

const addToCart = (id: number) => {
    router.post(`/cart/${id}`, {}, { preserveScroll: true });
};
</script>

<template>

    <Head title="Shop" />

    <div class="mx-auto flex max-w-6xl gap-8 p-6">
        <aside class="hidden w-52 shrink-0 md:block">
            <h2 class="mb-3 font-semibold">Categories</h2>
            <Link href="/shop" class="block py-1" :class="!activeCategory ? 'font-bold' : ''">All products</Link>
            <div v-for="cat in categories" :key="cat.id" class="mt-2">
                <Link :href="`/shop?category=${cat.slug}`" class="block py-1"
                    :class="activeCategory === cat.slug ? 'font-bold' : ''">
                    {{ cat.name }}
                </Link>
                <Link v-for="child in cat.children" :key="child.id" :href="`/shop?category=${child.slug}`"
                    class="ml-4 block py-0.5 text-sm text-gray-600"
                    :class="activeCategory === child.slug ? 'font-bold text-black' : ''">
                    {{ child.name }}
                </Link>
            </div>
        </aside>

        <div class="flex-1">
            <h1 class="mb-6 text-3xl font-bold">Shop</h1>

            <p v-if="products.data.length === 0" class="text-gray-600">No products in this category yet.</p>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="product in products.data" :key="product.id" class="overflow-hidden rounded-lg border">
                    <Link :href="`/shop/${product.slug}`">
                        <img v-if="product.image" :src="product.image" :alt="product.name"
                            class="h-48 w-full object-cover" />
                        <div v-else
                            class="flex h-48 w-full items-center justify-center bg-gray-100 text-sm text-gray-500">No
                            image</div>
                    </Link>
                    <div class="p-4">
                        <Link :href="`/shop/${product.slug}`" class="text-lg font-semibold hover:underline">{{
                            product.name }}</Link>
                        <p class="mt-1 line-clamp-2 text-sm text-gray-600">{{ product.description }}</p>
                        <div class="mt-4 flex items-center justify-between">
                            <span class="text-lg font-bold">${{ product.price }}</span>
                            <button class="rounded bg-black px-3 py-1 text-white disabled:opacity-50"
                                :disabled="product.stock === 0" @click="addToCart(product.id)">
                                {{ product.stock === 0 ? 'Sold out' : 'Add to cart' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex gap-4 text-sm">
                <Link v-if="products.prev_page_url" :href="products.prev_page_url" class="underline">← Previous</Link>
                <Link v-if="products.next_page_url" :href="products.next_page_url" class="underline">Next →</Link>
            </div>
        </div>
    </div>
</template>