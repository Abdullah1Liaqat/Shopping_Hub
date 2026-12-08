<script setup lang="ts">
import Pagination from '@/components/Pagination.vue';
import ShopLayout from '@/layouts/ShopLayout.vue';
import { formatPrice } from '@/lib/format';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import type { Paginated } from '@/types/pagination';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import ProductCard from '@/components/ProductCard.vue';

defineOptions({ layout: ShopLayout });

type Category = {
    id: number;
    name: string;
    slug: string;
    products_count?: number;
    children?: Category[];
};

const props = defineProps<{
    products: Paginated<{
        id: number;
        name: string;
        slug: string;
        description: string;
        price: string;
        image: string | null;
        stock: number;
        is_low_stock: boolean;
    }>;
    categories: Category[];
    activeCategory: string | null;
    search: string;
    priceBounds: { min: number; max: number };
    filters: {
        minPrice: number;
        maxPrice: number;
        availability: string[];
        sort: 'featured' | 'price_low' | 'price_high';
    };
    offers: {
        id: number;
        code: string;
        campaign_name: string;
        description: string | null;
        type: 'percentage' | 'fixed';
        value: string | number;
        minimum_subtotal: string | number;
        expires_at: string | null;
    }[];
}>();

const searchInput = ref(props.search);
const minimumPrice = ref(props.filters.minPrice);
const maximumPrice = ref(props.filters.maxPrice);
const availability = ref([...props.filters.availability]);
const sort = ref(props.filters.sort);

const shopUrl = (
    category: string | null = props.activeCategory,
    search = props.search,
) => {
    const query = new URLSearchParams();

    if (category) query.set('category', category);
    if (search) query.set('search', search);
    if (minimumPrice.value > props.priceBounds.min) {
        query.set('min_price', String(minimumPrice.value));
    }
    if (maximumPrice.value < props.priceBounds.max) {
        query.set('max_price', String(maximumPrice.value));
    }
    for (const value of availability.value) {
        query.append('availability[]', value);
    }
    if (sort.value !== 'featured') query.set('sort', sort.value);

    const base = ProductController.index.url();
    const queryString = query.toString();
    return queryString ? `${base}?${queryString}` : base;
};

const submitSearch = () => {
    router.get(
        shopUrl(props.activeCategory, searchInput.value.trim()),
        {},
        { preserveScroll: true, preserveState: true },
    );
};

const clearSearch = () => {
    searchInput.value = '';
    submitSearch();
};

const applyFilters = () => {
    if (minimumPrice.value > maximumPrice.value) {
        [minimumPrice.value, maximumPrice.value] = [
            maximumPrice.value,
            minimumPrice.value,
        ];
    }

    router.get(
        shopUrl(props.activeCategory, searchInput.value.trim()),
        {},
        { preserveScroll: true, preserveState: true },
    );
};

const resetFilters = () => {
    minimumPrice.value = props.priceBounds.min;
    maximumPrice.value = props.priceBounds.max;
    availability.value = [];
    sort.value = 'featured';
    applyFilters();
};

const categoryCount = (category: Category) =>
    (category.products_count ?? 0) +
    (category.children ?? []).reduce(
        (sum, child) => sum + (child.products_count ?? 0),
        0,
    );

const activeMain = computed(() =>
    props.categories.find(
        (c) =>
            c.slug === props.activeCategory ||
            c.children?.some((ch) => ch.slug === props.activeCategory),
    ),
);

const heading = computed(() => {
    if (props.search) return `Search results for "${props.search}"`;
    if (!props.activeCategory) return 'All products';

    for (const cat of props.categories) {
        if (cat.slug === props.activeCategory) return cat.name;

        const child = cat.children?.find(
            (c) => c.slug === props.activeCategory,
        );
        if (child) return `${cat.name} · ${child.name}`;
    }

    return 'Shop';
});

