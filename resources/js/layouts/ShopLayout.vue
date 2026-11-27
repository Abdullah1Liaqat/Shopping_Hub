<script setup lang="ts">
import { useFlashToasts } from '@/composables/useFlashToasts';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, ShoppingBag } from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const page = usePage();
useFlashToasts();

const cartCount = computed(() => (page.props.cartCount as number) ?? 0);
const user = computed(() => (page.props.auth as any)?.user);
const isAdmin = computed(() => !!page.props.isAdmin);
const firstName = computed(() => String(user.value?.name ?? '').split(' ')[0]);
const year = new Date().getFullYear();

const menuOpen = ref(false);
const menuRef = ref<HTMLElement | null>(null);

const closeOnOutsideClick = (event: MouseEvent) => {
    if (menuRef.value && !menuRef.value.contains(event.target as Node)) {
        menuOpen.value = false;
    }
};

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
        <header class="sticky top-0 z-40 border-b border-sage-200 bg-ivory/95 backdrop-blur">
            <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4">
                <Link href="/shop" class="font-display text-2xl font-semibold tracking-tight text-sage-800">My Shop
                </Link>

                <div class="flex items-center gap-5 text-sm">
                    <Link href="/track" class="hidden hover:text-sage-700 sm:inline">Track order</Link>

                    <Link href="/cart" class="relative hover:text-sage-700" aria-label="Cart">
                        <ShoppingBag class="h-5 w-5" />
                        <span v-if="cartCount > 0"
                            class="absolute -right-2 -top-2 flex h-4 min-w-4 items-center justify-center rounded-full bg-sage-600 px-1 text-[10px] font-semibold text-white">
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
                            <Link href="/my-orders" class="block px-4 py-2 hover:bg-sage-50">My orders</Link>
                            <Link href="/settings/profile" class="block px-4 py-2 hover:bg-sage-50">Account</Link>
                            <Link v-if="isAdmin" href="/admin/orders" class="block px-4 py-2 hover:bg-sage-50">Admin
                                panel</Link>
                            <Link href="/logout" method="post" as="button"
                                class="block w-full px-4 py-2 text-left hover:bg-sage-50">
                                Log out
                            </Link>
                        </div>
                    </div>

                    <template v-else>
                        <Link href="/login" class="hover:text-sage-700">Log in</Link>
                        <Link href="/register"
                            class="rounded-full bg-sage-600 px-4 py-1.5 text-white hover:bg-sage-700">Register</Link>
                    </template>
                </div>
            </nav>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-16 bg-sage-900 text-sage-100">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-3">
                <div>
                    <p class="font-display text-xl font-semibold text-white">My Shop</p>
                    <p class="mt-2 text-sm text-sage-200">Quality products, delivered to your door. Cash on delivery
                        available.
                    </p>
                </div>
                <div class="text-sm">
                    <p class="mb-2 font-semibold text-white">Shop</p>
                    <Link href="/shop" class="block py-0.5 hover:text-white">All products</Link>
                    <Link href="/track" class="block py-0.5 hover:text-white">Track your order</Link>
                    <Link href="/cart" class="block py-0.5 hover:text-white">Your cart</Link>
                </div>
                <div class="text-sm">
                    <p class="mb-2 font-semibold text-white">Contact</p>
                    <p>Phone / WhatsApp: add your number</p>
                    <p>Email: add your store email</p>
                </div>
            </div>
            <div class="border-t border-sage-800 py-4 text-center text-xs text-sage-300">© {{ year }} My Shop. All
                rights
                reserved.</div>
        </footer>
    </div>
</template>