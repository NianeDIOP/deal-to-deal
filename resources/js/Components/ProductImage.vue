<script setup>
// Photo du produit, ou illustration de sa catégorie quand le fournisseur n'a pas encore mis de photo.
defineProps({
    src: { type: String, default: null },
    icon: { type: String, default: 'box' },
    alt: { type: String, default: '' },
    size: { type: String, default: 'md' },
});

const drawings = {
    tshirt: 'M22 14l10-6h16l10 6 8 12-10 5-4-6v35H28V25l-4 6-10-5z',
    dress: 'M32 8h16l-3 14 15 38H20l15-38z',
    fabric: 'M14 22h52v10H14zM14 34h52v10H14zM14 46h52v10H14z',
    shoe: 'M10 48c0-8 4-18 8-22 6 6 16 8 24 6l18 10c6 3 10 6 10 10v4H10z',
    sandal: 'M16 50c8-14 22-24 38-28l8 8c-10 8-22 18-34 24zM14 54h50',
    phone: 'M28 8h24a4 4 0 0 1 4 4v56a4 4 0 0 1-4 4H28a4 4 0 0 1-4-4V12a4 4 0 0 1 4-4zM36 64h8',
    battery: 'M26 12h28a4 4 0 0 1 4 4v52a4 4 0 0 1-4 4H26a4 4 0 0 1-4-4V16a4 4 0 0 1 4-4zM34 8h12v4H34z',
    headphones: 'M16 48V40a24 24 0 0 1 48 0v8M16 48h10v18H16zM54 48h10v18H54z',
    blender: 'M26 10h28l-4 34H30zM28 44h24l4 24H24zM40 54v6',
    box: 'M40 10l28 14v32L40 70 12 56V24zM12 24l28 14 28-14M40 38v32',
};
</script>

<template>
    <div class="relative flex items-center justify-center overflow-hidden bg-gradient-to-br from-navy-50 to-white" :class="size === 'lg' ? 'rounded-xl' : 'rounded-lg'">
        <img v-if="src" :src="src" :alt="alt" class="h-full w-full object-cover" loading="lazy" />
        <svg v-else viewBox="0 0 80 80" class="h-3/5 w-3/5" aria-hidden="true">
            <path :d="drawings[icon] || drawings.box" fill="#1450C8" fill-opacity="0.12" stroke="#0B2A66" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
        </svg>
    </div>
</template>
