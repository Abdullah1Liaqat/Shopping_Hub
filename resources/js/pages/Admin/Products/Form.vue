<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    product: {
        id: number;
        name: string;
        description: string;
        price: string;
        stock: number;
        image: string | null;
    } | null;
}>();

const form = useForm({
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    stock: props.product?.stock ?? 0,
    image: null as File | null,
});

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
                <input v-model="form.name" placeholder="Name" class="w-full rounded border p-2" />
                <p v-if="form.errors.name" class="text-sm text-red-600">{{ form.errors.name }}</p>
            </div>
            <div>
                <textarea v-model="form.description" placeholder="Description" rows="4"
                    class="w-full rounded border p-2" />
                <p v-if="form.errors.description" class="text-sm text-red-600">{{ form.errors.description }}</p>
            </div>
            <div class="flex gap-4">
                <div class="flex-1">
                    <input v-model="form.price" type="number" step="0.01" placeholder="Price"
                        class="w-full rounded border p-2" />
                    <p v-if="form.errors.price" class="text-sm text-red-600">{{ form.errors.price }}</p>
                </div>
                <div class="flex-1">
                    <input v-model="form.stock" type="number" placeholder="Stock" class="w-full rounded border p-2" />
                    <p v-if="form.errors.stock" class="text-sm text-red-600">{{ form.errors.stock }}</p>
                </div>
            </div>
            <div>
                <img v-if="product?.image" :src="product.image" class="mb-2 h-24 w-24 rounded object-cover" />
                <input type="file" accept="image/*"
                    @change="form.image = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                <p class="text-xs text-gray-500">JPG or PNG, up to 2 MB.
                    {{ product ? 'Leave empty to keep the currentphoto.' : '' }}
                </p>
                <p v-if="form.errors.image" class="text-sm text-red-600">{{ form.errors.image }}</p>
            </div>
            <button class="rounded bg-black px-5 py-2 text-white disabled:opacity-50" :disabled="form.processing"
                @click="submit">
                {{ product ? 'Save changes' : 'Add product' }}
            </button>
        </div>
    </div>
</template>