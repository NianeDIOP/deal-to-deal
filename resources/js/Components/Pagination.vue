<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({ links: { type: Array, default: () => [] } });

const label = (text) => text.replace('&laquo; Previous', '‹').replace('Next &raquo;', '›').replace('pagination.previous', '‹').replace('pagination.next', '›');
</script>

<template>
    <nav v-if="links.length > 3" class="mt-6 flex flex-wrap items-center justify-center gap-1" aria-label="Pagination">
        <template v-for="(link, i) in links" :key="i">
            <span v-if="!link.url" class="rounded-lg px-3 py-1.5 text-sm text-muted" v-html="label(link.label)" />
            <Link v-else :href="link.url" preserve-scroll class="rounded-lg px-3 py-1.5 text-sm font-semibold"
                :class="link.active ? 'bg-navy-900 text-white hover:text-white' : 'bg-white text-ink border border-line hover:bg-navy-50'" v-html="label(link.label)" />
        </template>
    </nav>
</template>
