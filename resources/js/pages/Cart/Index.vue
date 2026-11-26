<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

defineProps<{
    items: {
        id: number;
        name: string;
        slug: string;
        image: string | null;
        price: number;
        quantity: number;
        stock: number;
        subtotal: number;
    }[];
    total: number;
}>();

const updateQty = (id: number, quantity: number) => {
    router.patch(`/cart/${id}`, { quantity }, { preserveScroll: true });
};

const removeItem = (id: number) => {
    router.delete(`/cart/${id}`, { preserveScroll: true });
};
</script>

<template>

    <Head title="Your cart" />

    <div class="mx-auto max-w-4xl p-6">
        <h1 class="mb-6 text-3xl font-bold">Your cart</h1>

        <div v-if="items.length === 0" class="text-gray-600">
            Your cart is empty. <Link href="/shop" class="underline">Go shopping</Link>
        </div>

        <div v-else>
            <div v-for="item in items" :key="item.id" class="flex items-center gap-4 border-b py-4">
                <img :src="item.image ?? ''" :alt="item.name" class="h-20 w-20 rounded object-cover" />

                <div class="flex-1">
                    <Link :href="`/shop/${item.slug}`" class="font-semibold hover:underline">{{ item.name }}</Link>
                    <p class="text-sm text-gray-600">${{ item.price.toFixed(2) }} each</p>
                </div>

                <div class="flex items-center gap-2">
                    <button class="rounded border px-2" @click="updateQty(item.id, item.quantity - 1)">−</button>
                    <span class="w-6 text-center">{{ item.quantity }}</span>
                    <button class="rounded border px-2 disabled:opacity-50" :disabled="item.quantity >= item.stock"
                        @click="updateQty(item.id, item.quantity + 1)">
                        +
                    </button>
                </div>

                <span class="w-20 text-right font-semibold">${{ item.subtotal.toFixed(2) }}</span>

                <button class="text-sm text-red-600" @click="removeItem(item.id)">Remove</button>
            </div>

            <div class="mt-6 flex items-center justify-between">
                <span class="text-xl font-bold">Total: ${{ total.toFixed(2) }}</span>
                <Link href="/checkout" class="rounded bg-black px-5 py-2 text-white">Checkout</Link>
            </div>
        </div>
    </div>
</template>