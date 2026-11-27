<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    items: { id: number; name: string; price: number; quantity: number; subtotal: number }[];
    total: number;
    prefill: { name: string; email: string; phone: string; address: string };
}>();

const form = useForm({
    name: props.prefill.name,
    email: props.prefill.email,
    phone: props.prefill.phone,
    address: props.prefill.address,
});

const submit = () => {
    form.post('/checkout');
};

const input =
    'w-full rounded-lg border border-sage-300 bg-white px-3 py-2.5 outline-none transition focus:border-sage-600 focus:ring-2 focus:ring-sage-200';
const label = 'mb-1 block text-sm font-medium text-sage-900';
</script>

<template>

    <Head title="Checkout" />

    <div class="mx-auto max-w-5xl px-4 py-8">
        <h1 class="mb-6 font-display text-3xl font-semibold text-sage-900">Checkout</h1>

        <div class="grid gap-8 lg:grid-cols-5">
            <div class="lg:col-span-3">
                <div class="rounded-xl border border-sage-200 bg-white p-5 sm:p-6">
                    <h2 class="font-display text-xl font-semibold text-sage-900">Delivery details</h2>

                    <p v-if="!prefill.email" class="mt-1 text-sm text-sage-700">
                        Have an account? <Link href="/login" class="font-medium underline">Log in</Link> to fill this in
                        automatically.
                    </p>

                    <p v-if="(form.errors as any).cart"
                        class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">
                        {{ (form.errors as any).cart }}
                    </p>

                    <div class="mt-5 space-y-4">
                        <div>
                            <label :class="label">Full name</label>
                            <input v-model="form.name" :class="input" autocomplete="name" />
                            <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label :class="label">Email</label>
                            <input v-model="form.email" type="email" :class="input" autocomplete="email" />
                            <p class="mt-1 text-xs text-sage-700">We email your tracking code here.</p>
                            <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                        </div>

                        <div>
                            <label :class="label">Phone</label>
                            <input v-model="form.phone" type="tel" :class="input" autocomplete="tel" />
                            <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">{{ form.errors.phone }}</p>
                        </div>

                        <div>
                            <label :class="label">Delivery address</label>
                            <textarea v-model="form.address" rows="3" :class="input" autocomplete="street-address" />
                            <p v-if="form.errors.address" class="mt-1 text-sm text-red-600">{{ form.errors.address }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-sage-200 bg-white p-5 sm:p-6">
                    <h2 class="font-display text-xl font-semibold text-sage-900">Payment</h2>
                    <div class="mt-3 flex items-center gap-3 rounded-lg border border-sage-600 bg-sage-50 px-4 py-3">
                        <span class="flex h-4 w-4 items-center justify-center rounded-full border-2 border-sage-600">
                            <span class="h-2 w-2 rounded-full bg-sage-600" />
                        </span>
                        <span class="text-sm font-medium text-sage-900">Cash on delivery</span>
                    </div>
                    <p class="mt-2 text-xs text-sage-700">Pay in cash when your order arrives.</p>
                </div>
            </div>

            <aside class="h-fit rounded-xl border border-sage-200 bg-white p-5 lg:sticky lg:top-24 lg:col-span-2">
                <h2 class="font-display text-xl font-semibold text-sage-900">Order summary</h2>

                <div class="mt-4 space-y-2">
                    <div v-for="item in items" :key="item.id" class="flex justify-between gap-3 text-sm text-sage-800">
                        <span>{{ item.name }} × {{ item.quantity }}</span>
                        <span class="shrink-0">{{ formatPrice(item.subtotal) }}</span>
                    </div>
                </div>

                <div
                    class="mt-4 flex justify-between border-t border-sage-200 pt-4 font-display text-xl font-semibold text-sage-900">
                    <span>Total</span>
                    <span>{{ formatPrice(total) }}</span>
                </div>

                <button
                    class="mt-5 w-full rounded-full bg-sage-600 px-6 py-3 font-medium text-white transition hover:bg-sage-700 disabled:opacity-60"
                    :disabled="form.processing" @click="submit">
                    {{ form.processing ? 'Placing order…' : 'Place order' }}
                </button>
                <Link href="/cart" class="mt-3 block text-center text-sm text-sage-700 underline">Back to cart</Link>
            </aside>
        </div>
    </div>
</template>