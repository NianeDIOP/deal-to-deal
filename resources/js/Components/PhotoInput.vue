<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import Icon from './Icon.vue';

// Choix de photos avec aperçu. Sur téléphone, ouvre l'appareil photo ou la galerie.
const model = defineModel({ type: Array, required: true });
const props = defineProps({ max: { type: Number, default: 4 }, errors: { type: Object, default: () => ({}) } });

const previews = ref([]);
watch(model, (files) => {
    previews.value.forEach(URL.revokeObjectURL);
    previews.value = files.map((f) => URL.createObjectURL(f));
}, { immediate: true });
onUnmounted(() => previews.value.forEach(URL.revokeObjectURL));

const error = computed(() => Object.entries(props.errors).find(([k]) => k.startsWith('photos'))?.[1]);
function add(event) {
    model.value = [...model.value, ...event.target.files].slice(0, props.max);
    event.target.value = '';
}
</script>

<template>
    <div>
        <div class="flex flex-wrap gap-2">
            <div v-for="(src, i) in previews" :key="src" class="relative h-20 w-20">
                <img :src="src" alt="" class="h-full w-full rounded-lg border border-line object-cover" />
                <button type="button" class="absolute -right-2 -top-2 grid h-6 w-6 place-items-center rounded-full bg-ink text-white" :aria-label="`Retirer la photo ${i + 1}`" @click="model = model.filter((_, n) => n !== i)"><Icon name="x" :size="13" /></button>
            </div>
            <label v-if="model.length < max" class="grid h-20 w-20 cursor-pointer place-items-center rounded-lg border-2 border-dashed border-line text-center text-[11px] font-semibold text-muted focus-within:border-navy-600 hover:border-navy-600">
                <span><Icon name="camera" :size="22" class="mx-auto" /> Photo</span>
                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="add" />
            </label>
        </div>
        <p v-if="error" class="error">{{ error }}</p>
    </div>
</template>
