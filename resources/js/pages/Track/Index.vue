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
</script>

<template>

    <Head title="Track your order" />

    <div class="mx-auto max-w-md p-6">
        <h1 class="mb-2 text-3xl font-bold">Track your order</h1>
        <p class="mb-6 text-gray-600">Enter the tracking code from your confirmation email.</p>

        <input v-model="form.tracking_code" placeholder="e.g. AB12CD34"
            class="w-full rounded border p-2 font-mono uppercase" @keyup.enter="submit" />
        <p v-if="form.errors.tracking_code" class="mt-1 text-sm text-red-600">{{ form.errors.tracking_code }}</p>

        <button class="mt-4 rounded bg-black px-5 py-2 text-white disabled:opacity-50" :disabled="form.processing"
            @click="submit">
            Track order
        </button>

        <hr class="my-8" />

        <h2 class="mb-2 text-xl font-semibold">Lost your code?</h2>
        <p class="mb-4 text-sm text-gray-600">Enter the email and phone you used at checkout and we'll email your codes
            again.</p>

        <div class="space-y-3">
            <div>
                <input v-model="lostForm.email" type="email" placeholder="Email" class="w-full rounded border p-2" />
                <p v-if="lostForm.errors.email" class="text-sm text-red-600">{{ lostForm.errors.email }}</p>
            </div>
            <div>
                <input v-model="lostForm.phone" placeholder="Phone" class="w-full rounded border p-2" />
                <p v-if="lostForm.errors.phone" class="text-sm text-red-600">{{ lostForm.errors.phone }}</p>
            </div>
            <button class="rounded border px-5 py-2 disabled:opacity-50" :disabled="lostForm.processing"
                @click="resend">
                Email me my codes
            </button>
            <p v-if="sent" class="text-sm text-green-700">
                If an order matches those details, we've emailed the tracking codes. Check your spam folder too.
            </p>
        </div>
    </div>
</template>