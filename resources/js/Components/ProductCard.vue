<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProductImage from './ProductImage.vue';
import Icon from './Icon.vue';
import Stars from './Stars.vue';
import { deliveryDate, fcfa, formatNumber, plural } from '@/utils';

const props = defineProps({ product: { type: Object, required: true } });

// Un seul badge à la fois, du plus utile au moins utile.
const badge = computed(() => {
    const p = props.product;
    if (p.promo_percent) return { text: `−${p.promo_percent} %`, tone: 'bg-red-50 text-red-700' };
    if (p.is_best) return { text: 'Meilleure vente', tone: 'bg-gold-100 text-amber-800' };
    if (p.is_new) return { text: 'Nouveau', tone: 'bg-blue-50 text-blue-800' };
    if (p.delivery_days !== null && p.delivery_days <= 1) return { text: 'Prêt à expédier', tone: 'bg-emerald-50 text-emerald-800' };
    return null;
});
</script>

<template>
    <Link :href="`/produits/${product.slug}`" class="card group flex flex-col overflow-hidden text-ink transition hover:text-ink hover:shadow-lg hover:shadow-navy-900/5">
        <div class="relative">
            <ProductImage :src="product.image_url" :icon="product.category?.icon" :alt="product.name" class="aspect-square rounded-none!" />
            <span v-if="badge" class="absolute left-2 top-2 rounded px-1.5 py-0.5 text-[11px] font-bold" :class="badge.tone">{{ badge.text }}</span>
        </div>
        <div class="flex flex-1 flex-col gap-1 p-3">
            <p class="line-clamp-2 min-h-10 text-[13px] font-semibold leading-5 group-hover:text-navy-600">{{ product.name }}</p>
            <p class="text-base font-extrabold leading-tight" :class="product.promo_percent ? 'text-red-700' : 'text-ink'">
                <template v-if="product.lowest_price < product.price">{{ formatNumber(product.lowest_price) }} – </template>{{ formatNumber(product.price) }} <span class="text-[11px]">FCFA</span>
                <s v-if="product.original_price" class="block whitespace-nowrap text-[11px] font-medium text-muted">{{ fcfa(product.original_price) }}</s>
            </p>
            <p class="text-xs text-muted">Min. {{ formatNumber(product.min_quantity) }} {{ plural(product.unit, product.min_quantity) }}<span v-if="product.sold_count"> · {{ formatNumber(product.sold_count) }} vendus</span></p>
            <Stars :rating="product.rating" :count="product.reviews_count" />
            <p class="mt-auto flex items-start gap-1 pt-0.5 text-xs font-semibold" :class="product.offers_count > 1 ? 'text-navy-600' : 'text-ink/80'">
                <template v-if="product.offers_count > 1"><Icon name="store" :size="14" class="shrink-0" /> {{ product.offers_count }} fournisseurs comparés</template>
                <template v-else-if="product.shop"><Icon name="shield" :size="14" class="shrink-0 text-emerald-700" /> {{ product.shop.name }}</template>
            </p>
            <p v-if="product.delivery_days !== null" class="flex items-start gap-1 text-xs font-semibold text-emerald-700"><Icon name="truck" :size="14" class="shrink-0" /> Livré dès {{ deliveryDate(product.delivery_days) }}</p>
        </div>
    </Link>
</template>
