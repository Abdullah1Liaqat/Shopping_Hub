<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({ layout: ShopLayout });

const form = useForm({ tracking_code: '' });
const lostForm = useForm({ email: '', phone: '' });
const sent = ref(false);

const submit = () => {
    form.post('/track');
};

const resend = () => {
    sent.value = false;
    lostForm.post('/track/resend', {
        preserveScroll: true,
        onSuccess: () => {
            sent.value = true;
        },
    });
};

const input =
    'w-full rounded-lg border border-sage-300 bg-white px-3 py-2.5 outline-none transition focus:border-sage-600 focus:ring-2 focus:ring-sage-200';
</script>

<template>

    <Head title="Track your order" />

    <div class="mx-auto max-w-md px-4 py-10">
        <h1 class="font-display text-3xl font-semibold text-sage-900">Track your order</h1>
        <p class="mt-2 text-sage-800">Enter the tracking code from your confirmation email.</p>

        <div class="mt-6 rounded-xl border border-sage-200 bg-white p-5">
            <input v-model="form.tracking_code" placeholder="e.g. AB12CD34"
                :class="[input, 'font-mono uppercase tracking-widest']" @keyup.enter="submit" />
            <p v-if="form.errors.tracking_code" class="mt-1 text-sm text-red-600">{{ form.errors.tracking_code }}</p>

            <button
                class="mt-4 w-full rounded-full bg-sage-600 px-6 py-2.5 font-medium text-white transition hover:bg-sage-700 disabled:opacity-60"
                :disabled="form.processing" @click="submit">
                Track order
            </button>
        </div>

        <div class="mt-6 rounded-xl border border-sage-200 bg-sage-50 p-5">
            <h2 class="font-display text-xl font-semibold text-sage-900">Lost your code?</h2>
            <p class="mt-1 text-sm text-sage-800">
                Enter the email and phone you used at checkout and we'll email your codes again.
            </p>

            <div class="mt-4 space-y-3">
                <div>
                    <input v-model="lostForm.email" type="email" placeholder="Email" :class="input" />
                    <p v-if="lostForm.errors.email" class="mt-1 text-sm text-red-600">{{ lostForm.errors.email }}</p>
                </div>
                <div>
                    <input v-model="lostForm.phone" type="tel" placeholder="Phone" :class="input" />
                    <p v-if="lostForm.errors.phone" class="mt-1 text-sm text-red-600">{{ lostForm.errors.phone }}</p>
                </div>
                <button
                    class="rounded-full border border-sage-600 px-6 py-2 text-sm font-medium text-sage-800 transition hover:bg-sage-100 disabled:opacity-60"
                    :disabled="lostForm.processing" @click="resend">
                    Email me my codes
                </button>
                <p v-if="sent" class="rounded-lg bg-sage-100 px-3 py-2 text-sm text-sage-800">
                    If an order matches those details, we've emailed the tracking codes. Check your spam folder too.
                </p>
            </div>
        </div>
    </div>
</template>