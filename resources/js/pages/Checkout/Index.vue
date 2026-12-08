<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice } from '@/lib/format';
import {
    destroy as removeDiscountRoute,
    store as applyDiscountRoute,
} from '@/routes/cart/discount';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    items: {
        id: number;
        name: string;
        price: number;
        quantity: number;
        subtotal: number;
    }[];
    subtotal: number;
    discountAmount: number;
    discount: { code: string; amount: number } | null;
    discountCode: string | null;
    discountError: string | null;
    total: number;
    prefill: { name: string; email: string; phone: string; city: string; address: string };
    signupOffer: { code: string; minimumSubtotal: number; expiresAt: string | null } | null;
    cities: string[];
    quote: { fee: number } | null;
}>();

const form = useForm({
    name: props.prefill.name,
    email: props.prefill.email,
    phone: props.prefill.phone,
    city: props.prefill.city,
    address: props.prefill.address,
});
const discountForm = useForm({ code: props.discount?.code ?? props.signupOffer?.code ?? '' });

// Ask the server for the delivery charge whenever the city changes.
// Only the 'quote' prop is reloaded, and what you typed in the form is kept.
let timer: ReturnType<typeof setTimeout> | undefined;

const askQuote = () => {
    clearTimeout(timer);

    timer = setTimeout(() => {
        router.get(
            '/checkout',
            { city: form.city.trim() || undefined },
            {
                only: ['quote'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }, 400);
};

const fee = computed(() => props.quote?.fee ?? null);
const grandTotal = computed(() => props.total + (fee.value ?? 0));
const discountCodeError = computed(
    () =>
        Object.entries(form.errors).find(
            ([field]) => field === 'discount_code',
        )?.[1],
);

const submit = () => {
    form.post('/checkout');
};

const applyDiscount = () => {
    discountForm.post(applyDiscountRoute.url(), { preserveScroll: true });
};

const removeDiscount = () => {
    router.delete(removeDiscountRoute.url(), { preserveScroll: true });
};

const applySignupOffer = () => {
    if (props.signupOffer) {
        discountForm.code = props.signupOffer.code;
        applyDiscount();
    }
};

const input =
    'w-full rounded-lg border border-sage-300 bg-white px-3 py-2.5 outline-none transition focus:border-sage-600 focus:ring-2 focus:ring-sage-200';
const label = 'mb-1 block text-sm font-medium text-sage-900';
</script>

<template>
    <Head title="Checkout" />

    <div class="mx-auto max-w-5xl px-4 py-8">
        <h1 class="mb-6 font-display text-3xl font-semibold text-sage-900">
            Checkout
        </h1>

        <div class="grid gap-8 lg:grid-cols-5">
            <div class="lg:col-span-3">
                <div
                    class="rounded-xl border border-sage-200 bg-white p-5 sm:p-6"
                >
                    <h2
                        class="font-display text-xl font-semibold text-sage-900"
                    >
                        Delivery details
                    </h2>

                    <p v-if="!prefill.email" class="mt-1 text-sm text-sage-700">
                        Have an account?
                        <Link href="/login" class="font-medium underline"
                            >Log in</Link
                        >
                        to fill this in automatically.
                    </p>

                    <p
                        v-if="(form.errors as any).cart"
                        class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"
                    >
                        {{ (form.errors as any).cart }}
                    </p>
                    <p
                        v-if="discountError"
                        class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700"
                    >
                        {{ discountError }}
                    </p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label :class="label">Full name</label>
                            <input
                                v-model="form.name"
                                :class="input"
                                autocomplete="name"
                            />
                            <p
                                v-if="form.errors.name"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div>
                            <label :class="label">Email</label>
                            <input
                                v-model="form.email"
                                type="email"
                                :class="input"
                                autocomplete="email"
                            />
                            <p class="mt-1 text-xs text-sage-700">
                                We email your tracking code here.
                            </p>
                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label :class="label">Phone</label>
                            <input
                                v-model="form.phone"
                                type="tel"
                                :class="input"
                                autocomplete="tel"
                            />
                            <p
                                v-if="form.errors.phone"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.phone }}
                            </p>
                        </div>

                        <div>
                            <label :class="label">City</label>
                            <input
                                v-model="form.city"
                                list="delivery-cities"
                                :class="input"
                                autocomplete="address-level2"
                                placeholder="Start typing your city"
                                @input="askQuote"
                            />
                            <datalist id="delivery-cities">
                                <option
                                    v-for="c in cities"
                                    :key="c"
                                    :value="c"
                                />
                            </datalist>
                            <p
                                v-if="form.errors.city"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.city }}
                            </p>
                        </div>

                        <div>
                            <label :class="label">Delivery address</label>
                            <textarea
                                v-model="form.address"
                                rows="3"
                                :class="input"
                                autocomplete="street-address"
                            />
                            <p
                                v-if="form.errors.address"
                                class="mt-1 text-sm text-red-600"
                            >
                                {{ form.errors.address }}
                            </p>
                        </div>
                    </div>
                </div>

                <div
                    class="mt-4 rounded-xl border border-sage-200 bg-white p-5 sm:p-6"
                >
                    <h2
                        class="font-display text-xl font-semibold text-sage-900"
                    >
                        Payment
                    </h2>
                    <div
                        class="mt-3 flex items-center gap-3 rounded-lg border border-sage-600 bg-sage-50 px-4 py-3"
                    >
                        <span
                            class="flex h-4 w-4 items-center justify-center rounded-full border-2 border-sage-600"
                        >
                            <span class="h-2 w-2 rounded-full bg-sage-600" />
                        </span>
                        <span class="text-sm font-medium text-sage-900"
                            >Cash on delivery</span
                        >
                    </div>
                    <p class="mt-2 text-xs text-sage-700">
                        Pay in cash when your order arrives.
                    </p>
                </div>
            </div>

            <aside
                class="h-fit rounded-xl border border-sage-200 bg-white p-5 lg:sticky lg:top-24 lg:col-span-2"
            >
                <h2 class="font-display text-xl font-semibold text-sage-900">
                    Order summary
                </h2>

                <div class="mt-4 space-y-2">
                    <div
                        v-for="item in items"
                        :key="item.id"
                        class="flex justify-between gap-3 text-sm text-sage-800"
                    >
                        <span>{{ item.name }} × {{ item.quantity }}</span>
                        <span class="shrink-0">{{
                            formatPrice(item.subtotal)
                        }}</span>
                    </div>
                </div>

                <div
                    class="mt-4 space-y-1 border-t border-sage-200 pt-4 text-sm text-sage-800"
                >
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span>{{ formatPrice(subtotal) }}</span>
                    </div>
                    <div
                        v-if="discount"
                        class="flex justify-between text-green-700"
                    >
                        <span>Discount ({{ discount.code }})</span>
                        <span>−{{ formatPrice(discountAmount) }}</span>
                    </div>
                    <div class="flex justify-between gap-3">
                        <span>Delivery</span>
                        <span
                            v-if="fee === null"
                            class="text-right text-sage-700"
                            >Enter your city</span
                        >
                        <span v-else>{{
                            fee > 0 ? formatPrice(fee) : 'Free'
                        }}</span>
                    </div>
                </div>

                <div class="mt-4 border-t border-sage-200 pt-4">
                    <h3 class="text-sm font-semibold text-sage-900">Discount code</h3>
                    <p v-if="signupOffer" class="mt-1 text-xs text-sage-700">
                        Your personal welcome code {{ signupOffer.code }} can be used once on an order of at least {{ formatPrice(signupOffer.minimumSubtotal) }}.
                        <button type="button" class="ml-1 font-medium underline" @click="applySignupOffer">Apply welcome code</button>
                    </p>
                    <form class="mt-2 flex gap-2" @submit.prevent="applyDiscount">
                        <input
                            v-model="discountForm.code"
                            type="text"
                            autocomplete="off"
                            aria-label="Discount code"
                            placeholder="Enter code"
                            class="min-w-0 flex-1 rounded-lg border border-sage-300 bg-white px-3 py-2 text-sm outline-none focus:border-sage-600 focus:ring-2 focus:ring-sage-200"
                        />
                        <button
                            type="submit"
                            class="rounded-lg bg-sage-100 px-3 py-2 text-sm font-medium text-sage-900 hover:bg-sage-200 disabled:opacity-60"
                            :disabled="discountForm.processing || !discountForm.code.trim()"
                        >
                            {{ discountForm.processing ? 'Applying…' : 'Apply' }}
                        </button>
                    </form>
                    <p v-if="discountForm.errors.code" class="mt-1 text-sm text-red-600">{{ discountForm.errors.code }}</p>
                    <div v-if="discount" class="mt-2 flex items-center justify-between gap-2 text-sm text-green-700">
                        <span>Code {{ discount.code }} applied</span>
                        <button type="button" class="underline" @click="removeDiscount">Remove</button>
                    </div>
                    <button v-else-if="discountCode" type="button" class="mt-2 text-sm text-sage-700 underline" @click="removeDiscount">
                        Remove unavailable code
                    </button>
                </div>

                <div
                    class="mt-3 flex justify-between border-t border-sage-200 pt-3 font-display text-xl font-semibold text-sage-900"
                >
                    <span>Items total</span>
                    <span>{{ formatPrice(grandTotal) }}</span>
                </div>
                <p v-if="discountCodeError" class="mt-2 text-sm text-red-600">
                    {{ discountCodeError }}
                </p>

                <button
                    class="mt-5 w-full rounded-full bg-sage-600 px-6 py-3 font-medium text-white transition hover:bg-sage-700 disabled:opacity-60"
                    :disabled="form.processing"
                    @click="submit"
                >
                    {{ form.processing ? 'Placing order…' : 'Place order' }}
                </button>
                <Link
                    href="/cart"
                    class="mt-3 block text-center text-sm text-sage-700 underline"
                    >Back to cart</Link
                >
            </aside>
        </div>
    </div>
</template>
