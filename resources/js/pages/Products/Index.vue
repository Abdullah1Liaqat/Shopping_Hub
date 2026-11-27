<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice } from '@/lib/format';
import type { Paginated } from '@/types/pagination';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, watch } from 'vue';

defineOptions({ layout: ShopLayout });

type Category = { id: number; name: string; slug: string; children?: Category[] };

const props = defineProps<{
    products: Paginated<{
        id: number;
        name: string;
        slug: string;
        description: string;
        price: string;
        image: string | null;
        stock: number;
    }>;
    categories: Category[];
    activeCategory: string | null;
}>();

const activeMain = computed(() =>
    props.categories.find(
        (c) => c.slug === props.activeCategory || c.children?.some((ch) => ch.slug === props.activeCategory),
    ),
);

const heading = computed(() => {
    if (!props.activeCategory) return 'All products';

    for (const cat of props.categories) {
        if (cat.slug === props.activeCategory) return cat.name;

        const child = cat.children?.find((c) => c.slug === props.activeCategory);
        if (child) return `${cat.name} · ${child.name}`;
    }

    return 'Shop';
});

const showHero = computed(() => !props.activeCategory && props.products.current_page === 1);

const centerActivePill = () =>
    nextTick(() =>
        document
            .querySelectorAll('[data-active-pill]')
            .forEach((el) => el.scrollIntoView({ inline: 'center', block: 'nearest' })),
    );

onMounted(centerActivePill);
watch(() => props.activeCategory, centerActivePill);

const addToCart = (id: number) => {
    router.post(`/cart/${id}`, {}, { preserveScroll: true });
};

const pill = 'shrink-0 whitespace-nowrap rounded-full border px-4 py-1.5 text-sm transition';
const pillOn = 'border-sage-600 bg-sage-600 text-white';
const pillOff = 'border-sage-300 text-sage-800 hover:bg-sage-100';
</script>

<template>

    <Head :title="heading" />

    <div class="border-b border-sage-200 bg-white">
        <div class="mx-auto max-w-6xl px-4">
            <div class="flex gap-2 overflow-x-auto py-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <Link href="/shop" :class="[pill, !activeCategory ? pillOn : pillOff]"
                    :data-active-pill="!activeCategory ? true : undefined">
                    All
                </Link>
                <Link v-for="cat in categories" :key="cat.id" :href="`/shop?category=${cat.slug}`"
                    :class="[pill, activeMain?.id === cat.id ? pillOn : pillOff]"
                    :data-active-pill="activeMain?.id === cat.id ? true : undefined">
                    {{ cat.name }}
                </Link>
            </div>
        </div>

        <div v-if="activeMain?.children?.length" class="border-t border-sage-200 bg-sage-50">
            <div class="mx-auto max-w-6xl px-4">
                <div
                    class="flex gap-6 overflow-x-auto py-2 text-sm [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    <Link :href="`/shop?category=${activeMain.slug}`"
                        class="shrink-0 whitespace-nowrap border-b-2 py-1 transition"
                        :class="activeCategory === activeMain.slug ? 'border-sage-600 font-semibold text-sage-800' : 'border-transparent text-sage-700 hover:text-sage-900'"
                        :data-active-pill="activeCategory === activeMain.slug ? true : undefined">
                        All {{ activeMain.name }}
                    </Link>
                    <Link v-for="child in activeMain.children" :key="child.id" :href="`/shop?category=${child.slug}`"
                        class="shrink-0 whitespace-nowrap border-b-2 py-1 transition"
                        :class="activeCategory === child.slug ? 'border-sage-600 font-semibold text-sage-800' : 'border-transparent text-sage-700 hover:text-sage-900'"
                        :data-active-pill="activeCategory === child.slug ? true : undefined">
                        {{ child.name }}
                    </Link>
                </div>
            </div>
        </div>
    </div>

    <section v-if="showHero" class="bg-sage-100">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
            <p class="text-xs font-medium uppercase tracking-[0.2em] text-sage-600">Welcome</p>
            <h1 class="mt-2 max-w-xl font-display text-3xl font-semibold text-sage-900 sm:text-4xl">
                Everything you need, delivered to your door
            </h1>
            <p class="mt-3 max-w-lg text-sage-800">Browse by category above. Cash on delivery available.</p>
        </div>
    </section>

    <div class="mx-auto max-w-6xl px-4 py-8">
        <div class="mb-6 flex items-end justify-between gap-4">
            <h2 class="font-display text-2xl font-semibold text-sage-900">{{ heading }}</h2>
            <p class="shrink-0 text-sm text-sage-700">{{ products.total }} {{ products.total === 1 ? 'item' : 'items' }}
            </p>
        </div>

        <div v-if="products.data.length === 0"
            class="rounded-xl border border-dashed border-sage-300 bg-white p-10 text-center text-sage-700">
            No products here yet. Check back soon, or
            <Link href="/shop" class="font-medium text-sage-700 underline">browse everything</Link>.
        </div>

        <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            <article v-for="product in products.data" :key="product.id"
                class="group flex flex-col overflow-hidden rounded-xl border border-sage-200 bg-white transition hover:-translate-y-0.5 hover:shadow-lg">
                <Link :href="`/shop/${product.slug}`" class="relative block aspect-square overflow-hidden bg-sage-50">
                    <img v-if="product.image" :src="product.image" :alt="product.name"
                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
                    <div v-else class="flex h-full items-center justify-center text-sm text-sage-500">No image</div>

                    <span v-if="product.stock === 0"
                        class="absolute left-2 top-2 rounded-full bg-ink/80 px-2.5 py-0.5 text-xs font-medium text-white">
                        Sold out
                    </span>
                    <span v-else-if="product.stock <= 3"
                        class="absolute left-2 top-2 rounded-full bg-brass px-2.5 py-0.5 text-xs font-medium text-white">
                        Only {{ product.stock }} left
                    </span>
                </Link>

                <div class="flex flex-1 flex-col p-3 sm:p-4">
                    <Link :href="`/shop/${product.slug}`"
                        class="font-display text-base font-semibold leading-snug text-sage-900 hover:text-sage-600 sm:text-lg">
                        {{ product.name }}
                    </Link>
                    <p class="mt-1 line-clamp-3 text-sm text-sage-800/70 max-sm:hidden">{{ product.description }}</p>

                    <div class="mt-auto flex items-center justify-between gap-2 pt-3">
                        <span class="font-display text-lg font-semibold text-sage-800">{{ formatPrice(product.price)
                            }}</span>
                        <button
                            class="rounded-full bg-sage-600 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-sage-700 disabled:cursor-not-allowed disabled:bg-sage-200 disabled:text-sage-500"
                            :disabled="product.stock === 0" @click="addToCart(product.id)">
                            <span class="sm:hidden">Add</span>
                            <span class="hidden sm:inline">Add to cart</span>
                        </button>
                    </div>
                </div>
            </article>
        </div>

        <Pagination :paginator="products" />
    </div>
</template>