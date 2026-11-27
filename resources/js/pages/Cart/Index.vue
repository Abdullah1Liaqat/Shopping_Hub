<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice } from '@/lib/format';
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

    <div class="mx-auto max-w-5xl px-4 py-8">
        <h1 class="mb-6 font-display text-3xl font-semibold text-sage-900">Your cart</h1>

        <div v-if="items.length === 0"
            class="rounded-xl border border-dashed border-sage-300 bg-white p-12 text-center">
            <p class="text-sage-800">Your cart is empty.</p>
            <Link href="/shop"
                class="mt-4 inline-block rounded-full bg-sage-600 px-6 py-2.5 font-medium text-white hover:bg-sage-700">
                Start shopping
            </Link>
        </div>

        <div v-else class="grid gap-8 lg:grid-cols-3">
            <div class="space-y-3 lg:col-span-2">
                <div v-for="item in items" :key="item.id"
                    class="flex gap-4 rounded-xl border border-sage-200 bg-white p-3 sm:p-4">
                    <Link :href="`/shop/${item.slug}`"
                        class="h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-sage-50 sm:h-24 sm:w-24">
                        <img v-if="item.image" :src="item.image" :alt="item.name" class="h-full w-full object-cover" />
                    </Link>

                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <Link :href="`/shop/${item.slug}`"
                                class="font-display font-semibold leading-snug text-sage-900 hover:text-sage-600">
                                {{ item.name }}
                            </Link>
                            <button class="shrink-0 text-xs text-sage-600 underline hover:text-red-600"
                                @click="removeItem(item.id)">
                                Remove
                            </button>
                        </div>
                        <p class="text-sm text-sage-700">{{ formatPrice(item.price) }} each</p>

                        <div class="mt-auto flex items-center justify-between pt-3">
                            <div class="flex items-center rounded-full border border-sage-300">
                                <button class="h-8 w-8 rounded-full text-lg text-sage-800 hover:bg-sage-100"
                                    aria-label="Decrease quantity" @click="updateQty(item.id, item.quantity - 1)">
                                    −
                                </button>
                                <span class="w-8 text-center text-sm font-medium">{{ item.quantity }}</span>
                                <button
                                    class="h-8 w-8 rounded-full text-lg text-sage-800 hover:bg-sage-100 disabled:cursor-not-allowed disabled:text-sage-300 disabled:hover:bg-transparent"
                                    aria-label="Increase quantity" :disabled="item.quantity >= item.stock"
                                    @click="updateQty(item.id, item.quantity + 1)">
                                    +
                                </button>
                            </div>
                            <span class="font-display text-lg font-semibold text-sage-800">{{ formatPrice(item.subtotal)
                                }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="h-fit rounded-xl border border-sage-200 bg-white p-5 lg:sticky lg:top-24">
                <h2 class="font-display text-xl font-semibold text-sage-900">Order summary</h2>

                <div class="mt-4 flex justify-between text-sm text-sage-800">
                    <span>Subtotal</span>
                    <span>{{ formatPrice(total) }}</span>
                </div>
                <div class="mt-2 flex justify-between text-sm text-sage-800">
                    <span>Delivery</span>
                    <span>Confirmed on order</span>
                </div>

                <div
                    class="mt-4 flex justify-between border-t border-sage-200 pt-4 font-display text-xl font-semibold text-sage-900">
                    <span>Total</span>
                    <span>{{ formatPrice(total) }}</span>
                </div>

                <Link href="/checkout"
                    class="mt-5 block rounded-full bg-sage-600 px-6 py-3 text-center font-medium text-white transition hover:bg-sage-700">
                    Checkout
                </Link>
                <p class="mt-3 text-center text-xs text-sage-700">Pay with cash on delivery</p>
                <Link href="/shop" class="mt-4 block text-center text-sm text-sage-700 underline">Continue shopping
                </Link>
            </aside>
        </div>
    </div>
</template>