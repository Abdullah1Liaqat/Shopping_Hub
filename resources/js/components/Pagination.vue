<script setup lang="ts">
import type { Paginated } from '@/types/pagination';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{ paginator: Paginated<unknown> }>();

// How many page numbers to show on each side of the current page
const SIBLINGS = 1;

const range = (from: number, to: number) => Array.from({ length: to - from + 1 }, (_, i) => from + i);

// Build the link for any page from the paginator's first-page URL (keeps filters like ?category=...)
const urlFor = (page: number) => {
    const url = new URL(props.paginator.first_page_url);
    url.searchParams.set('page', String(page));

    return url.pathname + url.search;
};

const items = computed<(number | '…')[]>(() => {
    const current = props.paginator.current_page;
    const last = props.paginator.last_page;
    const block = SIBLINGS * 2 + 3;

    // Few pages: show them all
    if (last <= block + 2) {
        return range(1, last);
    }

    // Near the start: 1 2 3 4 5 … last
    if (current <= block - 1) {
        return [...range(1, block), '…', last];
    }

    // Near the end: 1 … last-4 … last
    if (current >= last - (block - 2)) {
        return [1, '…', ...range(last - block + 1, last)];
    }

    // In the middle: 1 … current-1 current current+1 … last
    return [1, '…', ...range(current - SIBLINGS, current + SIBLINGS), '…', last];
});
</script>

<template>
    <nav v-if="paginator.last_page > 1" class="mt-10 flex flex-wrap items-center justify-center gap-1.5 text-sm">
        <Link v-if="paginator.current_page > 1" :href="urlFor(paginator.current_page - 1)"
            class="rounded-full border border-sage-300 px-4 py-1.5 text-sage-800 transition hover:bg-sage-100">
            ‹ Prev
        </Link>
        <span v-else class="rounded-full border border-sage-100 px-4 py-1.5 text-sage-300">‹ Prev</span>

        <template v-for="(item, i) in items" :key="i">
            <span v-if="item === '…'" class="px-1 text-sage-400">…</span>
            <Link v-else :href="urlFor(item)" class="min-w-9 rounded-full border px-3 py-1.5 text-center transition"
                :class="item === paginator.current_page ? 'border-sage-600 bg-sage-600 text-white' : 'border-sage-300 text-sage-800 hover:bg-sage-100'">
                {{ item }}
            </Link>
        </template>

        <Link v-if="paginator.current_page < paginator.last_page" :href="urlFor(paginator.current_page + 1)"
            class="rounded-full border border-sage-300 px-4 py-1.5 text-sage-800 transition hover:bg-sage-100">
            Next ›
        </Link>
        <span v-else class="rounded-full border border-sage-100 px-4 py-1.5 text-sage-300">Next ›</span>
    </nav>
</template>