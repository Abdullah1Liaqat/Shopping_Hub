<script setup lang="ts">
import { useFlashToasts } from '@/composables/useFlashToasts';
import ProductController from '@/actions/App/Http/Controllers/ProductController';
import { formatPrice } from '@/lib/format';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, Heart, Search, ShoppingCart } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

defineOptions({ inheritAttrs: false });

const page = usePage();
useFlashToasts();

const cartCount = computed(() => (page.props.cartCount as number) ?? 0);
const wishCount = computed(
    () => ((page.props.wishlistIds as number[]) ?? []).length,
);
const user = computed(() => (page.props.auth as any)?.user);
const signupCoupon = computed(
    () =>
        page.props.signupCoupon as {
            code: string;
            minimumSubtotal: number;
            expiresAt: string | null;
        } | null,
);
const isAdmin = computed(() => !!page.props.isAdmin);
const firstName = computed(() => String(user.value?.name ?? '').split(' ')[0]);
const year = new Date().getFullYear();
const searchInput = ref(String(page.props.search ?? ''));
const offers = computed(
    () =>
        (page.props.offers as {
            code: string;
            type: 'percentage' | 'fixed';
            value: number | string;
            minimum_subtotal: number | string;
        }[]) ?? [],
);
const activeOffer = computed(() => offers.value[0] ?? null);
const promotion = computed(() => {
    if (activeOffer.value) {
        const value =
            activeOffer.value.type === 'percentage'
                ? `${Number(activeOffer.value.value)}% off`
                : `${formatPrice(Number(activeOffer.value.value))} off`;

        return `${value} orders over ${formatPrice(Number(activeOffer.value.minimum_subtotal))} with code ${activeOffer.value.code}`;
    }

    if (signupCoupon.value) {
        return `10% off orders over ${formatPrice(signupCoupon.value.minimumSubtotal)} with code ${signupCoupon.value.code}`;
    }

    return null;
});

const menuOpen = ref(false);
const menuRef = ref<HTMLElement | null>(null);

const closeOnOutsideClick = (event: MouseEvent) => {
    if (menuRef.value && !menuRef.value.contains(event.target as Node)) {
        menuOpen.value = false;
    }
};

