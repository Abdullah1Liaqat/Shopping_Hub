<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

const props = defineProps<{
    product: {
        id: number;
        name: string;
        description: string;
        price: string;
        stock: number;
        image: string | null;
        images: { id: number; path: string; position: number }[];
        category_id: number | null;
    } | null;

    categories: { id: number; name: string; children?: { id: number; name: string }[] }[];
}>();

const form = useForm({
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    stock: props.product?.stock ?? 0,
    image: null as File | null,
    extra_1: null as File | null,
    extra_2: null as File | null,
    remove_extra_1: false,
    remove_extra_2: false,
    category_id: (props.product?.category_id ?? '') as number | '',
});

type FileField = 'image' | 'extra_1' | 'extra_2';

const extraField = (slot: number) => (slot === 1 ? 'extra_1' : 'extra_2') as 'extra_1' | 'extra_2';
const removeField = (slot: number) => (slot === 1 ? 'remove_extra_1' : 'remove_extra_2') as 'remove_extra_1' | 'remove_extra_2';
const existing = (slot: number) => props.product?.images.find((i) => i.position === slot);

const pick = (field: FileField, event: Event) => {
    form[field] = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const submit = () => {
    if (props.product) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(`/admin/products/${props.product.id}`);
    } else {
        form.post('/admin/products');
    }
};
</script>

<template>

    <Head :title="product ? 'Edit product' : 'Add product'" />

    <div class="mx-auto max-w-xl p-6">
        <Link href="/admin/products" class="text-sm text-gray-600">← All products</Link>
        <h1 class="mb-6 mt-2 text-3xl font-bold">{{ product ? 'Edit product' : 'Add product' }}</h1>

        <div class="space-y-4">
            <div>
                <input v-model="form.name" placeholder="Name *" class="w-full rounded border p-2" />
                <p v-if="form.errors.name" class="text-sm text-red-600">{{ form.errors.name }}</p>
            </div>
            <div>
                <textarea v-model="form.description" placeholder="Description *" rows="4"
                    class="w-full rounded border p-2" />
                <p v-if="form.errors.description" class="text-sm text-red-600">{{ form.errors.description }}</p>
            </div>
            <div class="flex gap-4">
                <div>
                    <select v-model="form.category_id" class="w-full rounded border p-2">
                        <option value="">Select category *</option>
                        <template v-for="cat in categories" :key="cat.id">
                            <optgroup v-if="cat.children?.length" :label="cat.name">
                                <option v-for="child in cat.children" :key="child.id" :value="child.id">{{ child.name }}
                                </option>
                            </optgroup>
                            <option v-else :value="cat.id">{{ cat.name }}</option>
                        </template>
                    </select>
                    <p v-if="form.errors.category_id" class="text-sm text-red-600">{{ form.errors.category_id }}</p>
                </div>
                <div class="flex-1">
                    <input v-model="form.price" type="number" step="0.01" placeholder="Price *"
                        class="w-full rounded border p-2" />
                    <p v-if="form.errors.price" class="text-sm text-red-600">{{ form.errors.price }}</p>
                </div>
                <div class="flex-1">
                    <input v-model="form.stock" type="number" placeholder="Stock *" class="w-full rounded border p-2" />
                    <p v-if="form.errors.stock" class="text-sm text-red-600">{{ form.errors.stock }}</p>
                </div>
            </div>

            <div class="rounded border p-3">
                <p class="mb-2 text-sm font-semibold">Main image * (shown on the shop page)</p>
                <img v-if="product?.image" :src="product.image" class="mb-2 h-24 w-24 rounded object-cover" />
                <input type="file" accept="image/*" @change="pick('image', $event)" />
                <p v-if="product?.image" class="text-xs text-gray-500">Leave empty to keep the current image.</p>
                <p v-if="form.errors.image" class="text-sm text-red-600">{{ form.errors.image }}</p>
            </div>

            <div v-for="slot in [1, 2]" :key="slot" class="rounded border p-3">
                <p class="mb-2 text-sm font-semibold">Extra image {{ slot }} (optional)</p>
                <img v-if="existing(slot)" :src="existing(slot)!.path" class="mb-2 h-24 w-24 rounded object-cover" />
                <input type="file" accept="image/*" @change="pick(extraField(slot), $event)" />
                <label v-if="existing(slot)" class="mt-2 flex items-center gap-2 text-sm">
                    <input type="checkbox" :checked="form[removeField(slot)]"
                        @change="form[removeField(slot)] = ($event.target as HTMLInputElement).checked" />
                    Remove this image
                </label>
                <p v-if="form.errors[extraField(slot)]" class="text-sm text-red-600">{{ form.errors[extraField(slot)] }}
                </p>
            </div>

            <p class="text-xs text-gray-500">JPG or PNG, up to 2 MB each.</p>

            <button class="rounded bg-black px-5 py-2 text-white disabled:opacity-50" :disabled="form.processing"
                @click="submit">
                {{ product ? 'Save changes' : 'Add product' }}
            </button>
        </div>
    </div>
</template>