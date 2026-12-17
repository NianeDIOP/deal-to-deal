<script setup>
import { computed } from 'vue';

// Note en étoiles, remplies au dixième près : 4,8 ★★★★★ (12)
const props = defineProps({
    rating: { type: Number, default: null },
    count: { type: Number, default: null },
    size: { type: Number, default: 13 },
    showValue: { type: Boolean, default: true },
});
const value = computed(() => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(props.rating || 0));
const star = 'M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2 2 9.3l6.9-1z';
</script>

<template>
    <span v-if="rating" class="inline-flex items-center gap-1 whitespace-nowrap text-xs" role="img" :aria-label="`Note : ${value} sur 5${count !== null ? `, ${count} avis` : ''}`">
        <strong v-if="showValue">{{ value }}</strong>
        <span class="relative inline-block" :style="{ width: `${size * 5}px`, height: `${size}px` }" aria-hidden="true">
            <span v-for="layer in ['vide', 'plein']" :key="layer" class="absolute inset-y-0 left-0 flex overflow-hidden" :class="layer === 'vide' ? 'text-line' : 'text-gold-500'" :style="{ width: layer === 'vide' ? '100%' : `${(rating / 5) * 100}%` }">
                <svg v-for="i in 5" :key="i" :width="size" :height="size" viewBox="0 0 24 24" fill="currentColor" class="shrink-0"><path :d="star" /></svg>
            </span>
        </span>
        <span v-if="count !== null" class="text-navy-600">({{ count }})</span>
    </span>
</template>
