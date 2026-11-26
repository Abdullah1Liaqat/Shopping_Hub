<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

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
</script>

<template>

    <Head title="Checkout" />

    <div class="mx-auto grid max-w-4xl gap-8 p-6 md:grid-cols-2">
        <div>
            <h1 class="mb-4 text-3xl font-bold">Checkout</h1>
            <p v-if="!prefill.email" class="mb-4 text-sm text-gray-600">
                Have an account? <a href="/login" class="underline">Log in</a> to fill this in automatically.
            </p>

            <p v-if="(form.errors as any).cart" class="mb-4 text-red-600">{{ (form.errors as any).cart }}</p>

            <div class="space-y-4">
                <div>
                    <input v-model="form.name" placeholder="Full name" class="w-full rounded border p-2" />
                    <p v-if="form.errors.name" class="text-sm text-red-600">{{ form.errors.name }}</p>
                </div>
                <div>
                    <input v-model="form.email" type="email" placeholder="Email (for order updates)"
                        class="w-full rounded border p-2" />
                    <p v-if="form.errors.email" class="text-sm text-red-600">{{ form.errors.email }}</p>
                </div>
                <div>
                    <input v-model="form.phone" placeholder="Phone" class="w-full rounded border p-2" />
                    <p v-if="form.errors.phone" class="text-sm text-red-600">{{ form.errors.phone }}</p>
                </div>
                <div>
                    <textarea v-model="form.address" placeholder="Delivery address" rows="3"
                        class="w-full rounded border p-2" />
                    <p v-if="form.errors.address" class="text-sm text-red-600">{{ form.errors.address }}</p>
                </div>
                <button class="rounded bg-black px-5 py-2 text-white disabled:opacity-50" :disabled="form.processing"
                    @click="submit">
                    Place order
                </button>
            </div>
        </div>

        <div>
            <h2 class="mb-4 text-xl font-semibold">Order summary</h2>
            <div v-for="item in items" :key="item.id" class="flex justify-between border-b py-2 text-sm">
                <span>{{ item.name }} × {{ item.quantity }}</span>
                <span>${{ item.subtotal.toFixed(2) }}</span>
            </div>
            <p class="mt-4 text-lg font-bold">Total: ${{ total.toFixed(2) }}</p>
        </div>
    </div>
</template>