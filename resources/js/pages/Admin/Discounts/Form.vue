<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { inputClass, primaryButton } from '@/lib/ui';
import { index, store, update } from '@/routes/admin/discounts';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

type Discount = {
    id: number;
    code: string;
    campaign_name: string | null;
    description: string | null;
    type: 'percentage' | 'fixed';
    value: string;
    minimum_subtotal: string;
    audience: 'everyone' | 'new_customers';
    starts_at: string | null;
    expires_at: string;
};

const props = defineProps<{ discount: Discount | null }>();

const form = useForm({
    code: props.discount?.code ?? '',
    campaign_name: props.discount?.campaign_name ?? '',
    description: props.discount?.description ?? '',
    type: props.discount?.type ?? 'percentage',
    value: props.discount?.value ?? '10',
    minimum_subtotal: props.discount?.minimum_subtotal ?? '1000',
    audience: props.discount?.audience ?? 'everyone',
    starts_at: props.discount?.starts_at ?? '',
    expires_at: props.discount?.expires_at ?? '',
});

const submit = () => {
    if (props.discount) {
        form.put(update.url(props.discount.id));
    } else {
        form.post(store.url());
    }
};

const label = 'mb-1 block text-sm font-medium text-sage-900';
</script>

<template>
    <Head :title="discount ? 'Edit campaign' : 'New campaign'" />

    <div class="mx-auto max-w-2xl space-y-5 p-4 sm:p-6">
        <Link :href="index.url()" class="text-sm text-sage-700 underline">All campaigns</Link>
        <h1 class="font-display text-3xl font-semibold text-sage-900">{{ discount ? 'Edit campaign' : 'Create campaign' }}</h1>
        <p class="text-sm text-sage-700">New campaigns are saved as drafts. Activate them from the campaign list when ready. Active campaigns appear in the shop only during their validity window.</p>

        <form class="space-y-4 rounded-xl border border-sage-200 bg-white p-5" @submit.prevent="submit">
            <div>
                <label :class="label">Campaign name</label>
                <input v-model="form.campaign_name" :class="inputClass" required maxlength="120" />
                <p v-if="form.errors.campaign_name" class="mt-1 text-sm text-red-600">{{ form.errors.campaign_name }}</p>
            </div>
            <div>
                <label :class="label">Customer-facing description</label>
                <textarea v-model="form.description" :class="inputClass" rows="2" maxlength="1000" />
                <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">{{ form.errors.description }}</p>
            </div>
            <div>
                <label :class="label">Code</label>
                <input v-model="form.code" :class="inputClass" required maxlength="100" autocomplete="off" />
                <p class="mt-1 text-xs text-sage-700">Codes are stored and checked in uppercase, regardless of how shoppers type them.</p>
                <p v-if="form.errors.code" class="mt-1 text-sm text-red-600">{{ form.errors.code }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label :class="label">Discount type</label>
                    <select v-model="form.type" :class="inputClass">
                        <option value="percentage">Percentage</option>
                        <option value="fixed">Fixed amount (Rs.)</option>
                    </select>
                </div>
                <div>
                    <label :class="label">Discount value</label>
                    <input v-model="form.value" type="number" min="0.01" step="0.01" :max="form.type === 'percentage' ? 100 : undefined" :class="inputClass" />
                    <p v-if="form.errors.value" class="mt-1 text-sm text-red-600">{{ form.errors.value }}</p>
                </div>
            </div>
            <div>
                <label :class="label">Minimum merchandise subtotal (Rs.)</label>
                <input v-model="form.minimum_subtotal" type="number" min="0" step="0.01" :class="inputClass" />
                <p v-if="form.errors.minimum_subtotal" class="mt-1 text-sm text-red-600">{{ form.errors.minimum_subtotal }}</p>
            </div>
            <div>
                <label :class="label">Audience</label>
                <select v-model="form.audience" :class="inputClass">
                    <option value="everyone">Everyone</option>
                    <option value="new_customers">First order only (signed-in customers)</option>
                </select>
                <p v-if="form.errors.audience" class="mt-1 text-sm text-red-600">{{ form.errors.audience }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label :class="label">Starts at (optional, Pakistan time)</label>
                    <input v-model="form.starts_at" type="datetime-local" :class="inputClass" />
                    <p v-if="form.errors.starts_at" class="mt-1 text-sm text-red-600">{{ form.errors.starts_at }}</p>
                </div>
                <div>
                    <label :class="label">Expires at (Pakistan time)</label>
                    <input v-model="form.expires_at" type="datetime-local" required :class="inputClass" />
                    <p v-if="form.errors.expires_at" class="mt-1 text-sm text-red-600">{{ form.errors.expires_at }}</p>
                </div>
            </div>
            <button type="submit" :class="primaryButton" :disabled="form.processing">
                {{ form.processing ? 'Saving…' : discount ? 'Save changes' : 'Save as draft' }}
            </button>
        </form>
    </div>
</template>
