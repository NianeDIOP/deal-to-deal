<script setup>
import { usePage } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import Icon from './Icon.vue';

const page = usePage();
const visible = ref(true);
watch(() => page.props.flash, () => { visible.value = true; }, { deep: true });
</script>

<template>
    <div v-if="visible && (page.props.flash?.success || page.props.flash?.error)" class="mx-auto mb-4 max-w-7xl px-4">
        <div class="flex items-start gap-3 rounded-lg border px-4 py-3 text-sm font-medium"
            :class="page.props.flash.error ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800'" role="status">
            <Icon :name="page.props.flash.error ? 'alert' : 'check'" class="mt-0.5 shrink-0" />
            <p class="flex-1">{{ page.props.flash.error || page.props.flash.success }}</p>
            <button type="button" class="opacity-60 hover:opacity-100" aria-label="Fermer" @click="visible = false"><Icon name="x" :size="16" /></button>
        </div>
    </div>
</template>
