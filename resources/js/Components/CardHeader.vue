<script setup>
import Icon from '@/Components/Icon.vue';
import { chip } from '@/Components/colors';

// En-tête de carte : pastille d'icône, titre, texte d'aide, et à droite un lien ou des boutons.
defineProps({ title: String, subtitle: String, icon: String, color: { type: String, default: 'navy' } });
</script>

<template>
    <div class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 sm:px-5">
        <span v-if="icon" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg" :class="chip(color)"><Icon :name="icon" :size="16" /></span>
        <div class="min-w-0 flex-1">
            <h2 class="text-[15px] font-extrabold leading-tight text-ink">{{ title }}</h2>
            <p v-if="subtitle" class="mt-0.5 text-xs text-muted">{{ subtitle }}</p>
        </div>
        <div v-if="$slots.default" class="flex shrink-0 flex-wrap items-center gap-2"><slot /></div>
    </div>
</template>
