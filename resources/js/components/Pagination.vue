<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types';

defineProps<{
    links: PaginationLink[];
}>();
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="mt-8 flex flex-wrap items-center justify-center gap-1"
        aria-label="Pagination"
    >
        <template v-for="link in links" :key="link.label">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                :class="
                    link.active
                        ? 'bg-indigo-600 text-white'
                        : 'text-slate-600 hover:bg-slate-200'
                "
                v-html="link.label"
            />
            <span
                v-else
                class="rounded-lg px-3 py-1.5 text-sm text-slate-300"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
