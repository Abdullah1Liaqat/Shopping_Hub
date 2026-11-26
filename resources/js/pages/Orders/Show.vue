<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    order: {
        id: number;
        name: string;
        phone: string;
        address: string;
        total: string;
        status: string;
        tracking_code: string;
        email: string;
        items: { id: number; name: string; price: string; quantity: number }[];
    };
}>();

const steps = ['pending', 'dispatched', 'delivered'];
const currentStep = computed(() => Math.max(0, steps.indexOf(props.order.status)));
</script>

<template>

    <Head :title="`Order #${order.id}`" />

    <div class="mx-auto max-w-3xl p-6">
        <h1 class="text-3xl font-bold">Thank you! Your order is placed</h1>
        <p class="mt-2 text-lg">Tracking code: <span class="font-mono font-bold">{{ order.tracking_code }}</span></p>
        <p class="text-sm text-gray-600">
            Save this code. We've also emailed it to {{ order.email }}. If you don't see it, check your spam folder.
            Status: {{ order.status }}
        </p>

        <div class="mt-6 flex items-center gap-2 text-sm">
            <template v-for="(step, i) in steps" :key="step">
                <span class="capitalize" :class="i <= currentStep ? 'font-bold text-black' : 'text-gray-400'">
                    {{ step === 'pending' ? 'Order placed' : step }}
                </span>
                <span v-if="i < steps.length - 1" class="text-gray-300">→</span>
            </template>
        </div>
        <div class="mt-6 rounded border p-4 text-sm">
            <p>{{ order.name }} · {{ order.phone }}</p>
            <p>{{ order.address }}</p>
        </div>

        <div v-for="item in order.items" :key="item.id" class="flex justify-between border-b py-2">
            <span>{{ item.name }} × {{ item.quantity }}</span>
            <span>${{ (Number(item.price) * item.quantity).toFixed(2) }}</span>
        </div>

        <p class="mt-4 text-xl font-bold">Total: ${{ Number(order.total).toFixed(2) }}</p>
        <Link href="/shop" class="mt-6 inline-block underline">Continue shopping</Link>
    </div>
</template>