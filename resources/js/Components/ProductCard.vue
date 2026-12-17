<script setup>
import { Link } from '@inertiajs/vue3';
import ProductImage from './ProductImage.vue';
import Icon from './Icon.vue';
import { fcfa, formatNumber } from '@/utils';

defineProps({ product: { type: Object, required: true } });
</script>

<template>
    <Link :href="`/produits/${product.slug}`" class="card group flex flex-col overflow-hidden text-ink hover:text-ink hover:shadow-lg hover:shadow-navy-900/5 transition">
        <ProductImage :src="product.image_url" :icon="product.category?.icon" :alt="product.name" class="aspect-square m-2 mb-0" />
        <div class="flex flex-1 flex-col gap-1 p-3">
            <p class="line-clamp-2 min-h-10 text-[13px] font-semibold leading-5 group-hover:text-navy-600">{{ product.name }}</p>
            <p class="text-base font-extrabold text-navy-900">
                <span v-if="product.lowest_price < product.price || product.offers_count > 1" class="text-xs font-semibold text-muted">dès </span>{{ fcfa(product.lowest_price || product.price) }}
            </p>
            <p class="text-xs text-muted">Min. {{ formatNumber(product.min_quantity) }} {{ product.unit }}<span v-if="product.sold_count"> · {{ formatNumber(product.sold_count) }} vendus</span></p>
            <p v-if="product.offers_count > 1" class="mt-auto flex items-center gap-1 pt-1 text-xs font-bold text-navy-600">
                <Icon name="store" :size="13" /> {{ product.offers_count }} fournisseurs comparés
            </p>
            <p v-else-if="product.shop" class="mt-auto flex items-center gap-1 pt-1 text-xs font-medium text-emerald-700">
                <Icon name="shield" :size="13" /> {{ product.shop.name }}
            </p>
        </div>
    </Link>
</template>
