<script setup>
import { computed } from 'vue';

// Icône au trait d'une catégorie (menu de gauche, raccourcis du téléphone).
// Une catégorie créée par l'administration a toujours une icône : « box » par défaut.
const props = defineProps({ icon: { type: String, default: 'box' }, size: { type: [Number, String], default: 18 } });

// Chaque icône : une liste de tracés, sur une grille de 24 × 24.
const icons = {
    tshirt: ['M8 3 3.5 5.5 2 10l3.5 1.5V21h13v-9.5L22 10l-1.5-4.5L16 3', 'M8 3a4 4 0 0 0 8 0'],
    dress: ['M9 2v4l-1.5 3L4 21h16L16.5 9 15 6V2', 'M9 6h6', 'M7.5 9h9'],
    uniform: ['M8 3 3.5 5.5 2 10l3.5 1.5V21h13v-9.5L22 10l-1.5-4.5L16 3', 'M8 3l4 4 4-4', 'M12 7v14', 'M14.5 12h2'],
    fabric: ['M6 3c-1.7 0-3 4-3 9s1.3 9 3 9 3-4 3-9-1.3-9-3-9z', 'M6 3h12c1.7 0 3 4 3 9s-1.3 9-3 9H6', 'M13 8l2 2 2-2', 'M13 14l2 2 2-2'],
    // Chaussures : basket (catégorie), chaussure de ville (homme), escarpin (femme), tong (sandales), bottine (enfant).
    shoe: ['M2 18v-6.5L4 6h4l1.5 3L13 12.5l6 1.5a3 3 0 0 1 3 2.9V18z', 'M2 18v2.5h20V18', 'M8.5 10l2 1', 'M10 8l1.8 .8'],
    derby: ['M2 17.5c0-3.5 1.5-6.5 4-7L9 7.5h4.5c1 2.5 3.5 4.2 6.3 4.7A2.6 2.6 0 0 1 22 14.8v2.7z', 'M2 17.5V20h20v-2.5', 'M12 8.5l1.5 3'],
    heel: ['M3 8c4-1 8 1 11 4.5 1.5 1.8 3 2.5 5 2.5h1.5a1 1 0 0 1 0 2.5H16c-2.5 0-5.5-3-8-4l-1 5.5H5z', 'M3 8l1 2'],
    sandal: ['M12 2.5c-3 0-4.5 3-4.5 7.5S8.5 21.5 12 21.5 16.5 14.5 16.5 10 15 2.5 12 2.5z', 'M8.5 12 12 7.5l3.5 4.5'],
    baby: ['M7 3h6v7l5.2 2.1A2 2 0 0 1 19.5 14v3H5V10z', 'M5 17v2.5h14.5V17', 'M7 6.5h6'],
    phone: ['M7 2h10a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1z', 'M11 18h2'],
    battery: ['M9 2v5', 'M15 2v5', 'M6 7h12v4a6 6 0 0 1-12 0z', 'M12 17v5'],
    headphones: ['M3 18v-6a9 9 0 0 1 18 0v6', 'M3 15h3a1 1 0 0 1 1 1v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z', 'M21 15h-3a1 1 0 0 0-1 1v4a1 1 0 0 0 1 1h2a1 1 0 0 0 1-1z'],
    blender: ['M5 2h14a1 1 0 0 1 1 1v18a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V3a1 1 0 0 1 1-1z', 'M4 7h16', 'M12 10a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9z', 'M7 4.5h.01', 'M10 4.5h.01'],
    laptop: ['M5 4h14a1 1 0 0 1 1 1v10H4V5a1 1 0 0 1 1-1z', 'M2 18h20l-1.5 2h-17z'],
    watch: ['M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10z', 'M12 10v2l1.5 1.5', 'M9 7.5 9.5 3h5l.5 4.5', 'M9 16.5l.5 4.5h5l.5-4.5'],
    bag: ['M6 7h12l1.5 14h-15z', 'M9 10V6a3 3 0 0 1 6 0v4'],
    box: ['M21 8 12 3 3 8v8l9 5 9-5z', 'M3 8l9 5 9-5', 'M12 13v8'],
};

const paths = computed(() => icons[props.icon] || icons.box);
</script>

<script>
// Liste des icônes proposées dans l'administration des catégories.
export const categoryIcons = ['tshirt', 'dress', 'uniform', 'fabric', 'shoe', 'derby', 'heel', 'sandal', 'baby', 'phone', 'battery', 'headphones', 'blender', 'laptop', 'watch', 'bag', 'box'];
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="shrink-0" aria-hidden="true"><path v-for="(d, i) in paths" :key="i" :d="d" /></svg>
</template>
