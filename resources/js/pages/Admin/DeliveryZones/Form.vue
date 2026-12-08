<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { inputClass, primaryButton } from '@/lib/ui';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    zone: {
        id: number;
        name: string;
        base_fee: string;
        extra_kg_fee: string;
        is_default: boolean;
        cities_text: string;
    } | null;
}>();

const form = useForm({
    name: props.zone?.name ?? '',
    base_fee: props.zone?.base_fee ?? '',
    extra_kg_fee: props.zone?.extra_kg_fee ?? '',
    cities_text: props.zone?.cities_text ?? '',
    is_default: props.zone?.is_default ?? false,
});

const submit = () => {
    if (props.zone) {
        form.put(`/admin/delivery-zones/${props.zone.id}`);
    } else {
        form.post('/admin/delivery-zones');
    }
};

const label = 'mb-1 block text-sm font-medium text-sage-900';
</script>

<template>
    <Head :title="zone ? 'Edit zone' : 'Add zone'" />

    <div class="mx-auto max-w-xl p-4 sm:p-6">
        <Link href="/admin/delivery-zones" class="text-sm text-sage-700 hover:text-sage-900">← All zones</Link>
        <h1 class="mb-6 mt-2 font-display text-3xl font-semibold text-sage-900">{{ zone ? 'Edit zone' : 'Add zone' }}</h1>

        <div class="space-y-4 rounded-xl border border-sage-200 bg-white p-5">
            <div>
                <label :class="label">Zone name *</label>
                <input v-model="form.name" :class="inputClass" placeholder="For example Lahore, Nearby cities, Rest of Pakistan" />
                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label :class="label">Price for the first kg (Rs.) *</label>
                    <input v-model="form.base_fee" type="number" min="0" step="1" :class="inputClass" />
                    <p v-if="form.errors.base_fee" class="mt-1 text-sm text-red-600">{{ form.errors.base_fee }}</p>
                </div>
                <div>
                    <label :class="label">Price for each extra kg (Rs.) *</label>
                    <input v-model="form.extra_kg_fee" type="number" min="0" step="1" :class="inputClass" />
                    <p v-if="form.errors.extra_kg_fee" class="mt-1 text-sm text-red-600">{{ form.errors.extra_kg_fee }}</p>
                </div>
            </div>
            <p class="-mt-2 text-xs text-sage-700">
                Extra kilos are rounded up. For example 3.2 kg is the first kg plus 3 extra kg.
            </p>

            <div>
                <label :class="label">Cities in this zone</label>
                <textarea v-model="form.cities_text" rows="6" :class="inputClass" placeholder="One city per line" />
                <p class="mt-1 text-xs text-sage-700">
                    A city can be in one zone only. If you list it here, it moves out of any other zone. Customers get these names as
                    suggestions at checkout.
                </p>
                <p v-if="form.errors.cities_text" class="mt-1 text-sm text-red-600">{{ form.errors.cities_text }}</p>
            </div>

            <label class="flex items-start gap-2 text-sm text-sage-900">
                <input v-model="form.is_default" type="checkbox" class="mt-0.5 accent-sage-600" />
                <span>
                    Default zone: used for any city that is not listed in a zone (set this on your furthest, most expensive zone).
                </span>
            </label>

            <button :class="primaryButton" :disabled="form.processing" @click="submit">
                {{ zone ? 'Save changes' : 'Add zone' }}
            </button>
        </div>
    </div>
</template>