const showHero = computed(
    () =>
        !props.activeCategory &&
        !props.search &&
        props.products.current_page === 1,
);

const centerActivePill = () =>
    nextTick(() =>
        document
            .querySelectorAll('[data-active-pill]')
            .forEach((el) =>
                el.scrollIntoView({ inline: 'center', block: 'nearest' }),
            ),
    );

onMounted(centerActivePill);
watch(() => props.activeCategory, centerActivePill);
watch(
    () => props.search,
    (search) => {
        searchInput.value = search;
    },
);
watch(
    () => props.filters,
    (filters) => {
        minimumPrice.value = filters.minPrice;
        maximumPrice.value = filters.maxPrice;
        availability.value = [...filters.availability];
        sort.value = filters.sort;
    },
);

const pill =
    'shrink-0 whitespace-nowrap rounded-full border px-4 py-1.5 text-sm transition';
const pillOn = 'border-sage-600 bg-sage-600 text-white';
const pillOff = 'border-sage-300 text-sage-800 hover:bg-sage-100';
const offerValue = (offer: (typeof props.offers)[number]) =>
    offer.type === 'percentage'
        ? `${Number(offer.value)}% off`
        : `${formatPrice(Number(offer.value))} off`;
const expiry = (value: string | null) =>
    value ? new Date(value).toLocaleString() : 'while active';
</script>

