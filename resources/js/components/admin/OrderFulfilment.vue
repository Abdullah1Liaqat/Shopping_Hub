<script setup lang="ts">
import { toast } from '@/lib/alerts';
import { formatPrice, whatsappLink } from '@/lib/format';
import { inputClass, primaryButton } from '@/lib/ui';
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    order: {
        tracking_code: string;
        name: string;
        phone: string;
        address: string;
        city: string | null;
        status: string;
        total: string;
        delivery_fee: string;
        delivery_estimate: string;
        courier_id: number | null;
        courier_tracking: string | null;
        courier_sent_at: string | null;
        items: { id: number; name: string; price: string; quantity: number; cost_price: string | null }[];
    };
    couriers: { id: number; name: string; phone: string }[];
}>();

const form = useForm({
    courier_id: (props.order.courier_id ?? '') as number | '',
    courier_tracking: props.order.courier_tracking ?? '',
});

// The courier that is saved on the order (the dropdown may hold an unsaved choice)
const assigned = computed(() => props.couriers.find((c) => c.id === props.order.courier_id) ?? null);

const saveCourier = () => {
    form
        .transform((d) => ({ ...d, courier_id: d.courier_id === '' ? null : d.courier_id }))
        .patch(`/admin/orders/${props.order.tracking_code}/courier`, { preserveScroll: true });
};

const buildMessage = () => {
    const list = props.order.items.map((i) => `- ${i.name} × ${i.quantity}`).join('\n');
    const place = [props.order.city, props.order.address].filter(Boolean).join(', ');

    return (
        `Order ${props.order.tracking_code}\n\nItems:\n${list}\n\n` +
        `Deliver to:\n${props.order.name}\n${props.order.phone}\n${place}\n\n` +
        `Cash to collect on delivery: ${formatPrice(props.order.total)}\n\n` +
        `Please reply to confirm, and send the tracking number if there is one.`
    );
};

// Editable before sending, so you can add a note
const message = ref(buildMessage());

const copy = async () => {
    try {
        await navigator.clipboard.writeText(message.value);
        toast.fire({ icon: 'success', title: 'Message copied' });
    } catch {
        toast.fire({ icon: 'error', title: 'Could not copy' });
    }
};

const markSent = () => {
    router.post(`/admin/orders/${props.order.tracking_code}/sent`, {}, { preserveScroll: true });
};

// Profit: items sold minus what the items cost you, minus the delivery you pay for
// (the courier's charge minus what the customer paid). Delivery fees are not profit.
const costKnown = computed(() => props.order.items.every((i) => i.cost_price !== null));
const cost = computed(() => props.order.items.reduce((sum, i) => sum + Number(i.cost_price ?? 0) * i.quantity, 0));
const itemsSale = computed(() => Number(props.order.total) - Number(props.order.delivery_fee));
const deliveryCovered = computed(() => Math.max(0, Number(props.order.delivery_estimate) - Number(props.order.delivery_fee)));
const profit = computed(() => itemsSale.value - cost.value - deliveryCovered.value);

const smallButton =
    'rounded-full border border-sage-300 px-3 py-1.5 text-xs font-medium text-sage-800 transition hover:bg-sage-100';
</script>

<template>
    <div class="mt-4 space-y-4">
        <div class="rounded-xl border border-sage-200 bg-white p-5">
            <p class="text-sm font-semibold text-sage-900">Courier</p>

            <p v-if="order.status === 'pending'" class="mt-2 text-sm text-amber-700">
                Confirm the order with the customer first. Only then hand it to a courier.
            </p>

            <p v-if="couriers.length === 0" class="mt-2 text-sm text-sage-700">
                No couriers yet.
                <Link href="/admin/couriers/create" class="underline">Add a courier</Link>
                first.
            </p>

            <template v-else>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <select v-model="form.courier_id" :class="inputClass">
                            <option value="">No courier yet</option>
                            <option v-for="c in couriers" :key="c.id" :value="c.id">{{ c.name }} · {{ c.phone }}</option>
                        </select>
                        <p v-if="form.errors.courier_id" class="mt-1 text-sm text-red-600">{{ form.errors.courier_id }}</p>
                    </div>
                    <div>
                        <input v-model="form.courier_tracking" placeholder="Tracking number" :class="inputClass" />
                        <p v-if="form.errors.courier_tracking" class="mt-1 text-sm text-red-600">
                            {{ form.errors.courier_tracking }}
                        </p>
                    </div>
                </div>

                <button :class="[primaryButton, 'mt-3']" :disabled="form.processing" @click="saveCourier">
                    Save courier details
                </button>
                <p class="mt-2 text-xs text-sage-700">
                    Customers see the courier's name and the tracking number on their order page. The dispatch email includes them
                    if they are saved before you mark the order Dispatched.
                </p>
            </template>

            <div v-if="assigned" class="mt-4 rounded-lg border border-sage-100 bg-sage-50 p-4">
                <p class="text-sm font-semibold text-sage-900">
                    Message for {{ assigned.name }}
                    <span class="font-normal text-sage-700">{{ assigned.phone }}</span>
                </p>

                <textarea v-model="message" rows="10" :class="[inputClass, 'mt-2 font-mono text-xs']" />

                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <a :href="whatsappLink(assigned.phone, message)" target="_blank" rel="noopener" :class="smallButton">
                        WhatsApp
                    </a>
                    <button :class="smallButton" @click="copy">Copy message</button>
                </div>

                <div class="mt-3 border-t border-sage-100 pt-3">
                    <p v-if="order.courier_sent_at" class="text-sm text-sage-800">
                        ✓ Sent to {{ assigned.name }} on {{ new Date(order.courier_sent_at).toLocaleString() }}
                    </p>
                    <button v-else :class="smallButton" @click="markSent">I've sent it, mark as sent</button>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-sage-200 bg-white p-5 text-sm">
            <p class="font-semibold text-sage-900">Profit</p>
            <p v-if="costKnown" class="mt-1 text-sage-900">
                Items sold {{ formatPrice(itemsSale) }} − item cost {{ formatPrice(cost) }}
                <template v-if="deliveryCovered > 0"> − delivery you cover {{ formatPrice(deliveryCovered) }}</template>
                =
                <span class="font-semibold" :class="profit < 0 ? 'text-red-700' : 'text-sage-800'">{{ formatPrice(profit) }}</span>
                <span class="block text-xs text-sage-700">
                    Delivery fees paid by the customer are not counted as profit. Return costs are not included.
                </span>
            </p>
            <p v-else class="mt-1 text-sage-700">Add cost prices on the products to see profit here.</p>
        </div>
    </div>
</template>
