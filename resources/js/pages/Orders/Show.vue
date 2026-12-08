<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { confirmDialog, toast } from '@/lib/alerts';
import { formatPrice, statusClass, statusLabel } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    order: {
        id: number;
        tracking_code: string;
        name: string;
        email: string;
        phone: string;
        address: string;
        total: string;
        delivery_fee: string;
        discount_code: string | null;
        discount_amount: string;
        status: string;
        courier_name: string | null;
        courier_tracking: string | null;
        items: { id: number; name: string; price: string; quantity: number }[];
    };
}>();

const steps = ['pending', 'confirmed', 'dispatched', 'delivered'];
const currentStep = computed(() => Math.max(0, steps.indexOf(props.order.status)));
const closed = computed(() => ['cancelled', 'returned'].includes(props.order.status));

const copyCode = async () => {
    try {
        await navigator.clipboard.writeText(props.order.tracking_code);
        toast.fire({ icon: 'success', title: 'Tracking code copied' });
    } catch {
        toast.fire({ icon: 'error', title: 'Could not copy. Please select it manually.' });
    }
};

const cancelOrder = async () => {
    const ok = await confirmDialog({
        title: 'Cancel this order?',
        text: 'This cannot be undone.',
        confirmText: 'Yes, cancel order',
        danger: true,
    });

    if (ok) {
        router.post(`/orders/${props.order.tracking_code}/cancel`, {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`Order ${order.tracking_code}`" />

    <div class="mx-auto max-w-2xl px-4 py-8">
        <h1 class="font-display text-3xl font-semibold text-sage-900">
            {{ closed ? `Order ${statusLabel(order.status).toLowerCase()}` : 'Thank you! Your order is placed' }}
        </h1>

        <div class="mt-5 rounded-xl border border-sage-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wider text-sage-600">Tracking code</p>
            <div class="mt-1 flex flex-wrap items-center gap-3">
                <span class="font-mono text-2xl font-bold tracking-widest text-sage-900">{{ order.tracking_code }}</span>
                <button class="rounded-full border border-sage-300 px-3 py-1 text-xs text-sage-800 hover:bg-sage-100" @click="copyCode">
                    Copy
                </button>
                <span class="rounded-full px-3 py-1 text-xs font-medium" :class="statusClass(order.status)">
                    {{ statusLabel(order.status) }}
                </span>
            </div>
            <p class="mt-3 text-sm text-sage-700">
                We've emailed this code to {{ order.email }}. If you don't see it, check your spam folder.
            </p>
        </div>

        <p v-if="order.status === 'pending'" class="mt-3 rounded-lg bg-sage-100 px-4 py-3 text-sm text-sage-900">
            We'll contact you on {{ order.phone }} to confirm your order before dispatch. Please keep your phone reachable.
        </p>

        <div v-if="!closed" class="mt-8 flex items-start">
            <template v-for="(step, i) in steps" :key="step">
                <div class="flex w-20 flex-col items-center text-center">
                    <span
                        class="flex h-8 w-8 items-center justify-center rounded-full text-sm font-semibold"
                        :class="i <= currentStep ? 'bg-sage-600 text-white' : 'bg-sage-100 text-sage-400'"
                    >
                        {{ i <= currentStep ? '✓' : i + 1 }}
                    </span>
                    <span class="mt-1 text-xs" :class="i <= currentStep ? 'font-medium text-sage-900' : 'text-sage-500'">
                        {{ statusLabel(step) }}
                    </span>
                </div>
                <div v-if="i < steps.length - 1" class="mt-4 h-0.5 flex-1" :class="i < currentStep ? 'bg-sage-600' : 'bg-sage-200'" />
            </template>
        </div>

        <p v-if="order.courier_tracking" class="mt-4 rounded-lg bg-sage-100 px-4 py-3 text-sm text-sage-900">
            Courier: {{ order.courier_name || '—' }} · Tracking number:
            <span class="font-mono font-semibold">{{ order.courier_tracking }}</span>
        </p>

        <div class="mt-8 rounded-xl border border-sage-200 bg-white p-5 text-sm text-sage-900">
            <p class="font-semibold">Delivering to</p>
            <p class="mt-1">{{ order.name }} · {{ order.phone }}</p>
            <p class="text-sage-800">{{ order.address }}</p>
        </div>

        <div class="mt-4 rounded-xl border border-sage-200 bg-white p-5">
            <div v-for="item in order.items" :key="item.id" class="flex justify-between gap-3 border-b border-sage-100 py-2 text-sm">
                <span>{{ item.name }} × {{ item.quantity }}</span>
                <span class="shrink-0">{{ formatPrice(Number(item.price) * item.quantity) }}</span>
            </div>
            <div v-if="Number(order.discount_amount) > 0" class="flex justify-between gap-3 border-b border-sage-100 py-2 text-sm text-green-700">
                <span>Discount ({{ order.discount_code }})</span>
                <span class="shrink-0">−{{ formatPrice(order.discount_amount) }}</span>
            </div>
            <div class="flex justify-between gap-3 border-b border-sage-100 py-2 text-sm">
                <span>Delivery</span>
                <span class="shrink-0">{{ Number(order.delivery_fee) > 0 ? formatPrice(order.delivery_fee) : 'Free' }}</span>
            </div>
            <div class="mt-3 flex justify-between border-t border-sage-200 pt-3 font-display text-xl font-semibold text-sage-900">
                <span>Total</span>
                <span>{{ formatPrice(order.total) }}</span>
            </div>
            <p class="mt-1 text-xs text-sage-700">Payment: cash on delivery</p>
        </div>

        <div class="mt-6 flex flex-wrap items-center gap-4">
            <button
                v-if="['pending', 'confirmed'].includes(order.status)"
                class="rounded-full border border-red-300 px-5 py-2 text-sm text-red-700 hover:bg-red-50"
                @click="cancelOrder"
            >
                Cancel order
            </button>
            <Link href="/shop" class="text-sm text-sage-700 underline">Continue shopping</Link>
        </div>
    </div>
</template>
