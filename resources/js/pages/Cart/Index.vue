<script setup lang="ts">
import ShopLayout from '@/layouts/ShopLayout.vue';
import { toast } from '@/lib/alerts';
import { formatPrice } from '@/lib/format';
import {
    destroy as removeDiscountRoute,
    store as applyDiscountRoute,
} from '@/routes/cart/discount';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineOptions({ layout: ShopLayout });

type Line = {
    id: number;
    name: string;
    slug: string;
    image: string | null;
    price: number;
    quantity: number;
    stock: number;
    subtotal: number;
    available: boolean;
    adjusted?: boolean;
};

type Discount = { code: string; type: 'percentage' | 'fixed'; value: number };

const props = defineProps<{
    items: Line[];
    subtotal: number;
    total: number;
    discount: Discount | null;
    discountCode: string | null;
    discountError: string | null;
}>();

const only = [
    'items',
    'subtotal',
    'total',
    'discount',
    'discountCode',
    'discountError',
    'cartCount',
    'cartQuantities',
    'shopFlash',
];

// A local copy so the screen can change instantly, before the server answers
const lines = ref<Line[]>(props.items.map((i) => ({ ...i })));
const subtotal = computed(() =>
    lines.value.reduce((sum, line) => sum + line.subtotal, 0),
);
const discountAmount = computed(() => {
    if (!props.discount) return 0;

    const amount =
        props.discount.type === 'percentage'
            ? Math.round(
                  ((subtotal.value * props.discount.value) / 100) * 100,
              ) / 100
            : props.discount.value;

    return Math.min(subtotal.value, amount);
});
const total = computed(
    () => Math.round((subtotal.value - discountAmount.value) * 100) / 100,
);
const page = usePage();
const user = computed(() => (page.props.auth as any)?.user);
const hasUnavailable = computed(() => lines.value.some((l) => !l.available));
const discountForm = useForm({ code: props.discountCode ?? '' });

const applyDiscount = () => {
    discountForm.post(applyDiscountRoute.url(), { preserveScroll: true });
};

const removeDiscount = () => {
    router.delete(removeDiscountRoute.url(), {
        preserveScroll: true,
        onSuccess: () => discountForm.reset(),
    });
};

const saveForLater = (line: Line) => {
    router.put(
        `/wishlist/${line.id}`,
        { saved: true },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['wishlistIds', 'shopFlash'],
            onSuccess: () => removeItem(line.id),
        },
    );
};

const timers = new Map<number, ReturnType<typeof setTimeout>>();
const jobs: { key: string; run: (done: () => void) => void }[] = [];
let running = false;
const syncing = ref(false);

const refreshSyncing = () => {
    syncing.value = timers.size > 0 || running || jobs.length > 0;
};

// Requests go out one at a time so none cancels another
const pump = () => {
    if (running) return;

    const job = jobs.shift();

    if (!job) {
        // Everything is sent: take the server's numbers (it may have capped a quantity)
        if (timers.size === 0) lines.value = props.items.map((i) => ({ ...i }));
        refreshSyncing();

        return;
    }

    running = true;
    refreshSyncing();

    job.run(() => {
        running = false;
        pump();
    });
};

const enqueue = (key: string, run: (done: () => void) => void) => {
    const index = jobs.findIndex((j) => j.key === key);
    if (index !== -1) jobs.splice(index, 1);

    jobs.push({ key, run });
    pump();
};

const setQty = (line: Line, value: number) => {
    const wanted = Number.isFinite(value) ? Math.floor(value) : 1;
    const qty = Math.max(1, Math.min(line.stock, wanted));

    line.quantity = qty;
    line.adjusted = false;
    line.subtotal = Math.round(line.price * qty * 100) / 100;

    clearTimeout(timers.get(line.id));
    timers.set(
        line.id,
        setTimeout(() => {
            timers.delete(line.id);
            enqueue(`qty:${line.id}`, (done) =>
                router.patch(
                    `/cart/${line.id}`,
                    { quantity: qty },
                    {
                        preserveScroll: true,
                        preserveState: true,
                        only,
                        onFinish: done,
                    },
                ),
            );
        }, 350),
    );

    refreshSyncing();
};

