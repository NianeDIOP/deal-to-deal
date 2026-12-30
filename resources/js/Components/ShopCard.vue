<script setup>
import { Link } from '@inertiajs/vue3';
import ProductImage from './ProductImage.vue';
import Icon from './Icon.vue';
import { formatNumber, plural } from '@/utils';

const props = defineProps({ shop: { type: Object, required: true } });
const tones = ['bg-navy-800', 'bg-emerald-700', 'bg-navy-600', 'bg-slate-700', 'bg-amber-800'];
const tone = tones[props.shop.id % tones.length];
const initials = props.shop.name.split(/\s+/).filter((w) => w.length > 2).slice(0, 2).map((w) => w[0]).join('').toUpperCase()
    || props.shop.name.slice(0, 2).toUpperCase();
</script>

<template>
    <div class="card flex flex-col gap-4 p-4">
        <div class="flex items-center gap-3">
            <img v-if="shop.logo_url" :src="shop.logo_url" :alt="`Logo de ${shop.name}`" class="h-12 w-12 shrink-0 rounded-lg border border-line object-cover" loading="lazy" />
            <span v-else class="grid h-12 w-12 shrink-0 place-items-center rounded-lg font-extrabold text-white" :class="tone">{{ initials }}</span>
            <div class="min-w-0">
                <p class="flex flex-wrap items-center gap-x-2 font-extrabold"><Link :href="`/catalogue?fournisseur=${shop.slug}`" class="text-ink hover:text-navy-600">{{ shop.name }}</Link> <span v-if="shop.is_official" class="rounded bg-gold-500 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-navy-950">Officiel</span> <span class="flex items-center gap-1 rounded bg-emerald-50 px-1.5 text-[11px] font-bold text-emerald-700"><Icon name="shield" :size="12" /> Vérifié</span></p>
                <p v-if="shop.city" class="flex items-center gap-1 text-xs text-muted"><Icon name="pin" :size="12" class="shrink-0" /> {{ [shop.area, shop.city].filter(Boolean).join(', ') }}</p>
                <p v-if="shop.description" class="line-clamp-2 text-xs text-muted">{{ shop.description }}</p>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-2 rounded-lg bg-[#F7F8FA] p-3 text-[11px] text-muted">
            <p v-if="shop.rating"><span class="block text-sm font-extrabold text-ink">{{ String(shop.rating.toFixed(1)).replace('.', ',') }} / 5</span>{{ shop.reviews_count }} avis</p>
            <p v-else><span class="block text-sm font-extrabold text-ink">{{ formatNumber(shop.products_count) }}</span>produit{{ shop.products_count > 1 ? 's' : '' }}</p>
            <p><span class="block text-sm font-extrabold text-ink">{{ shop.fastest_days === null ? '—' : shop.fastest_days <= 1 ? '24 h' : `${shop.fastest_days} j` }}</span>livraison dès</p>
            <p><span class="block text-sm font-extrabold text-ink">{{ shop.city }}</span><template v-if="shop.verified_year">vérifié en {{ shop.verified_year }}</template></p>
        </div>
        <div class="grid grid-cols-3 gap-2">
            <Link v-for="p in shop.products" :key="p.id" :href="`/produits/${p.slug}`" class="text-ink hover:text-navy-600" :title="p.name">
                <ProductImage :src="p.image_url" :icon="p.icon" :alt="p.name" class="aspect-[4/3]" />
                <p class="mt-1.5 text-xs font-extrabold">{{ formatNumber(p.price) }} <span class="text-[10px]">FCFA</span></p>
                <p class="text-[11px] text-muted">Min. {{ formatNumber(p.min_quantity) }} {{ plural(p.unit, p.min_quantity) }}</p>
            </Link>
        </div>
        <Link :href="`/catalogue?fournisseur=${shop.slug}`" class="btn-primary btn-sm mt-auto w-full"><Icon name="store" :size="14" /> Visiter la boutique</Link>
    </div>
</template>
