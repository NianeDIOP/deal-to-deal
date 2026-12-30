<script>
// Dessins intégrés au code (?inline) : aucune requête, ils s'affichent toujours, même en connexion lente.
const files = import.meta.glob('../../images/produits/*.svg', { query: '?inline', import: 'default', eager: true });
const illustrations = Object.fromEntries(Object.entries(files).map(([path, url]) => [path.split('/').pop().replace('.svg', ''), url]));
</script>

<script setup>
import { computed } from 'vue';

// Photo du produit, ou illustration de sa catégorie (visuels des maquettes)
// quand le fournisseur n'a pas encore mis de photo.
const props = defineProps({
    src: { type: String, default: null },
    icon: { type: String, default: 'box' },
    alt: { type: String, default: '' },
    size: { type: String, default: 'md' },
});

// Icônes sans dessin à elles : on prend le plus proche.
const alias = { uniform: 'tshirt', baby: 'shoe', derby: 'shoe', heel: 'sandal' };
const illustration = computed(() => illustrations[props.icon] || illustrations[alias[props.icon]] || illustrations.box);
</script>

<template>
    <div class="relative flex items-center justify-center overflow-hidden bg-[#F7F8FA]" :class="size === 'lg' ? 'rounded-xl' : 'rounded-lg'">
        <img v-if="src" :src="src" :alt="alt" class="h-full w-full object-cover" loading="lazy" />
        <img v-else :src="illustration" :alt="alt" class="h-full w-full object-contain" />
        <span v-if="!src && size === 'lg'" class="absolute bottom-3 left-3 rounded bg-white/90 px-2 py-1 text-[11px] font-semibold text-muted">Illustration : photo à venir</span>
    </div>
</template>
