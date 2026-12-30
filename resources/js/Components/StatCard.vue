<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import { chip } from '@/Components/colors';

// Carte chiffre : pastille d'icône + libellé, grande valeur, ligne d'aide.
defineProps({
    label: String,
    value: [String, Number],
    hint: String,
    icon: { type: String, default: 'chart' },
    color: { type: String, default: 'blue' },
    href: String,
    tone: { type: String, default: '' }, // '', 'warn', 'danger', 'good' : couleur de la ligne d'aide
    valueClass: { type: String, default: '' },
});
const tones = { warn: 'font-bold text-amber-700', danger: 'font-bold text-red-700', good: 'font-bold text-emerald-700' };
</script>

<template>
    <component :is="href ? Link : 'div'" :href="href" class="card block p-4 text-ink transition" :class="href && 'hover:-translate-y-0.5 hover:border-navy-100 hover:text-ink hover:shadow-md'">
        <p class="flex items-center gap-2.5 text-[13px] font-semibold text-ink">
            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg" :class="chip(color)"><Icon :name="icon" :size="16" /></span>
            <span class="min-w-0 leading-tight">{{ label }}</span>
            <Icon v-if="href" name="chevron" :size="14" class="ml-auto shrink-0 text-muted" />
        </p>
        <p class="mt-2.5 text-lg font-extrabold leading-tight tracking-tight break-words sm:text-[22px]" :class="valueClass || 'text-ink'"><slot name="value">{{ value }}</slot></p>
        <p v-if="hint || $slots.default" class="mt-0.5 text-xs" :class="tones[tone] || 'text-muted'"><slot>{{ hint }}</slot></p>
    </component>
</template>
