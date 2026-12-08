<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import WishlistButton from '@/components/WishlistButton.vue';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    product: {
        id: number;
        name: string;
        description: string;
        price: string;
        image: string | null;
        stock: number;
        is_low_stock: boolean;
        images: { id: number; path: string; position: number }[];
    };
}>();

const gallery = computed(() =>
    [props.product.image, ...props.product.images.map((i) => i.path)].filter(
        (p): p is string => !!p,
    ),
);

const selected = ref<string | null>(gallery.value[0] ?? null);

watch(gallery, (g) => {
    selected.value = g[0] ?? null;
});

const addToCart = () => {
    router.post(`/cart/${props.product.id}`, {}, { preserveScroll: true });
};
</script>

<template>
    <Head :title="product.name" />

    <div class="mx-auto max-w-5xl px-4 py-8">
        <Link href="/shop" class="text-sm text-sage-700 hover:text-sage-900"
            >← Back to shop</Link
        >

        <div class="mt-5 grid gap-8 md:grid-cols-2 md:gap-12">
            <div>
                <div
                    class="aspect-square overflow-hidden rounded-2xl border border-sage-200 bg-white"
                >
                    <img
                        v-if="selected"
                        :src="selected"
                        :alt="product.name"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full items-center justify-center text-sage-500"
                    >
                        No image
                    </div>
                </div>

                <div v-if="gallery.length > 1" class="mt-3 flex gap-3">
                    <button
                        v-for="src in gallery"
                        :key="src"
                        class="h-16 w-16 overflow-hidden rounded-lg border-2 transition"
                        :class="
                            src === selected
                                ? 'border-sage-600'
                                : 'border-sage-200 opacity-70 hover:opacity-100'
                        "
                        @click="selected = src"
                    >
                        <img :src="src" class="h-full w-full object-cover" />
                    </button>
                </div>
            </div>

            <div>
                <h1
                    class="font-display text-3xl leading-tight font-semibold text-sage-900 sm:text-4xl"
                >
                    {{ product.name }}
                </h1>
                <p
                    class="mt-3 font-display text-3xl font-semibold text-sage-700"
                >
                    {{ formatPrice(product.price) }}
                </p>

                <p
                    class="mt-4 inline-block rounded-full px-3 py-1 text-xs font-medium"
                    :class="
                        product.stock === 0
                            ? 'bg-red-50 text-red-700'
                            : product.is_low_stock
                              ? 'bg-brass text-white'
                              : 'bg-sage-100 text-sage-800'
                    "
                >
                    {{
                        product.stock === 0
                            ? 'Sold out'
                            : product.is_low_stock
                              ? `Only ${product.stock} left`
                              : 'In stock'
                    }}
                </p>

                <p
                    class="mt-5 leading-relaxed whitespace-pre-line text-sage-900/80"
                >
                    {{ product.description }}
                </p>

                <div class="mt-8 flex items-center gap-3">
                    <button
                        class="flex-1 rounded-full bg-sage-600 px-6 py-3 font-medium text-white transition hover:bg-sage-700 disabled:cursor-not-allowed disabled:bg-sage-200 disabled:text-sage-500 sm:flex-none sm:px-10"
                        :disabled="product.stock === 0"
                        @click="addToCart"
                    >
                        {{ product.stock === 0 ? 'Sold out' : 'Add to cart' }}
                    </button>
                    <WishlistButton :product-id="product.id" />
                </div>

                <ul
                    class="mt-8 space-y-1.5 border-t border-sage-200 pt-5 text-sm text-sage-800"
                >
                    <li>✓ Cash on delivery available</li>
                    <li>✓ Track your order with the code we email you</li>
                </ul>
            </div>
        </div>
    </div>
</template>