<template>
    <div>

        <Head :title="heading" />

        <div class="border-b border-sage-200 bg-white">
            <div class="mx-auto max-w-6xl px-4">
                <div class="flex [scrollbar-width:none] gap-2 overflow-x-auto py-3 [&::-webkit-scrollbar]:hidden">
                    <Link href='/shop#product_listing' :class="[pill, !activeCategory ? pillOn : pillOff]"
                        :data-active-pill="!activeCategory ? true : undefined">
                        All
                    </Link>
                    <Link v-for="cat in categories" :key="cat.id" :href="shopUrl(cat.slug)" :class="[
                        pill,
                        activeMain?.id === cat.id ? pillOn : pillOff,
                    ]" :data-active-pill="activeMain?.id === cat.id ? true : undefined
                        ">
                        {{ cat.name }}
                    </Link>
                </div>
            </div>

            <div v-if="activeMain?.children?.length" class="border-t border-sage-200 bg-sage-50">
                <div class="mx-auto max-w-6xl px-4">
                    <div
                        class="flex [scrollbar-width:none] gap-6 overflow-x-auto py-2 text-sm [&::-webkit-scrollbar]:hidden">
                        <Link :href="shopUrl(activeMain.slug)"
                            class="shrink-0 border-b-2 py-1 whitespace-nowrap transition" :class="activeCategory === activeMain.slug
                                ? 'border-sage-600 font-semibold text-sage-800'
                                : 'border-transparent text-sage-700 hover:text-sage-900'
                                " :data-active-pill="activeCategory === activeMain.slug
                                    ? true
                                    : undefined
                                    ">
                            All {{ activeMain.name }}
                        </Link>
                        <Link v-for="child in activeMain.children" :key="child.id" :href="shopUrl(child.slug)"
                            class="shrink-0 border-b-2 py-1 whitespace-nowrap transition" :class="activeCategory === child.slug
                                ? 'border-sage-600 font-semibold text-sage-800'
                                : 'border-transparent text-sage-700 hover:text-sage-900'
                                " :data-active-pill="activeCategory === child.slug ? true : undefined
                                    ">
                            {{ child.name }}
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <section v-if="showHero" class="bg-sage-100">
            <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 sm:grid-cols-[1fr_0.8fr] sm:py-14">
                <div>
                    <p class="text-xs font-medium tracking-[0.2em] text-sage-600 uppercase">
                        Welcome
                    </p>
                    <h1 class="mt-2 max-w-xl font-display text-3xl font-semibold text-sage-900 sm:text-4xl">
                        Dressed for every day. Delivered to your door.
                    </h1>
                    <p class="mt-3 max-w-lg text-sage-800">
                        Shop our latest collection with cash on delivery and
                        live order tracking.
                    </p>
                    <div class="mt-5 flex flex-wrap items-center gap-4">
                        <Link href="/shop#product_listing"
                            class="rounded-full bg-sage-900 px-6 py-3 text-sm font-medium text-white transition hover:bg-sage-800">
                            Shop the collection
                        </Link>
                        <Link href="/track" class="text-sm font-medium text-sage-800 underline underline-offset-4">
                            Track order
                        </Link>
                    </div>
                </div>
                <div class="relative hidden h-56 sm:block">
                    <Link v-for="(category, index) in categories.slice(0, 3)" :key="category.id"
                        :href="shopUrl(category.slug)"
                        class="absolute bottom-0 flex w-[30%] items-end justify-center rounded-t-full pb-3 text-xs font-medium text-sage-900"
                        :class="index === 0
                            ? 'left-0 h-36 bg-sage-400/70'
                            : index === 1
                                ? 'left-[35%] h-52 bg-sage-800/80 text-white'
                                : 'right-0 h-28 bg-sage-300/80'
                            ">
                        {{ category.name }}
                    </Link>
                    <Link v-if="categories.length < 3" :href="shopUrl(null, '')"
                        class="absolute right-0 bottom-0 flex h-28 w-[30%] items-end justify-center rounded-t-full bg-sage-300/80 pb-3 text-xs font-medium text-sage-900">
                        All products
                    </Link>
                </div>
            </div>
        </section>

        <section v-if="offers.length" class="border-b border-sage-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-4 py-4">
                <h2 class="mr-1 font-display text-lg font-semibold text-sage-900">
                    Offers for you
                </h2>
                <Link v-for="offer in offers" :key="offer.id" href="/offers"
                    class="flex items-center gap-2 rounded-full border border-dashed border-sage-500 px-4 py-2 text-sm text-sage-800 transition hover:bg-sage-50">
                    <span class="font-semibold">{{ offerValue(offer) }}</span>
                    <span class="text-sage-600">{{ offer.code }}</span>
                </Link>
                <Link href="/offers" class="ml-auto text-sm font-medium text-sage-700 underline underline-offset-4">
                    View all offers
                </Link>
            </div>
        </section>

        <div class="mx-auto max-w-6xl px-4 py-8" id="product_listing">
            <div class="mb-6 flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm text-sage-600">Shop the collection</p>
                    <h2 class="font-display text-2xl font-semibold text-sage-900">
                        {{ heading }}
                    </h2>
                </div>
                <p class="shrink-0 text-sm text-sage-700">
                    {{ products.total }}
                    {{ products.total === 1 ? 'item' : 'items' }}
                </p>
            </div>

            <div class="grid gap-7 lg:grid-cols-[220px_minmax(0,1fr)]">
                <aside class="h-fit rounded-xl border border-sage-200 bg-white p-5">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display text-xl font-semibold text-sage-900">
                            Category
                        </h3>
                        <button type="button" class="text-xs text-sage-600 underline" @click="resetFilters">
                            Reset
                        </button>
                    </div>
                    <nav class="mt-3 space-y-2 text-sm">
                        <Link :href="shopUrl(null)" class="flex justify-between" :class="!activeCategory
                            ? 'font-semibold text-sage-900'
                            : 'text-sage-700 hover:text-sage-900'
                            ">
                            <span>All</span>
                            <span>{{ products.total }}</span>
                        </Link>
                        <Link v-for="category in categories" :key="category.id" :href="shopUrl(category.slug)"
                            class="flex justify-between gap-2" :class="activeMain?.id === category.id
                                ? 'font-semibold text-sage-900'
                                : 'text-sage-700 hover:text-sage-900'
                                ">
                            <span>{{ category.name }}</span>
                            <span>{{ categoryCount(category) }}</span>
                        </Link>
                    </nav>

                    <div class="mt-7 border-t border-sage-200 pt-5">
                        <h3 class="font-display text-xl font-semibold text-sage-900">
                            Price
                        </h3>
                        <div class="relative mt-4 h-7">
                            <div class="absolute top-1/2 left-0 h-1 w-full -translate-y-1/2 rounded-full bg-sage-200" />
                            <input v-model.number="minimumPrice" type="range" :min="priceBounds.min"
                                :max="priceBounds.max" step="0.01" aria-label="Minimum price"
                                class="pointer-events-none absolute inset-0 h-7 w-full appearance-none bg-transparent accent-sage-700 [&::-moz-range-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:pointer-events-auto" />
                            <input v-model.number="maximumPrice" type="range" :min="priceBounds.min"
                                :max="priceBounds.max" step="0.01" aria-label="Maximum price"
                                class="pointer-events-none absolute inset-0 h-7 w-full appearance-none bg-transparent accent-sage-700 [&::-moz-range-thumb]:pointer-events-auto [&::-webkit-slider-thumb]:pointer-events-auto" />
                        </div>
                        <div class="mt-2 flex justify-between text-xs text-sage-700">
                            <span>{{ formatPrice(minimumPrice) }}</span>
                            <span>{{ formatPrice(maximumPrice) }}</span>
                        </div>
                        <div class="mt-1 flex justify-between text-[11px] text-sage-500">
                            <span>{{ formatPrice(priceBounds.min) }}</span>
                            <span>{{ formatPrice(priceBounds.max) }}</span>
                        </div>
                    </div>

                    <fieldset class="mt-7 border-t border-sage-200 pt-5">
                        <legend class="font-display text-xl font-semibold text-sage-900">
                            Availability
                        </legend>
                        <label class="mt-3 flex items-center gap-2 text-sm text-sage-700">
                            <input v-model="availability" type="checkbox" value="in_stock"
                                class="rounded border-sage-300 text-sage-700 focus:ring-sage-500" />
                            In stock
                        </label>
                        <label class="mt-2 flex items-center gap-2 text-sm text-sage-700">
                            <input v-model="availability" type="checkbox" value="low_stock"
                                class="rounded border-sage-300 text-sage-700 focus:ring-sage-500" />
                            Low stock
                        </label>
                    </fieldset>

                    <button type="button"
                        class="mt-6 w-full rounded-full bg-sage-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-sage-800"
                        @click="applyFilters">
                        Apply filters
                    </button>
                </aside>

                <section>
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-display text-2xl font-semibold text-sage-900">
                            {{ heading }}
                        </h3>
                        <label class="flex items-center gap-2 text-sm text-sage-700">
                            Sort:
                            <select v-model="sort"
                                class="rounded-full border border-sage-300 bg-white px-3 py-2 text-sage-900 outline-none focus:border-sage-600"
                                @change="applyFilters">
                                <option value="featured">Featured</option>
                                <option value="price_low">
                                    Price: low to high
                                </option>
                                <option value="price_high">
                                    Price: high to low
                                </option>
                            </select>
                        </label>
                    </div>

                    <div v-if="products.data.length === 0"
                        class="rounded-xl border border-dashed border-sage-300 bg-white p-10 text-center text-sage-700">
                        <template v-if="search">
                            No products matched "{{ search }}". Try a different
                            search or
                            <button type="button" class="font-medium text-sage-700 underline" @click="clearSearch">
                                clear it</button>.
                        </template>
                        <template v-else>
                            No products match these filters. Adjust them or
                            <button type="button" class="font-medium text-sage-700 underline" @click="resetFilters">
                                reset filters</button>.
                        </template>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
                        <ProductCard v-for="product in products.data" :key="product.id" :product="product" />
                    </div>

                    <Pagination :paginator="products" />
                </section>
            </div>
        </div>
    </div>
</template>
