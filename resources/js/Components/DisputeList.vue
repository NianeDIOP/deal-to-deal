<script setup>
import { Link } from '@inertiajs/vue3';
import StatusBadge from './StatusBadge.vue';
import { fcfa, timeAgo } from '@/utils';

defineProps({ disputes: { type: Array, required: true }, baseUrl: { type: String, required: true }, empty: { type: String, required: true }, showParties: Boolean });
const hours = (iso) => Math.round((new Date(iso) - Date.now()) / 3600000);
</script>

<template>
    <div class="space-y-3">
        <Link v-for="d in disputes" :key="d.id" :href="`${baseUrl}/${d.id}`" class="card flex flex-wrap items-center gap-x-5 gap-y-2 p-4 sm:flex-nowrap text-ink hover:text-ink hover:shadow-md">
            <span class="min-w-48 flex-1 sm:min-w-0"><span class="block font-bold">{{ d.reason_label }}</span><span class="block text-xs text-muted">{{ d.reference }} · {{ d.order.reference }} · {{ timeAgo(d.created_at) }}</span><span class="line-clamp-1 text-xs">{{ d.order.first_item }}</span></span>
            <span v-if="showParties" class="min-w-40 text-xs sm:w-40"><span class="block font-semibold">{{ d.buyer }}</span><span class="text-muted">contre {{ d.shop }}</span></span>
            <span class="whitespace-nowrap font-extrabold">{{ fcfa(d.amount) }}</span>
            <span class="flex flex-col items-start gap-1 sm:w-40 sm:items-end"><StatusBadge :status="d.status" :label="d.status_label" /><span v-if="d.is_open" class="text-xs font-semibold" :class="d.is_late ? 'text-red-700' : 'text-muted'">{{ d.is_late ? `dépassé de ${-hours(d.deadline_at)} h` : `${hours(d.deadline_at)} h restantes` }}</span><span v-else-if="d.decision_label" class="text-xs text-muted">{{ d.decision_label }}</span></span>
        </Link>
        <p v-if="!disputes.length" class="card p-10 text-center text-sm text-muted">{{ empty }}</p>
    </div>
</template>
