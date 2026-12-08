<script setup lang="ts">
import OrderFulfilment from '@/components/admin/OrderFulfilment.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { confirmDialog, promptText, toast } from '@/lib/alerts';
import { cancelReasons, formatPrice, reasonLabel, returnReasons, statusClass, statusLabel, whatsappLink } from '@/lib/format';
import { inputClass, primaryButton } from '@/lib/ui';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    order: {
        id: number;
        tracking_code: string;
        name: string;
        email: string;
        phone: string;
        address: string;
        city: string | null;
        total: string;
        discount_code: string | null;
        discount_amount: string;
        delivery_zone: string | null;
        delivery_fee: string;
        delivery_estimate: string;
        weight_kg: string;
        status: string;
        closed_reason: string | null;
        closed_note: string | null;
        courier_id: number | null;
        courier_tracking: string | null;
        courier_sent_at: string | null;
        created_at: string;
        items: { id: number; name: string; price: string; quantity: number; cost_price: string | null }[];
    };
    couriers: { id: number; name: string; phone: string }[];
    history: { delivered: number; customer_returns: number; our_returns: number; no_response: number };
}>();

const form = useForm({ status: props.order.status, reason: '', note: '' });
const locked = computed(() => ['cancelled', 'returned'].includes(props.order.status));

const needsReason = computed(() => ['cancelled', 'returned'].includes(form.status) && form.status !== props.order.status);
const reasonOptions = computed(() => (form.status === 'cancelled' ? cancelReasons : returnReasons));
const noRestock = computed(() => form.status === 'returned' && ['faulty', 'damaged_transit'].includes(form.reason));

watch(
    () => form.status,
    () => {
        form.reason = '';
        form.note = '';
        form.clearErrors();
    },
);

const whatsappConfirmUrl = computed(() => {
    const origin = typeof window !== 'undefined' ? window.location.origin : '';
    const text =
        `Hello ${props.order.name}, this is My Shop. You placed order ${props.order.tracking_code} ` +
        `(${formatPrice(props.order.total)}, cash on delivery). Please reply YES to confirm your order ` +
        `and this delivery address:\n${props.order.address}\n\n` +
        `Track your order here: ${origin}/orders/${props.order.tracking_code}`;

    return whatsappLink(props.order.phone, text);
});

const copy = async (text: string, what: string) => {
    try {
        await navigator.clipboard.writeText(text);
        toast.fire({ icon: 'success', title: `${what} copied` });
    } catch {
        toast.fire({ icon: 'error', title: 'Could not copy' });
    }
};

const past = (key: keyof typeof props.history) => Number(props.history[key] ?? 0);

const changeDelivery = async () => {
    const value = await promptText('Delivery fee (Rs.)', String(Number(props.order.delivery_fee)));

    if (value === null) return;

    const fee = Number(value);

    if (!Number.isFinite(fee) || fee < 0) {
        toast.fire({ icon: 'error', title: 'Enter a valid amount' });

        return;
    }

    router.patch(`/admin/orders/${props.order.tracking_code}/delivery`, { delivery_fee: fee }, { preserveScroll: true });
};

const save = async () => {
    if (form.status === props.order.status) {
        toast.fire({ icon: 'info', title: 'Status is unchanged' });

        return;
    }

    if (needsReason.value) {
        if (!form.reason) {
            toast.fire({ icon: 'error', title: 'Please choose a reason' });

            return;
        }

        if (form.reason === 'other' && !form.note.trim()) {
            toast.fire({ icon: 'error', title: 'Please add a note for "Other"' });

            return;
        }
    }

    if (form.status === 'cancelled') {
        const ok = await confirmDialog({
            title: 'Cancel this order?',
            text: 'Items go back into stock and the customer is emailed. This cannot be undone.',
            confirmText: 'Yes, cancel order',
            danger: true,
        });

        if (!ok) return;
    } else if (form.status === 'returned') {
        const ok = await confirmDialog({
            title: 'Mark as returned?',
            text: noRestock.value
                ? 'This item will NOT go back into stock. This cannot be undone.'
                : 'Items go back into stock. This cannot be undone.',
            confirmText: 'Yes, mark returned',
            danger: true,
        });

        if (!ok) return;
    } else if (form.status !== 'pending') {
        const ok = await confirmDialog({
            title: `Mark as ${statusLabel(form.status).toLowerCase()}?`,
            text: 'The customer will be emailed.',
            confirmText: 'Yes, update',
        });

        if (!ok) return;
    }

    form.patch(`/admin/orders/${props.order.tracking_code}`, { preserveScroll: true });
};

const smallButton =
    'rounded-full border border-sage-300 px-3 py-1.5 text-xs font-medium text-sage-800 transition hover:bg-sage-100';
</script>

