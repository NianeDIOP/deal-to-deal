<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

const props = defineProps({ products: Object, filters: Object, statuses: Array });
const q = ref(props.filters.q || '');

const load = (extra = {}) => router.get('/admin/produits', { statut: props.filters.statut, q: q.value || undefined, ...extra }, { preserveState: true });
const update = (product, data) => router.patch(`/admin/produits/${product.id}`, data, { preserveScroll: true });
</script>

<template>
    <Head title="Modération du catalogue" />
    <DashboardLayout title="Modération du catalogue">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <button v-for="s in [...statuses, { value: 'tous', label: 'Tous' }]" :key="s.value" type="button" class="btn-sm btn"
                :class="filters.statut === s.value ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ statut: s.value })">{{ s.label }}</button>
            <form class="ml-auto flex gap-2" @submit.prevent="load()">
                <input v-model="q" type="search" placeholder="Rechercher" class="field py-1.5" />
                <button class="btn-primary btn-sm"><Icon name="search" :size="14" /></button>
            </form>
        </div>
        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Produit</th><th>Créée par</th><th class="text-right">Offres</th><th class="text-right">Meilleur prix</th><th>Statut</th><th>À la une</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="p in products.data" :key="p.id">
                        <td>
                            <div class="flex items-center gap-3">
                                <ProductImage :src="p.image_url" :icon="p.category?.icon" class="h-11 w-11 shrink-0" />
                                <span><span class="block max-w-72 font-semibold">{{ p.name }}</span><span class="text-xs text-muted">{{ p.category?.name }} · vendu à la {{ p.unit }}</span></span>
                            </div>
                        </td>
                        <td>{{ p.shop?.name || 'DEAL TO DEAL' }}</td>
                        <td class="text-right">{{ p.offers_count }}</td>
                        <td class="whitespace-nowrap text-right">{{ p.price ? fcfa(p.price) : '—' }}</td>
                        <td><StatusBadge :status="p.status" :label="p.status_label" /></td>
                        <td><input type="checkbox" :checked="p.is_featured" class="h-4 w-4 accent-navy-900" aria-label="Mettre à la une" @change="update(p, { is_featured: $event.target.checked })" /></td>
                        <td class="whitespace-nowrap text-right">
                            <button v-if="p.status !== 'publie'" type="button" class="btn-primary btn-sm" @click="update(p, { status: 'publie' })">Publier</button>
                            <button v-if="p.status !== 'refuse'" type="button" class="btn-danger btn-sm ml-2" @click="update(p, { status: 'refuse' })">Refuser</button>
                        </td>
                    </tr>
                    <tr v-if="!products.data.length"><td colspan="7" class="py-10 text-center text-muted">Aucun produit dans cette liste.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="products.links" />
    </DashboardLayout>
</template>
