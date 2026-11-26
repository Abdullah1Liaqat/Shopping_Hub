<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

const form = useForm({ tracking_code: '' });

const submit = () => {
    form.post('/track');
};
</script>

<template>

    <Head title="Track your order" />

    <div class="mx-auto max-w-md p-6">
        <h1 class="mb-2 text-3xl font-bold">Track your order</h1>
        <p class="mb-6 text-gray-600">Enter the tracking code you received after placing your order.</p>

        <input v-model="form.tracking_code" placeholder="e.g. AB12CD34"
            class="w-full rounded border p-2 font-mono uppercase" @keyup.enter="submit" />
        <p v-if="form.errors.tracking_code" class="mt-1 text-sm text-red-600">{{ form.errors.tracking_code }}</p>

        <button class="mt-4 rounded bg-black px-5 py-2 text-white disabled:opacity-50" :disabled="form.processing"
            @click="submit">
            Track order
        </button>
    </div>
</template>