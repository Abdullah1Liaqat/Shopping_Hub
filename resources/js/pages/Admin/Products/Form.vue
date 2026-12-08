<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { inputClass, primaryButton } from '@/lib/ui';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineOptions({ layout: AdminLayout });

type Cat = {
    id: number;
    name: string;
    children?: { id: number; name: string }[];
};

const props = defineProps<{
    product: {
        id: number;
        name: string;
        description: string;
        price: string;
        stock: number;
        low_stock_threshold: number;
        image: string | null;
        category_id: number | null;
        cost_price: string | null;
        weight_class: string;
        images: { id: number; path: string; position: number }[];
    } | null;
    categories: Cat[];
    weightClasses: { value: string; label: string; kg: number }[];
}>();

const form = useForm({
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    category_id: (props.product?.category_id ?? '') as number | '',
    price: props.product?.price ?? '',
    stock: props.product?.stock ?? 0,
    low_stock_threshold: props.product?.low_stock_threshold ?? 3,
    weight_class: props.product?.weight_class ?? 'light',
    cost_price: props.product?.cost_price ?? '',
    image: null as File | null,
    extra_1: null as File | null,
    extra_2: null as File | null,
    remove_extra_1: false,
    remove_extra_2: false,
});

type FileField = 'image' | 'extra_1' | 'extra_2';

const extraField = (slot: number) =>
    (slot === 1 ? 'extra_1' : 'extra_2') as 'extra_1' | 'extra_2';
const removeField = (slot: number) =>
    (slot === 1 ? 'remove_extra_1' : 'remove_extra_2') as
        | 'remove_extra_1'
        | 'remove_extra_2';
const existing = (slot: number) =>
    props.product?.images.find((i) => i.position === slot);

const pick = (field: FileField, event: Event) => {
    form[field] = (event.target as HTMLInputElement).files?.[0] ?? null;
};

const submit = () => {
    if (props.product) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            `/admin/products/${props.product.id}`,
        );
    } else {
        form.post('/admin/products');
    }
};

const label = 'mb-1 block text-sm font-medium text-sage-900';
const fileBox = 'rounded-xl border border-sage-200 bg-white p-4';
</script>