const onTyped = (line: Line, event: Event) => {
    const el = event.target as HTMLInputElement;
    const wanted = Number(el.value);

    if (wanted > line.stock) {
        toast.fire({ icon: 'info', title: `Only ${line.stock} available` });
    }

    setQty(line, wanted);
    el.value = String(line.quantity);
};

const removeItem = (id: number) => {
    clearTimeout(timers.get(id));
    timers.delete(id);

    const queued = jobs.findIndex((j) => j.key === `qty:${id}`);
    if (queued !== -1) jobs.splice(queued, 1);

    lines.value = lines.value.filter((l) => l.id !== id);

    enqueue(`del:${id}`, (done) =>
        router.delete(`/cart/${id}`, {
            preserveScroll: true,
            preserveState: true,
            only,
            onFinish: done,
        }),
    );
};

const checkout = () => {
    router.visit('/checkout');
};
</script>

<template>
    <Head title="Your cart" />

    <div class="mx-auto max-w-5xl px-4 py-8">
        <h1 class="mb-6 font-display text-3xl font-semibold text-sage-900">
            Your cart
        </h1>

        <div
            v-if="lines.length === 0"
            class="rounded-xl border border-dashed border-sage-300 bg-white p-12 text-center"
        >
            <p class="text-sage-800">Your cart is empty.</p>
            <Link
                href="/shop"
                class="mt-4 inline-block rounded-full bg-sage-600 px-6 py-2.5 font-medium text-white hover:bg-sage-700"
            >
                Start shopping
            </Link>
        </div>

        <div v-else class="grid gap-8 lg:grid-cols-3">
            <div class="space-y-3 lg:col-span-2">
                <div
                    v-for="line in lines"
                    :key="line.id"
                    class="flex gap-4 rounded-xl border p-3 sm:p-4"
                    :class="
                        line.available
                            ? 'border-sage-200 bg-white'
                            : 'border-red-200 bg-red-50/40'
                    "
                >
                    <Link
                        :href="`/shop/${line.slug}`"
                        class="h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-sage-50 sm:h-24 sm:w-24"
                        :class="line.available ? '' : 'opacity-50 grayscale'"
                    >
                        <img
                            v-if="line.image"
                            :src="line.image"
                            :alt="line.name"
                            class="h-full w-full object-cover"
                        />
                    </Link>

                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <Link
                                :href="`/shop/${line.slug}`"
                                class="font-display leading-snug font-semibold text-sage-900 hover:text-sage-600"
                            >
                                {{ line.name }}
                            </Link>
                            <button
                                class="shrink-0 text-xs text-sage-600 underline hover:text-red-600"
                                @click="removeItem(line.id)"
                            >
                                Remove
                            </button>
                        </div>

                        <template v-if="line.available">
                            <p class="text-sm text-sage-700">
                                {{ formatPrice(line.price) }} each
                            </p>
                            <p
                                v-if="line.adjusted"
                                class="mt-1 text-xs text-amber-700"
                            >
                                Quantity reduced to {{ line.quantity }} because
                                stock changed.
                            </p>

                            <div
                                class="mt-auto flex items-center justify-between pt-3"
                            >
                                <div
                                    class="flex items-center rounded-full border border-sage-300"
                                >
                                    <button
                                        class="h-8 w-8 rounded-full text-lg text-sage-800 hover:bg-sage-100 disabled:cursor-not-allowed disabled:text-sage-300 disabled:hover:bg-transparent"
                                        aria-label="Decrease quantity"
                                        :disabled="line.quantity <= 1"
                                        @click="setQty(line, line.quantity - 1)"
                                    >
                                        −
                                    </button>
                                    <input
                                        type="number"
                                        min="1"
                                        :max="line.stock"
                                        :value="line.quantity"
                                        aria-label="Quantity"
                                        class="w-10 [appearance:textfield] border-0 bg-transparent p-0 text-center text-sm font-medium focus:outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                        @change="onTyped(line, $event)"
                                    />
                                    <button
                                        class="h-8 w-8 rounded-full text-lg text-sage-800 hover:bg-sage-100 disabled:cursor-not-allowed disabled:text-sage-300 disabled:hover:bg-transparent"
                                        aria-label="Increase quantity"
                                        :disabled="line.quantity >= line.stock"
                                        @click="setQty(line, line.quantity + 1)"
                                    >
                                        +
                                    </button>
                                </div>
                                <span
                                    class="font-display text-lg font-semibold text-sage-800"
                                    >{{ formatPrice(line.subtotal) }}</span
                                >
                            </div>
                        </template>

                        <template v-else>
                            <p class="mt-1 text-sm font-medium text-red-700">
                                No longer available
                            </p>
                            <div class="mt-auto pt-3">
                                <button
                                    v-if="user"
                                    class="rounded-full border border-sage-300 px-4 py-1.5 text-sm text-sage-800 hover:bg-sage-100"
                                    @click="saveForLater(line)"
                                >
                                    Save for later
                                </button>
                                <p v-else class="text-xs text-sage-700">
                                    Log in to save it for later.
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <aside
                class="h-fit rounded-xl border border-sage-200 bg-white p-5 lg:sticky lg:top-24"
            >
                <h2 class="font-display text-xl font-semibold text-sage-900">
                    Order summary
                </h2>

                <form class="mt-4 space-y-2" @submit.prevent="applyDiscount">
                    <label
                        for="discount-code"
                        class="block text-sm font-medium text-sage-900"
                        >Discount code</label
                    >
                    <div class="flex gap-2">
                        <input
                            id="discount-code"
                            v-model="discountForm.code"
                            type="text"
                            autocomplete="off"
                            class="min-w-0 flex-1 rounded-lg border border-sage-300 bg-white px-3 py-2 text-sm outline-none focus:border-sage-600 focus:ring-2 focus:ring-sage-200"
                            placeholder="Enter code"
                        />
                        <button
                            type="submit"
                            class="rounded-lg bg-sage-100 px-4 py-2 text-sm font-medium text-sage-900 hover:bg-sage-200 disabled:opacity-60"
                            :disabled="
                                discountForm.processing ||
                                !discountForm.code.trim()
                            "
                        >
                            {{
                                discountForm.processing ? 'Applying…' : 'Apply'
                            }}
                        </button>
                    </div>
                    <p
                        v-if="discountForm.errors.code"
                        class="text-sm text-red-600"
                    >
                        {{ discountForm.errors.code }}
                    </p>
                    <p v-if="discountError" class="text-sm text-red-600">
                        {{ discountError }}
                    </p>
                    <div
                        v-if="discount"
                        class="flex items-center justify-between gap-2 text-sm text-green-700"
                    >
                        <span>Code {{ discount.code }} applied</span>
                        <button
                            type="button"
                            class="underline"
                            @click="removeDiscount"
                        >
                            Remove
                        </button>
                    </div>
                    <button
                        v-else-if="discountCode"
                        type="button"
                        class="text-sm text-sage-700 underline"
                        @click="removeDiscount"
                    >
                        Remove unavailable code
                    </button>
                </form>

                <div class="mt-4 flex justify-between text-sm text-sage-800">
                    <span>Subtotal</span>
                    <span>{{ formatPrice(subtotal) }}</span>
                </div>
                <div
                    v-if="discount"
                    class="mt-2 flex justify-between text-sm text-green-700"
                >
                    <span>Discount</span>
                    <span>−{{ formatPrice(discountAmount) }}</span>
                </div>
                <div class="mt-2 flex justify-between text-sm text-sage-800">
                    <span>Delivery</span>
                    <span>Calculated at checkout</span>
                </div>

                <div
                    class="mt-4 flex justify-between border-t border-sage-200 pt-4 font-display text-xl font-semibold text-sage-900"
                >
                    <span>Items total</span>
                    <span>{{ formatPrice(total) }}</span>
                </div>

                <button
                    class="mt-5 block w-full rounded-full bg-sage-600 px-6 py-3 text-center font-medium text-white transition hover:bg-sage-700 disabled:cursor-not-allowed disabled:opacity-70"
                    :disabled="syncing || hasUnavailable"
                    @click="checkout"
                >
                    {{ syncing ? 'Updating cart…' : 'Checkout' }}
                </button>
                <p
                    v-if="hasUnavailable"
                    class="mt-2 text-center text-xs text-red-700"
                >
                    Remove or save the unavailable items to continue.
                </p>
                <p class="mt-3 text-center text-xs text-sage-700">
                    Pay with cash on delivery
                </p>
                <Link
                    href="/shop"
                    class="mt-4 block text-center text-sm text-sage-700 underline"
                    >Continue shopping
                </Link>
            </aside>
        </div>
    </div>
</template>
