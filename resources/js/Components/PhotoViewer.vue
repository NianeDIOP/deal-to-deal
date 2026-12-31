<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';

// Photos en grand, sur fond sombre : flèches, vignettes, touches ← → et Échap, glisser du doigt sur téléphone.
const props = defineProps({ photos: { type: Array, default: () => [] }, start: { type: Number, default: 0 }, title: { type: String, default: '' } });
const emit = defineEmits(['close']);
const i = ref(props.start);
watch(() => props.start, (v) => (i.value = v));

const go = (step) => (i.value = (i.value + step + props.photos.length) % props.photos.length);
function onKey(e) {
    if (e.key === 'Escape') emit('close');
    if (e.key === 'ArrowRight') go(1);
    if (e.key === 'ArrowLeft') go(-1);
}
let touchX = null;
const touchEnd = (e) => {
    if (touchX === null) return;
    const dx = e.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 40) go(dx < 0 ? 1 : -1);
    touchX = null;
};
onMounted(() => { document.addEventListener('keydown', onKey); document.body.style.overflow = 'hidden'; });
onBeforeUnmount(() => { document.removeEventListener('keydown', onKey); document.body.style.overflow = ''; });
</script>

<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-[100] flex flex-col bg-black/95" role="dialog" aria-modal="true" :aria-label="title || 'Photos'" @click.self="emit('close')">
            <div class="flex items-center gap-3 px-4 py-3 text-white">
                <p class="min-w-0 flex-1 truncate text-sm font-semibold">{{ title }}</p>
                <span v-if="photos.length > 1" class="text-xs text-white/70">{{ i + 1 }} / {{ photos.length }}</span>
                <a :href="photos[i]" target="_blank" rel="noopener" class="rounded-md px-2 py-1 text-xs text-white/80 hover:bg-white/10">Taille réelle</a>
                <button type="button" class="rounded-md p-2 hover:bg-white/10" aria-label="Fermer" @click="emit('close')"><Icon name="x" :size="20" /></button>
            </div>
            <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16" @click.self="emit('close')"
                @touchstart.passive="touchX = $event.touches[0].clientX" @touchend="touchEnd">
                <img :src="photos[i]" :alt="title" class="max-h-full max-w-full select-none object-contain" />
                <template v-if="photos.length > 1">
                    <button type="button" class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-white/15 p-3 text-white hover:bg-white/30" aria-label="Photo précédente" @click="go(-1)">
                        <Icon name="chevron" :size="22" class="rotate-180" />
                    </button>
                    <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-white/15 p-3 text-white hover:bg-white/30" aria-label="Photo suivante" @click="go(1)">
                        <Icon name="chevron" :size="22" />
                    </button>
                </template>
            </div>
            <div v-if="photos.length > 1" class="flex justify-center gap-2 overflow-x-auto px-4 py-3">
                <button v-for="(p, k) in photos" :key="p" type="button" class="h-14 w-14 shrink-0 overflow-hidden rounded-md border-2"
                    :class="k === i ? 'border-gold-400' : 'border-transparent opacity-60 hover:opacity-100'" :aria-label="`Photo ${k + 1}`" @click="i = k">
                    <img :src="p" alt="" class="h-full w-full object-cover" />
                </button>
            </div>
        </div>
    </Teleport>
</template>
