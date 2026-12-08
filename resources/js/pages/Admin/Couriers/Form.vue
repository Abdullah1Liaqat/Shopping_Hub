<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { inputClass, primaryButton } from '@/lib/ui';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    courier: { id: number; name: string; phone: string; notes: string | null } | null;
}>();

const form = useForm({
    name: props.courier?.name ?? '',
    phone: props.courier?.phone ?? '',
    notes: props.courier?.notes ?? '',
});

const submit = () => {
    if (props.courier) {
        form.put(`/admin/couriers/${props.courier.id}`);
    } else {
        form.post('/admin/couriers');
    }
};

const label = 'mb-1 block text-sm font-medium text-sage-900';
</script>

<template>

    <Head :title="courier ? 'Edit courier' : 'Add courier'" />

    <div class="mx-auto max-w-xl p-4 sm:p-6">
        <Link href="/admin/couriers" class="text-sm text-sage-700 hover:text-sage-900">← All couriers</Link>
        <h1 class="mb-6 mt-2 font-display text-3xl font-semibold text-sage-900">
            {{ courier ? 'Edit courier' : 'Add courier' }}
        </h1>

        <div class="space-y-4 rounded-xl border border-sage-200 bg-white p-5">
            <div>
                <label :class="label">Name *</label>
                <input v-model="form.name" :class="inputClass" />
                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
            </div>
            <div>
                <label :class="label">WhatsApp / phone *</label>
                <input v-model="form.phone" type="tel" :class="inputClass" placeholder="03xx xxxxxxx" />
                <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">{{ form.errors.phone }}</p>
            </div>
            <div>
                <label :class="label">Notes</label>
                <textarea v-model="form.notes" rows="4" :class="inputClass"
                    placeholder="Company, areas covered, rates, who collects the cash, return rules" />
                <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">{{ form.errors.notes }}</p>
            </div>

            <button :class="primaryButton" :disabled="form.processing" @click="submit">
                {{ courier ? 'Save changes' : 'Add courier' }}
            </button>
        </div>
    </div>
</template>