<template>
    <Head :title="product ? 'Edit product' : 'Add product'" />

    <div class="mx-auto max-w-2xl p-4 sm:p-6">
        <Link
            href="/admin/products"
            class="text-sm text-sage-700 hover:text-sage-900"
            >← All products</Link
        >
        <h1 class="mt-2 mb-6 font-display text-3xl font-semibold text-sage-900">
            {{ product ? 'Edit product' : 'Add product' }}
        </h1>

        <div class="space-y-4">
            <div
                class="space-y-4 rounded-xl border border-sage-200 bg-white p-5"
            >
                <div>
                    <label :class="label">Name *</label>
                    <input v-model="form.name" :class="inputClass" />
                    <p
                        v-if="form.errors.name"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.name }}
                    </p>
                </div>

                <div>
                    <label :class="label">Category *</label>
                    <select v-model="form.category_id" :class="inputClass">
                        <option value="">Select category</option>
                        <template v-for="cat in categories" :key="cat.id">
                            <optgroup
                                v-if="cat.children?.length"
                                :label="cat.name"
                            >
                                <option
                                    v-for="child in cat.children"
                                    :key="child.id"
                                    :value="child.id"
                                >
                                    {{ child.name }}
                                </option>
                            </optgroup>
                            <option v-else :value="cat.id">
                                {{ cat.name }}
                            </option>
                        </template>
                    </select>
                    <p
                        v-if="form.errors.category_id"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.category_id }}
                    </p>
                </div>

                <div>
                    <label :class="label">Description *</label>
                    <textarea
                        v-model="form.description"
                        rows="5"
                        :class="inputClass"
                    />
                    <p
                        v-if="form.errors.description"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label :class="label">Price (Rs.) *</label>
                        <input
                            v-model="form.price"
                            type="number"
                            step="0.01"
                            min="0"
                            :class="inputClass"
                        />
                        <p
                            v-if="form.errors.price"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.price }}
                        </p>
                    </div>
                    <div>
                        <label :class="label">Stock *</label>
                        <input
                            v-model="form.stock"
                            type="number"
                            min="0"
                            :class="inputClass"
                        />
                        <p
                            v-if="form.errors.stock"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.stock }}
                        </p>
                    </div>
                </div>

                <div>
                    <label :class="label">Low-stock email threshold</label>
                    <input
                        v-model="form.low_stock_threshold"
                        type="number"
                        min="0"
                        step="1"
                        :class="inputClass"
                    />
                    <p class="mt-1 text-xs text-sage-700">
                        Show a low-stock warning and send an email when stock
                        reaches this value or lower. Use 0 to disable low-stock
                        warnings; out-of-stock alerts still apply.
                    </p>
                    <p
                        v-if="form.errors.low_stock_threshold"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.low_stock_threshold }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label :class="label">Weight class *</label>
                        <select v-model="form.weight_class" :class="inputClass">
                            <option
                                v-for="w in weightClasses"
                                :key="w.value"
                                :value="w.value"
                            >
                                {{ w.label }} (about {{ w.kg }} kg)
                            </option>
                        </select>
                        <p class="mt-1 text-xs text-sage-700">
                            Used for the delivery charge. Customers never see
                            it.
                        </p>
                        <p
                            v-if="form.errors.weight_class"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.weight_class }}
                        </p>
                    </div>
                    <div>
                        <label :class="label">Cost price (Rs.)</label>
                        <input
                            v-model="form.cost_price"
                            type="number"
                            step="0.01"
                            min="0"
                            :class="inputClass"
                        />
                        <p class="mt-1 text-xs text-sage-700">
                            Only used to show your profit.
                        </p>
                        <p
                            v-if="form.errors.cost_price"
                            class="mt-1 text-sm text-red-600"
                        >
                            {{ form.errors.cost_price }}
                        </p>
                    </div>
                </div>
            </div>

            <div :class="fileBox">
                <p class="mb-2 text-sm font-semibold text-sage-900">
                    Main image *
                    <span class="font-normal text-sage-700"
                        >(shown on the shop page)</span
                    >
                </p>
                <img
                    v-if="product?.image"
                    :src="product.image"
                    class="mb-3 h-24 w-24 rounded-lg object-cover"
                />
                <input
                    type="file"
                    accept="image/*"
                    class="text-sm"
                    @change="pick('image', $event)"
                />
                <p v-if="product?.image" class="mt-1 text-xs text-sage-700">
                    Leave empty to keep the current image.
                </p>
                <p v-if="form.errors.image" class="mt-1 text-sm text-red-600">
                    {{ form.errors.image }}
                </p>
            </div>

            <div v-for="slot in [1, 2]" :key="slot" :class="fileBox">
                <p class="mb-2 text-sm font-semibold text-sage-900">
                    Extra image {{ slot }}
                    <span class="font-normal text-sage-700">(optional)</span>
                </p>
                <img
                    v-if="existing(slot)"
                    :src="existing(slot)!.path"
                    class="mb-3 h-24 w-24 rounded-lg object-cover"
                />
                <input
                    type="file"
                    accept="image/*"
                    class="text-sm"
                    @change="pick(extraField(slot), $event)"
                />
                <label
                    v-if="existing(slot)"
                    class="mt-2 flex items-center gap-2 text-sm text-sage-900"
                >
                    <input
                        type="checkbox"
                        :checked="form[removeField(slot)]"
                        @change="
                            form[removeField(slot)] = (
                                $event.target as HTMLInputElement
                            ).checked
                        "
                    />
                    Remove this image
                </label>
                <p
                    v-if="form.errors[extraField(slot)]"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ form.errors[extraField(slot)] }}
                </p>
            </div>

            <p class="text-xs text-sage-700">JPG or PNG, up to 2 MB each.</p>

            <button
                :class="primaryButton"
                :disabled="form.processing"
                @click="submit"
            >
                {{ product ? 'Save changes' : 'Add product' }}
            </button>
        </div>
    </div>
</template>
