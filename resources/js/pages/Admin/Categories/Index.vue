<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { confirmDialog, promptText } from '@/lib/alerts';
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

    <div class="mx-auto max-w-3xl p-6">
        <h1 class="mb-6 text-3xl font-bold">Categories</h1>

        <div class="mb-8 flex flex-wrap items-start gap-3 rounded border p-4">
            <div>
                <input v-model="form.name" placeholder="Category name" class="rounded border p-2" @keyup.enter="add" />
                <p v-if="form.errors.name" class="text-sm text-red-600">{{ form.errors.name }}</p>
            </div>
            <select v-model="form.parent_id" class="rounded border p-2">
                <option value="">Top level</option>
                <option v-for="cat in categories" :key="cat.id" :value="cat.id">Inside: {{ cat.name }}</option>
            </select>
            <button class="rounded bg-black px-4 py-2 text-white disabled:opacity-50" :disabled="form.processing"
                @click="add">
                Add
            </button>
        </div>

        <div v-for="cat in categories" :key="cat.id" class="mb-4 rounded border p-4">
            <div class="flex items-center justify-between">
                <span class="font-semibold">{{ cat.name }}</span>
                <span class="space-x-3 text-sm">
                    <button class="underline" @click="rename(cat)">Rename</button>
                    <button class="text-red-600" @click="remove(cat)">Delete</button>
                </span>
            </div>

            <div v-for="child in cat.children" :key="child.id"
                class="ml-6 mt-2 flex items-center justify-between text-sm">
                <span>{{ child.name }}</span>
                <span class="space-x-3">
                    <button class="underline" @click="rename(child)">Rename</button>
                    <button class="text-red-600" @click="remove(child)">Delete</button>
                </span>
            </div>
        </div>
    </div>
</template>