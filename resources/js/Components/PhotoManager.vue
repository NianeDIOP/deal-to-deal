<script setup>
import { computed, ref } from 'vue';
import Icon from '@/Components/Icon.vue';
import ProductImage from '@/Components/ProductImage.vue';
import PhotoViewer from '@/Components/PhotoViewer.vue';

/*
 * Photos d'un produit dans un formulaire Inertia (champs form.keep, form.photos, form.photos_sent) :
 * celles déjà en ligne (gardées) puis les nouvelles, 6 au maximum. La première est la photo principale.
 */
const props = defineProps({ form: Object, photos: { type: Array, default: () => [] }, icon: String, title: String });
const MAX = 6;
const form = props.form;

const existing = computed(() => props.photos.filter((p) => form.keep.includes(p.path)).sort((a, b) => form.keep.indexOf(a.path) - form.keep.indexOf(b.path)));
const previews = ref([]);
const all = computed(() => [...existing.value.map((p) => p.url), ...previews.value]);
const room = computed(() => MAX - form.keep.length - form.photos.length);
const error = ref('');

function add(e) {
    error.value = '';
    const files = [...e.target.files];
    if (files.length > room.value) error.value = `Six photos au maximum : ${files.length - room.value} n'ont pas été ajoutées.`;
    files.slice(0, Math.max(0, room.value)).forEach((f) => {
        form.photos.push(f);
        previews.value.push(URL.createObjectURL(f));
    });
    e.target.value = '';
}
function remove(k) {
    if (k < existing.value.length) form.keep = form.keep.filter((p) => p !== existing.value[k].path);
    else {
        const j = k - existing.value.length;
        URL.revokeObjectURL(previews.value[j]);
        form.photos.splice(j, 1);
        previews.value.splice(j, 1);
    }
}
function makeMain(k) {
    if (k < existing.value.length) {
        const path = existing.value[k].path;
        form.keep = [path, ...form.keep.filter((p) => p !== path)];
    } else {
        // Nouvelles photos seules : elles sont envoyées dans cet ordre.
        const j = k - existing.value.length;
        form.photos.unshift(...form.photos.splice(j, 1));
        previews.value.unshift(...previews.value.splice(j, 1));
    }
}
/** Après un enregistrement réussi, les nouvelles photos sont en ligne : on vide les aperçus. */
function reset() {
    previews.value.forEach((u) => URL.revokeObjectURL(u));
    previews.value = [];
}
defineExpose({ reset });
const viewer = ref(null);
const photoErrors = computed(() => Object.entries(form.errors).filter(([k]) => k === 'photos' || k.startsWith('photos.')).map(([, v]) => v));
</script>

<template>
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <p class="font-extrabold">Photos</p>
            <span class="text-xs font-semibold text-muted">{{ all.length }} / 6</span>
        </div>
        <div v-if="all.length" class="grid grid-cols-3 gap-2">
            <div v-for="(url, k) in all" :key="url" class="relative aspect-square overflow-hidden rounded-lg border border-line bg-[#F7F8FA]">
                <button type="button" class="h-full w-full" :aria-label="`Voir la photo ${k + 1} en grand`" @click="viewer = k">
                    <img :src="url" alt="" class="h-full w-full object-cover" />
                </button>
                <span v-if="k === 0" class="absolute left-1 top-1 rounded bg-navy-900 px-1.5 py-0.5 text-[10px] font-bold text-white">Principale</span>
                <button v-else-if="k < existing.length || existing.length === 0" type="button" class="absolute left-1 top-1 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold text-ink"
                    title="Mettre en photo principale" @click="makeMain(k)">★</button>
                <button type="button" class="absolute right-1 top-1 rounded-full bg-white/90 p-1 text-red-600 hover:bg-white" :aria-label="`Retirer la photo ${k + 1}`" @click="remove(k)">
                    <Icon name="x" :size="12" />
                </button>
            </div>
        </div>
        <ProductImage v-else :icon="icon" class="aspect-square w-full" />
        <label v-if="room > 0" class="btn-outline btn-sm w-full cursor-pointer justify-center">
            <Icon name="camera" :size="14" /> {{ all.length ? 'Ajouter des photos' : 'Choisir des photos' }}
            <input type="file" accept="image/*" multiple class="sr-only" @change="add" />
        </label>
        <p v-if="error" class="error">{{ error }}</p>
        <p v-for="msg in photoErrors" :key="msg" class="error">{{ msg }}</p>
        <p class="text-xs text-muted">Jusqu'à 6 photos, JPG ou PNG, 4 Mo chacune. La première est la photo principale : touchez ★ pour en choisir une autre.</p>
        <PhotoViewer v-if="viewer !== null" :photos="all" :start="viewer" :title="title" @close="viewer = null" />
    </div>
</template>
