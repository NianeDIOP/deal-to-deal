<script setup>
import { computed } from 'vue';
import { statusTones } from '@/utils';

const props = defineProps({ status: String, label: String });

const classes = {
    amber: 'bg-amber-50 text-amber-800 ring-amber-200',
    blue: 'bg-blue-50 text-blue-800 ring-blue-200',
    indigo: 'bg-indigo-50 text-indigo-800 ring-indigo-200',
    green: 'bg-emerald-50 text-emerald-800 ring-emerald-200',
    red: 'bg-red-50 text-red-700 ring-red-200',
    gray: 'bg-gray-100 text-gray-700 ring-gray-200',
};
const tone = computed(() => classes[statusTones[props.status] || 'gray']);
</script>

<template>
    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset" :class="tone">{{ label }}</span>
</template>
