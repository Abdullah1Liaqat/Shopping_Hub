<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

defineOptions({ layout: ShopLayout });

const props = defineProps<{
    product: {
        id: number;
        name: string;
        description: string;
        price: string;
        image: string | null;
        stock: number;
        images: { id: number; path: string; position: number }[];
    };
}>();

const gallery = computed(() =>
    [props.product.image, ...props.product.images.map((i) => i.path)].filter((p): p is string => !!p),
);

const selected = ref<string | null>(gallery.value[0] ?? null);

watch(gallery, (g) => {
    selected.value = g[0] ?? null;
});

const addToCart = () => {
    router.post(`/cart/${props.product.id}`, {}, { preserveScroll: true });
};
</script>

<template>

    <Head :title="product.name" />

    <div class="mx-auto max-w-4xl p-6">
        <Link href="/shop" class="text-sm text-gray-600">← Back to shop</Link>

        <div class="mt-4 grid gap-8 md:grid-cols-2">
            <div>
                <img v-if="selected" :src="selected" :alt="product.name"
                    class="w-full rounded-lg border object-cover" />
                <div v-else class="flex h-64 items-center justify-center rounded-lg border bg-gray-100 text-gray-500">No
                    image</div>

                <div v-if="gallery.length > 1" class="mt-3 flex gap-3">
                    <button v-for="src in gallery" :key="src" class="overflow-hidden rounded border-2"
                        :class="src === selected ? 'border-black' : 'border-transparent'" @click="selected = src">
                        <img :src="src" class="h-16 w-16 object-cover" />
                    </button>
                </div>
            </div>

            <div>
                <h1 class="text-3xl font-bold">{{ product.name }}</h1>
                <p class="mt-2 text-2xl font-semibold">${{ product.price }}</p>
                <p class="mt-4 text-gray-700">{{ product.description }}</p>
                <p class="mt-4 text-sm" :class="product.stock > 0 ? 'text-green-700' : 'text-red-600'">
                    {{ product.stock > 0 ? `${product.stock} in stock` : 'Out of stock' }}
                </p>
                <button class="mt-6 rounded bg-black px-5 py-2 text-white disabled:opacity-50"
                    :disabled="product.stock === 0" @click="addToCart">
                    Add to cart
                </button>
            </div>
        </div>
    </div>
</template>