<template>
    <Head :title="`Order ${order.tracking_code}`" />

    <div class="mx-auto max-w-3xl p-4 sm:p-6">
        <Link href="/admin/orders" class="text-sm text-sage-700 hover:text-sage-900">← All orders</Link>

        <div class="mt-3 flex flex-wrap items-center gap-3">
            <h1 class="font-mono text-3xl font-bold tracking-wider text-sage-900">{{ order.tracking_code }}</h1>
            <span class="rounded-full px-3 py-1 text-xs font-medium" :class="statusClass(order.status)">
                {{ statusLabel(order.status) }}
            </span>
        </div>
        <p class="mt-1 text-sm text-sage-700">Placed {{ new Date(order.created_at).toLocaleString() }}</p>

        <div v-if="order.closed_reason" class="mt-4 rounded-xl border border-sage-200 bg-white p-4 text-sm text-sage-900">
            <span class="font-semibold">Reason:</span> {{ reasonLabel(order.closed_reason) }}
            <span v-if="order.closed_note" class="block pt-1 text-sage-800">{{ order.closed_note }}</span>
        </div>

        <div
            v-if="past('customer_returns') > 0"
            class="mt-5 rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-800"
        >
            ⚠ High risk: this phone number has {{ past('customer_returns') }} earlier return(s) caused by the customer
            (refused, not available, false claim and similar). Ask for advance payment, or don't dispatch.
        </div>
        <div
            v-else-if="past('no_response') > 0"
            class="mt-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900"
        >
            This phone number did not respond to the confirmation message on {{ past('no_response') }} earlier order(s).
            Confirm by phone before dispatching.
        </div>
        <p v-else-if="past('delivered') > 0" class="mt-5 text-sm text-sage-700">
            ✓ {{ past('delivered') }} earlier order(s) from this phone were delivered.
        </p>
        <p v-if="past('our_returns') > 0" class="mt-2 text-xs text-sage-700">
            {{ past('our_returns') }} earlier return(s) from this phone were on our side (faulty, wrong item or damaged),
            so they don't count against the customer.
        </p>

        <p v-if="order.status === 'pending'" class="mt-4 rounded-xl bg-sage-100 p-3 text-sm text-sage-900">
            Next step: contact the customer to confirm, then set the status to Confirmed. Don't dispatch before that.
        </p>

        <div class="mt-5 rounded-xl border border-sage-200 bg-white p-5 text-sm">
            <p class="font-semibold text-sage-900">{{ order.name }}</p>
            <p class="mt-1 text-sage-900">{{ order.phone }} · {{ order.email }}</p>
            <p class="mt-2 whitespace-pre-line text-sage-900">{{ [order.city, order.address].filter(Boolean).join(', ') }}</p>

            <p class="mt-3 text-sage-800">
                Delivery: zone {{ order.delivery_zone ?? '—' }} · {{ Number(order.weight_kg) }} kg · customer pays
                {{ Number(order.delivery_fee) > 0 ? formatPrice(order.delivery_fee) : 'nothing (free)' }}
                (courier charges about {{ formatPrice(order.delivery_estimate) }})
                <button v-if="['pending', 'confirmed'].includes(order.status)" class="ml-1 underline" @click="changeDelivery">
                    Change
                </button>
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
                <a :href="whatsappConfirmUrl" target="_blank" rel="noopener" :class="smallButton">WhatsApp</a>
                <a :href="`tel:${order.phone}`" :class="smallButton">Call</a>
                <button :class="smallButton" @click="copy(order.phone, 'Phone')">Copy phone</button>
                <button :class="smallButton" @click="copy(order.email, 'Email')">Copy email</button>
            </div>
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

        <OrderFulfilment :order="order" :couriers="couriers" />

        <div class="mt-6 rounded-xl border border-sage-200 bg-sage-50 p-5">
            <p class="mb-3 text-sm font-semibold text-sage-900">Update status</p>

            <p v-if="locked" class="text-sm text-sage-700">
                This order is {{ statusLabel(order.status).toLowerCase() }} and can no longer be changed.
            </p>

            <template v-else>
                <div class="flex flex-wrap items-center gap-3">
                    <select v-model="form.status" :class="[inputClass, 'max-w-xs']">
                        <option value="pending">Order placed</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="dispatched">Dispatched</option>
                        <option value="delivered">Delivered</option>
                        <option value="cancelled">Cancelled (before dispatch)</option>
                        <option value="returned">Returned (refused / came back)</option>
                    </select>
                    <button :class="primaryButton" :disabled="form.processing" @click="save">Update status</button>
                </div>

                <div v-if="needsReason" class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-sage-900">Reason *</label>
                        <select v-model="form.reason" :class="inputClass">
                            <option value="">Choose a reason</option>
                            <option v-for="r in reasonOptions" :key="r.value" :value="r.value">{{ r.label }}</option>
                        </select>
                        <p v-if="form.errors.reason" class="mt-1 text-sm text-red-600">{{ form.errors.reason }}</p>
                        <p v-if="noRestock" class="mt-1 text-xs text-amber-700">
                            This item will not be added back to stock. If you repair or re-check it, adjust the stock on the product page.
                        </p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-sage-900">
                            Note {{ form.reason === 'other' ? '*' : '(optional)' }}
                        </label>
                        <textarea
                            v-model="form.note"
                            rows="2"
                            :class="inputClass"
                            placeholder="For example what the customer said, or what you checked"
                        />
                        <p v-if="form.errors.note" class="mt-1 text-sm text-red-600">{{ form.errors.note }}</p>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
