<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice } from '@/lib/format';
import { toast } from '@/lib/alerts';
import {
    destroy as removeDiscountRoute,
    store as applyDiscountRoute,
} from '@/routes/cart/discount';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

type Offer = {
    id: number;
    code: string;
    campaign_name: string;
    description: string | null;
    type: 'percentage' | 'fixed';
    value: number;
    minimum_subtotal: number;
    expires_at: string | null;
    locked: boolean;
    remaining: number;
};

type CartSummary = {
    itemCount: number;
    subtotal: number;
    discountAmount: number;
    total: number;
    discount: {
        code: string;
        type: 'percentage' | 'fixed';
        value: number;
    } | null;
    discountCode: string | null;
    discountError: string | null;
};

const props = defineProps<{
    offers: Offer[];
    bestOfferId: number | null;
    cart: CartSummary;
}>();

const discountForm = useForm({ code: props.cart.discountCode ?? '' });

const offerValue = (offer: Offer) =>
    offer.type === 'percentage'
        ? `${Number(offer.value)}% off`
        : `${formatPrice(offer.value)} off`;

const expiry = (value: string | null) =>
    value
        ? new Date(value).toLocaleDateString(undefined, {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
          })
        : 'While active';

const copyCode = async (code: string) => {
    if (!navigator.clipboard) {
        toast.fire({
            icon: 'error',
            title: 'Your browser could not copy the code.',
        });

        return;
    }

    try {
        await navigator.clipboard.writeText(code);
        toast.fire({ icon: 'success', title: 'Offer code copied.' });
    } catch {
        toast.fire({ icon: 'error', title: 'Could not copy the offer code.' });
    }
};

const applyDiscount = () => {
    discountForm.post(applyDiscountRoute.url(), { preserveScroll: true });
};

const useOffer = (offer: Offer) => {
    discountForm.code = offer.code;
    applyDiscount();
};

const removeDiscount = () => {
    router.delete(removeDiscountRoute.url(), {
        preserveScroll: true,
        onSuccess: () => discountForm.reset(),
    });
};
</script>

