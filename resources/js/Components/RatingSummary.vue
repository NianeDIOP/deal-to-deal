<script setup>
import { computed } from 'vue';
import Stars from './Stars.vue';

// Moyenne et répartition des notes (maquette AO04).
const props = defineProps({ rating: { type: Number, default: null }, count: { type: Number, required: true }, distribution: { type: Array, required: true } });
const average = computed(() => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1 }).format(props.rating || 0));
const share = (n) => (props.count ? Math.round((n / props.count) * 100) : 0);
</script>

<template>
    <div class="flex flex-wrap items-center gap-x-10 gap-y-4">
        <div>
            <p class="text-4xl font-extrabold">{{ average }} <span class="text-base font-semibold text-muted">/ 5</span></p>
            <Stars :rating="rating" :size="18" :show-value="false" />
            <p class="mt-1 text-xs text-muted">{{ count }} avis vérifié{{ count > 1 ? 's' : '' }}</p>
        </div>
        <ul class="min-w-56 flex-1 space-y-1.5 sm:max-w-sm">
            <li v-for="d in distribution" :key="d.stars" class="flex items-center gap-2 text-xs">
                <span class="w-7 shrink-0 font-semibold">{{ d.stars }} ★</span>
                <span class="h-2 flex-1 overflow-hidden rounded-full bg-line/70"><span class="block h-full rounded-full bg-gold-500" :style="{ width: `${share(d.count)}%` }" /></span>
                <span class="w-9 shrink-0 text-right text-muted">{{ share(d.count) }} %</span>
            </li>
        </ul>
    </div>
</template>
