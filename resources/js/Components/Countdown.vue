<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';

// Compte à rebours heures / minutes / secondes (et jours au-delà de 24 h).
const props = defineProps({ until: { type: String, required: true } });
const now = ref(Date.now());
let timer;
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 1000)));
onUnmounted(() => clearInterval(timer));

const parts = computed(() => {
    const s = Math.max(0, Math.floor((new Date(props.until) - now.value) / 1000));
    const pad = (n) => String(n).padStart(2, '0');
    const days = Math.floor(s / 86400);
    const time = [pad(Math.floor((s % 86400) / 3600)), pad(Math.floor((s % 3600) / 60)), pad(s % 60)];
    return days ? [`${days} j`, ...time] : time;
});
</script>

<template>
    <span class="flex gap-1" role="timer"><span v-for="(p, i) in parts" :key="i" class="rounded bg-ink px-1.5 py-0.5 text-xs font-extrabold tabular-nums text-white">{{ p }}</span></span>
</template>
