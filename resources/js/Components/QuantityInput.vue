<script setup>
import Icon from './Icon.vue';
const model = defineModel({ type: Number, required: true });
const props = defineProps({ min: { type: Number, default: 1 }, max: { type: Number, default: 1000000 }, step: { type: Number, default: 1 } });
const emit = defineEmits(['commit']);

function change(delta) {
    model.value = Math.min(props.max, Math.max(props.min, (model.value || 0) + delta));
    emit('commit');
}
</script>

<template>
    <div class="inline-flex items-center rounded-lg border border-line bg-white">
        <button type="button" class="grid h-9 w-9 place-items-center text-navy-900 disabled:opacity-40" :disabled="model <= min" aria-label="Moins" @click="change(-step)"><Icon name="minus" :size="16" /></button>
        <input v-model.number="model" type="number" :min="min" :max="max" class="h-9 w-20 border-x border-line text-center text-sm font-semibold focus:outline-none [appearance:textfield]" aria-label="Quantité" @change="emit('commit')" />
        <button type="button" class="grid h-9 w-9 place-items-center text-navy-900 disabled:opacity-40" :disabled="model >= max" aria-label="Plus" @click="change(step)"><Icon name="plus" :size="16" /></button>
    </div>
</template>
