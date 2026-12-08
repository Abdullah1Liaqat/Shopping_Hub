<script setup lang="ts">
import WishlistButton from '@/components/WishlistButton.vue';
import { formatPrice } from '@/lib/format';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ShoppingCart } from '@lucide/vue';
import { computed } from 'vue';

const props = defineProps<{
    product: {
        id: number;
        name: string;
        slug: string;
        price: string;
        image: string | null;
        stock: number;
        is_low_stock: boolean;
    };
}>();

const page = usePage();

const inCart = computed(() =>
    Number(
        (page.props.cartQuantities as Record<string, number> | undefined)?.[
            props.product.id
        ] ?? 0,
    ),
);
const unavailable = computed(
    () => props.product.stock === 0 || inCart.value >= props.product.stock,
);

const cartTitle = computed(() => {
    if (props.product.stock === 0) return 'Sold out';
    if (inCart.value >= props.product.stock)
        return 'All available units are in your cart';

    return 'Add to cart';
});

const addToCart = () => {
    if (unavailable.value) return;

    router.post(
        `/cart/${props.product.id}`,
        {},
        {
            preserveScroll: true,
            only: ['cartCount', 'cartQuantities', 'shopFlash'],
        },
    );
};
</script>

<template>
    <article
        class="group flex flex-col overflow-hidden rounded-xl border border-sage-200 bg-white transition hover:shadow-md"
    >
        <Link
            :href="`/shop/${product.slug}`"
            class="relative block aspect-[4/3] overflow-hidden bg-sage-50"
        >
            <img
                v-if="product.image"
                :src="product.image"
                :alt="product.name"
                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            />
            <div
                v-else
                class="flex h-full items-center justify-center text-sm text-sage-500"
            >
                No image
            </div>

            <span
                v-if="product.stock === 0"
                class="absolute top-2 left-2 rounded-full bg-red-600 px-2.5 py-0.5 text-xs font-medium text-white"
            >
                Sold out
            </span>
            <span
                v-else-if="product.is_low_stock"
                class="absolute top-2 left-2 rounded-full bg-brass px-2.5 py-0.5 text-xs font-medium text-white"
            >
                Only {{ product.stock }} left
            </span>
            <span
                v-else
                class="absolute top-2 left-2 rounded-full bg-sage-100 px-2.5 py-0.5 text-xs font-medium text-sage-800"
            >
                In stock
            </span>
        </Link>

        <div class="flex flex-1 flex-col p-3">
            <Link
                :href="`/shop/${product.slug}`"
                class="line-clamp-2 min-h-10 text-sm leading-snug font-medium text-sage-900 hover:text-sage-600"
            >
                {{ product.name }}
            </Link>

            <div class="mt-2 flex items-center justify-between gap-2">
                <span
                    class="font-display text-base font-semibold text-sage-800"
                    >{{ formatPrice(product.price) }}</span
                >

                <div class="flex items-center gap-1.5">
                    <WishlistButton :product-id="product.id" />

                    <button
                        type="button"
                        class="relative inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-full bg-sage-600 px-3 text-white transition hover:bg-sage-700 disabled:cursor-not-allowed disabled:bg-sage-200 disabled:text-sage-500"
                        :disabled="unavailable"
                        :aria-label="cartTitle"
                        :title="cartTitle"
                        @click="addToCart"
                    >
                        <ShoppingCart class="h-4 w-4" />
                        <span class="hidden text-xs font-medium sm:inline">
                            Quick add
                        </span>
                        <span
                            v-if="inCart > 0"
                            class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-brass px-1 text-[10px] font-semibold text-white"
                        >
                            {{ inCart }}
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </article>
</template>
