<script setup>
import Icon from '@/Components/Icon.vue';
import { chip } from '@/Components/colors';

// Titre de section avec sa pastille d'icône.
defineProps({ icon: { type: String, default: 'chart' }, color: { type: String, default: 'navy' } });
</script>

<template>
    <h2 class="flex items-center gap-2.5 text-[15px] font-extrabold leading-tight text-ink">
        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg" :class="chip(color)"><Icon :name="icon" :size="16" /></span>
        <span class="min-w-0"><slot /></span>
    </h2>
</template>