const submitSearch = () => {
    const query = new URLSearchParams();
    const search = searchInput.value.trim();
    const category = page.props.activeCategory as string | null | undefined;
    const filters = page.props.filters as
        | {
            minPrice: number;
            maxPrice: number;
            availability: string[];
            sort: 'featured' | 'price_low' | 'price_high';
        }
        | undefined;
    const bounds = page.props.priceBounds as
        | { min: number; max: number }
        | undefined;

    if (category) query.set('category', category);
    if (search) query.set('search', search);
    if (filters && bounds && filters.minPrice > bounds.min) {
        query.set('min_price', String(filters.minPrice));
    }
    if (filters && bounds && filters.maxPrice < bounds.max) {
        query.set('max_price', String(filters.maxPrice));
    }
    for (const value of filters?.availability ?? []) {
        query.append('availability[]', value);
    }
    if (filters && filters.sort !== 'featured') {
        query.set('sort', filters.sort);
    }

    const base = ProductController.index.url();
    const queryString = query.toString();
    router.get(
        queryString ? `${base}?${queryString}` : base,
        {},
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
};

watch(
    () => page.props.search,
    (search) => {
        searchInput.value = String(search ?? '');
    },
);

let stopNavigate: (() => void) | undefined;

onMounted(() => {
    document.addEventListener('click', closeOnOutsideClick);
    stopNavigate = router.on('navigate', () => {
        menuOpen.value = false;
    });
});

onUnmounted(() => {
    document.removeEventListener('click', closeOnOutsideClick);
    stopNavigate?.();
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-ivory font-sans text-ink">
        <div v-if="promotion" class="bg-sage-900 px-4 py-2 text-center text-xs text-sage-50 sm:text-sm">
            {{ promotion.split(' with code ')[0] }} with code
            <strong class="text-brass">{{
                promotion.split(' with code ')[1]
                }}</strong>
        </div>

        <header class="sticky top-0 z-40 border-b border-sage-200 bg-ivory/95 backdrop-blur">
            <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
                <Link href="/shop" class="shrink-0 font-display text-2xl font-semibold tracking-tight text-sage-800">
                    Shopping Hub
                </Link>

                <form
                    class="mx-4 hidden max-w-md min-w-40 flex-1 items-center gap-2 rounded-full border border-sage-300 bg-white px-4 py-2 md:flex"
                    @submit.prevent="submitSearch">
                    <Search class="h-4 w-4 shrink-0 text-sage-500" />
                    <input v-model="searchInput" type="search" aria-label="Search products"
                        placeholder="Search products"
                        class="w-full border-0 bg-transparent text-sm outline-none placeholder:text-sage-500" />
                </form>

                <div class="flex shrink-0 items-center gap-3 text-sm sm:gap-5">
                    <Link href="/offers" class="hidden text-sage-800 hover:text-sage-600 sm:inline">
                        Offers
                    </Link>
                    <Link href="/track" class="hidden text-sage-800 hover:text-sage-600 sm:inline">
                        Track order
                    </Link>
                    <Link href="/wishlist" class="relative text-sage-800 hover:text-sage-600" aria-label="Wishlist">
                        <Heart class="h-5 w-5" />
                        <span v-if="wishCount > 0"
                            class="absolute -top-2 -right-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-brass px-1 text-[10px] font-semibold text-white">
                            {{ wishCount }}
                        </span>
                    </Link>
                    <Link href="/cart" class="relative text-sage-800 hover:text-sage-600" aria-label="Cart">
                        <ShoppingCart class="h-5 w-5" />
                        <span v-if="cartCount > 0"
                            class="absolute -top-2 -right-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-sage-600 px-1 text-[10px] font-semibold text-white">
                            {{ cartCount }}
                        </span>
                    </Link>

                    <div v-if="user" ref="menuRef" class="relative">
                        <button
                            class="flex items-center gap-1 rounded-full border border-sage-300 px-3 py-1.5 hover:bg-sage-100"
                            @click="menuOpen = !menuOpen">
                            {{ firstName }}
                            <ChevronDown class="h-4 w-4" />
                        </button>

                        <div v-if="menuOpen"
                            class="absolute right-0 mt-2 w-48 rounded-lg border border-sage-200 bg-white py-1 shadow-lg">
                            <Link v-if="isAdmin" href="/admin/orders" class="block px-4 py-2 hover:bg-sage-50">
                                Admin Panel
                            </Link>
                            <Link href="/my-orders" class="block px-4 py-2 hover:bg-sage-50">
                                My orders
                            </Link>
                            <Link href="/settings/profile" class="block px-4 py-2 hover:bg-sage-50">
                                Account
                            </Link>
                            <Link href="/logout" method="post" as="button"
                                class="block w-full px-4 py-2 text-left hover:bg-sage-50">
                                Log out
                            </Link>
                        </div>
                    </div>

                    <template v-else>
                        <Link href="/login" class="hidden hover:text-sage-700 sm:inline">
                            Log in
                        </Link>
                        <Link href="/register"
                            class="hidden rounded-full bg-sage-600 px-4 py-1.5 text-white hover:bg-sage-700 sm:inline">
                            Register
                        </Link>
                    </template>
                </div>
            </nav>

            <form class="mx-auto flex max-w-6xl items-center gap-2 px-4 pb-3 md:hidden" @submit.prevent="submitSearch">
                <Search class="h-4 w-4 shrink-0 text-sage-500" />
                <input v-model="searchInput" type="search" aria-label="Search products" placeholder="Search products"
                    class="w-full rounded-full border border-sage-300 bg-white px-4 py-2 text-sm outline-none focus:border-sage-600" />
            </form>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-16 bg-sage-900 text-sage-100">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-3">
                <div>
                    <p class="font-display text-xl font-semibold text-white">
                        My Shop
                    </p>
                    <p class="mt-2 text-sm text-sage-200">
                        Quality products, delivered to your door. Cash on
                        delivery available.
                    </p>
                </div>
                <div class="text-sm">
                    <p class="mb-2 font-semibold text-white">Shop</p>
                    <Link href="/shop" class="block py-0.5 hover:text-white">All products</Link>
                    <Link href="/offers" class="block py-0.5 hover:text-white">Current offers</Link>
                    <Link href="/track" class="block py-0.5 hover:text-white">Track your order</Link>
                    <Link href="/cart" class="block py-0.5 hover:text-white">Your cart</Link>
                </div>
                <div class="text-sm">
                    <p class="mb-2 font-semibold text-white">Contact</p>
                    <p>Phone / WhatsApp: 03157343287</p>
                    <p>Email: bcsf22m520@pucit.edu.pk</p>
                </div>
            </div>
            <div class="border-t border-sage-800 py-4 text-center text-xs text-sage-300">
                © {{ year }} My Shop. All rights reserved.
            </div>
        </footer>
    </div>
</template>
