<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { confirmDialog, promptText } from '@/lib/alerts';
import { inputClass, primaryButton } from '@/lib/ui';
import { Head, router, useForm } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

type Cat = { id: number; name: string; slug: string; children?: Cat[] };

defineProps<{ categories: Cat[] }>();

const form = useForm({ name: '', parent_id: '' as number | '' });

const add = () => {
    form.transform((d) => ({ ...d, parent_id: d.parent_id === '' ? null : d.parent_id })).post('/admin/categories', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const rename = async (cat: Cat) => {
    const name = await promptText('Rename category', cat.name);

    if (name) {
        router.patch(`/admin/categories/${cat.id}`, { name }, { preserveScroll: true });
    }
};

const remove = async (cat: Cat) => {
    const ok = await confirmDialog({
        title: 'Delete category?',
        text: `"${cat.name}" will be removed. Its products stay but become uncategorized.`,
        confirmText: 'Yes, delete',
        danger: true,
    });

    if (ok) {
        router.delete(`/admin/categories/${cat.id}`, { preserveScroll: true });
    }
};
</script>

<template>

    <Head title="Categories" />

    <div class="mx-auto max-w-3xl p-4 sm:p-6">
        <h1 class="mb-6 font-display text-3xl font-semibold text-sage-900">Categories</h1>

        <div class="mb-8 rounded-xl border border-sage-200 bg-sage-50 p-4">
            <p class="mb-3 text-sm font-semibold text-sage-900">Add a category</p>
            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-48 flex-1">
                    <input v-model="form.name" placeholder="Category name" :class="inputClass" @keyup.enter="add" />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                </div>
                <select v-model="form.parent_id" :class="[inputClass, 'w-auto']">
                    <option value="">Top level</option>
                    <option v-for="cat in categories" :key="cat.id" :value="cat.id">Inside: {{ cat.name }}</option>
                </select>
                <button :class="primaryButton" :disabled="form.processing" @click="add">Add</button>
            </div>
        </div>

        <p v-if="categories.length === 0"
            class="rounded-xl border border-dashed border-sage-300 bg-white p-8 text-center text-sage-700">
            No categories yet. Add your first one above.
        </p>

        <div v-for="cat in categories" :key="cat.id" class="mb-3 rounded-xl border border-sage-200 bg-white p-4">
            <div class="flex items-center justify-between gap-3">
                <span class="font-display text-lg font-semibold text-sage-900">{{ cat.name }}</span>
                <span class="space-x-3 whitespace-nowrap text-sm">
                    <button class="text-sage-800 underline" @click="rename(cat)">Rename</button>
                    <button class="text-red-600 hover:underline" @click="remove(cat)">Delete</button>
                </span>
            </div>

            <div v-for="child in cat.children" :key="child.id"
                class="ml-4 mt-2 flex items-center justify-between gap-3 border-l-2 border-sage-200 pl-3 text-sm">
                <span class="text-sage-900">{{ child.name }}</span>
                <span class="space-x-3 whitespace-nowrap">
                    <button class="text-sage-800 underline" @click="rename(child)">Rename</button>
                    <button class="text-red-600 hover:underline" @click="remove(child)">Delete</button>
                </span>
            </div>
        </div>
    </div>
</template>