<template>
    <div>
        <Head title="Current offers" />

        <main class="mx-auto max-w-6xl px-4 py-8 sm:py-10">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-medium text-sage-600">
                        Shop and save
                    </p>
                    <h1
                        class="mt-1 font-display text-3xl font-semibold text-sage-900"
                    >
                        Current offers
                    </h1>
                </div>
                <p class="shrink-0 text-sm text-sage-600">
                    {{ offers.length }} active
                </p>
            </div>

            <section
                v-if="offers.length"
                class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                aria-label="Available offers"
            >
                <article
                    v-for="offer in offers"
                    :key="offer.id"
                    class="relative flex min-h-64 flex-col overflow-hidden rounded-2xl border border-sage-300 bg-white p-5"
                >
                    <span
                        class="absolute top-0 right-0 rounded-bl-xl px-3 py-1.5 text-xs font-medium"
                        :class="
                            offer.locked
                                ? 'bg-sage-100 text-sage-700'
                                : 'bg-sage-100 text-sage-800'
                        "
                    >
                        {{ offer.locked ? 'Locked' : 'Available' }}
                    </span>
                    <span
                        v-if="bestOfferId === offer.id"
                        class="absolute top-3 right-24 rounded-full bg-brass px-3 py-1 text-xs font-medium text-white"
                    >
                        Best offer
                    </span>

                    <p class="text-sm text-sage-600">
                        {{ offer.campaign_name }}
                    </p>
                    <h2
                        class="mt-1 font-display text-3xl font-semibold text-sage-900"
                    >
                        {{ offerValue(offer) }}
                    </h2>
                    <p class="mt-2 text-sm text-sage-700">
                        Orders over {{ formatPrice(offer.minimum_subtotal) }}
                    </p>
                    <p
                        v-if="offer.description"
                        class="mt-1 text-sm text-sage-700"
                    >
                        {{ offer.description }}
                    </p>
                    <p class="mt-1 text-xs text-sage-600">
                        Ends {{ expiry(offer.expires_at) }}
                    </p>

                    <div
                        class="mt-auto border-t border-dashed border-sage-300 pt-4"
                    >
                        <div
                            class="mb-3 rounded-lg border border-dashed border-brass px-3 py-2 text-center font-medium text-brass"
                        >
                            {{ offer.code }}
                        </div>
                        <p
                            v-if="offer.locked"
                            class="mb-3 text-center text-sm text-sage-600"
                        >
                            Add {{ formatPrice(offer.remaining) }} more to
                            unlock
                        </p>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                class="flex-1 rounded-lg bg-sage-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-sage-800"
                                @click="copyCode(offer.code)"
                            >
                                Copy code
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-sage-300 px-4 py-2.5 text-sm font-medium text-sage-800 transition hover:bg-sage-50 disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="offer.locked || cart.itemCount === 0"
                                @click="useOffer(offer)"
                            >
                                Apply
                            </button>
                        </div>
                    </div>
                </article>
            </section>

            <section
                v-else
                class="rounded-2xl border border-dashed border-sage-300 bg-white p-10 text-center"
            >
                <h2 class="font-display text-xl font-semibold text-sage-900">
                    No current offers
                </h2>
                <p class="mt-2 text-sm text-sage-700">
                    Check back soon for new ways to save.
                </p>
                <Link
                    href="/shop"
                    class="mt-5 inline-flex rounded-full bg-sage-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-sage-800"
                >
                    Browse products
                </Link>
            </section>

            <section
                class="mt-8 rounded-2xl border border-sage-200 bg-white p-5 sm:p-6"
                aria-labelledby="cart-summary-heading"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2
                        id="cart-summary-heading"
                        class="font-display text-2xl font-semibold text-sage-900"
                    >
                        Your cart
                    </h2>
                    <span class="text-sm text-sage-600">
                        {{ cart.itemCount }}
                        {{ cart.itemCount === 1 ? 'item' : 'items' }}
                    </span>
                </div>

                <form
                    class="mt-4 flex gap-2 border-t border-sage-200 pt-4"
                    @submit.prevent="applyDiscount"
                >
                    <input
                        v-model="discountForm.code"
                        type="text"
                        autocomplete="off"
                        aria-label="Promo code"
                        placeholder="Promo code"
                        class="min-w-0 flex-1 rounded-lg border border-sage-300 px-4 py-2.5 text-sm outline-none focus:border-sage-600"
                    />
                    <button
                        type="submit"
                        class="rounded-lg bg-sage-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-sage-800 disabled:opacity-60"
                        :disabled="
                            discountForm.processing || !discountForm.code.trim()
                        "
                    >
                        Apply
                    </button>
                </form>

                <p
                    v-if="discountForm.errors.code"
                    class="mt-2 text-sm text-red-600"
                >
                    {{ discountForm.errors.code }}
                </p>
                <p v-if="cart.discountError" class="mt-2 text-sm text-red-600">
                    {{ cart.discountError }}
                </p>

                <div
                    v-if="cart.discount"
                    class="mt-4 flex items-center justify-between gap-3 rounded-lg bg-sage-100 px-4 py-3 text-sm text-sage-800"
                >
                    <span>{{ cart.discount.code }} applied</span>
                    <button
                        type="button"
                        class="underline underline-offset-2"
                        @click="removeDiscount"
                    >
                        Remove
                    </button>
                </div>

                <div class="mt-4 space-y-2 text-sm text-sage-700">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span>{{ formatPrice(cart.subtotal) }}</span>
                    </div>
                    <div v-if="cart.discount" class="flex justify-between">
                        <span>Discount</span>
                        <span>−{{ formatPrice(cart.discountAmount) }}</span>
                    </div>
                    <div
                        class="flex justify-between border-t border-sage-200 pt-3 font-medium text-sage-900"
                    >
                        <span>Total</span>
                        <span>{{ formatPrice(cart.total) }}</span>
                    </div>
                </div>

                <div
                    class="mt-5 flex flex-wrap items-center justify-between gap-3"
                >
                    <p
                        v-if="cart.itemCount === 0"
                        class="text-sm text-sage-600"
                    >
                        Your cart is empty. Add products to use an offer.
                    </p>
                    <Link
                        href="/cart"
                        class="rounded-full border border-sage-300 px-5 py-2.5 text-sm font-medium text-sage-800 transition hover:bg-sage-50"
                    >
                        View cart
                    </Link>
                </div>
            </section>
        </main>
    </div>
</template>
