<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { inputClass, primaryButton } from '@/lib/ui';
import { Head, useForm } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    weights: { value: string; label: string; kg: number }[];
    rules: {
        tier1_min: number;
        tier1_free_fee_max: number;
        tier1_discount: number;
        tier2_min: number;
        tier2_free_fee_below: number;
        tier2_discount: number;
    };
}>();

const form = useForm({
    weights: Object.fromEntries(props.weights.map((w) => [w.value, w.kg])) as Record<string, number>,
    rules: { ...props.rules },
});

const save = () => {
    form.put('/admin/settings', { preserveScroll: true });
};

const label = 'mb-1 block text-sm font-medium text-sage-900';
const card = 'space-y-4 rounded-xl border border-sage-200 bg-white p-5';
</script>

<template>
    <Head title="Settings" />

    <div class="mx-auto max-w-2xl space-y-5 p-4 sm:p-6">
        <h1 class="font-display text-3xl font-semibold text-sage-900">Settings</h1>

        <div :class="card">
            <div>
                <p class="font-display text-lg font-semibold text-sage-900">Weight classes</p>
                <p class="text-sm text-sage-700">
                    Each product picks one class. An order's weight is the sum of its products. Delivery tariffs by zone are on the
                    Delivery rates page.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div v-for="w in weights" :key="w.value">
                    <label :class="label">{{ w.label }} (kg)</label>
                    <input v-model="form.weights[w.value]" type="number" min="0.01" step="0.01" :class="inputClass" />
                    <p v-if="(form.errors as any)[`weights.${w.value}`]" class="mt-1 text-sm text-red-600">
                        {{ (form.errors as any)[`weights.${w.value}`] }}
                    </p>
                </div>
            </div>
        </div>

        <div :class="card">
            <div>
                <p class="font-display text-lg font-semibold text-sage-900">Free and reduced delivery</p>
                <p class="text-sm text-sage-700">
                    Based on the items total (without delivery) and the normal delivery fee for that order. The second rule is checked
                    first. Use 0 as the order amount to switch a rule off. Customers only see the final delivery charge.
                </p>
            </div>

            <div class="rounded-lg border border-sage-100 bg-sage-50 p-4">
                <p class="mb-3 text-sm font-semibold text-sage-900">Rule 1: bigger orders</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label :class="label">Items total from (Rs.)</label>
                        <input v-model="form.rules.tier1_min" type="number" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label :class="label">Free if fee is up to (Rs.)</label>
                        <input v-model="form.rules.tier1_free_fee_max" type="number" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label :class="label">Otherwise discount (%)</label>
                        <input v-model="form.rules.tier1_discount" type="number" min="0" max="100" :class="inputClass" />
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-sage-100 bg-sage-50 p-4">
                <p class="mb-3 text-sm font-semibold text-sage-900">Rule 2: biggest orders</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label :class="label">Items total from (Rs.)</label>
                        <input v-model="form.rules.tier2_min" type="number" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label :class="label">Free if fee is below (Rs.)</label>
                        <input v-model="form.rules.tier2_free_fee_below" type="number" min="0" :class="inputClass" />
                    </div>
                    <div>
                        <label :class="label">Otherwise discount (%)</label>
                        <input v-model="form.rules.tier2_discount" type="number" min="0" max="100" :class="inputClass" />
                    </div>
                </div>
            </div>

            <p v-if="Object.keys(form.errors).length" class="text-sm text-red-600">Please check the numbers above.</p>

            <button :class="primaryButton" :disabled="form.processing" @click="save">Save settings</button>
        </div>
    </div>
</template>
