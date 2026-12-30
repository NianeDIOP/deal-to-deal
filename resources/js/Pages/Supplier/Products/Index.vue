<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate, formatNumber } from '@/utils';

const props = defineProps({ products: Object, filters: Object });
const q = ref(props.filters.q || '');

function search() {
    router.get('/fournisseur/produits', q.value ? { q: q.value } : {}, { preserveState: true });
}
function destroy(offer) {
    if (confirm(`Retirer votre offre sur « ${offer.name} » ?`)) {
        router.delete(`/fournisseur/produits/${offer.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Mes produits et offres" />
    <DashboardLayout title="Mes produits et offres">
        <template #actions><Link href="/fournisseur/produits/create" class="btn-gold btn-sm"><Icon name="plus" :size="16" /> Ajouter un produit</Link></template>

        <p class="mb-4 max-w-3xl text-sm text-muted">
            Chaque ligne est votre offre sur un produit du catalogue : votre prix, votre minimum, votre stock.
            D'autres fournisseurs peuvent proposer le même produit ; les acheteurs comparent les offres sur la fiche.
        </p>

        <form class="mb-4 flex max-w-md gap-2" @submit.prevent="search">
            <input v-model="q" type="search" placeholder="Rechercher un produit" class="field" />
            <button class="btn-primary"><Icon name="search" :size="16" /></button>
        </form>

        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Produit</th><th>Catégorie</th><th class="text-right">Mon prix</th><th class="text-right">Minimum</th><th class="text-right">Stock</th><th class="text-right">Vendus</th><th class="text-right">Concurrents</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="p in products.data" :key="p.id">
                        <td>
                            <div class="flex items-center gap-3">
                                <ProductImage :src="p.image_url" :icon="p.category?.icon" class="h-11 w-11 shrink-0" />
                                <span class="line-clamp-2 min-w-40 max-w-64">
                                    <Link v-if="p.product_status === 'publie'" :href="`/produits/${p.slug}`" class="block font-semibold text-ink">{{ p.name }}</Link>
                                    <span v-else class="block font-semibold">{{ p.name }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="whitespace-nowrap">{{ p.category?.name }}</td>
                        <td class="whitespace-nowrap text-right">{{ fcfa(p.price) }}<span v-if="p.promo_percent" class="block text-xs font-semibold text-red-700">−{{ p.promo_percent }} % jusqu'au {{ formatDate(p.promo_ends_at) }}</span></td>
                        <td class="text-right">{{ formatNumber(p.min_quantity) }}</td>
                        <td class="text-right font-semibold" :class="p.stock < p.min_quantity ? 'text-red-600' : ''">{{ formatNumber(p.stock) }}</td>
                        <td class="text-right">{{ formatNumber(p.sold_count) }}</td>
                        <td class="text-right">{{ p.competitors || '—' }}</td>
                        <td class="space-y-1">
                            <StatusBadge v-if="p.product_status !== 'publie'" :status="p.product_status" :label="`Fiche : ${p.product_status_label}`" />
                            <StatusBadge v-else :status="p.status" :label="p.status_label" />
                        </td>
                        <td class="whitespace-nowrap text-right">
                            <Link :href="`/fournisseur/produits/${p.id}/edit`" class="btn-outline btn-sm"><Icon name="edit" :size="14" /> Modifier</Link>
                            <button type="button" class="btn-danger btn-sm ml-2" aria-label="Retirer l'offre" @click="destroy(p)"><Icon name="trash" :size="14" /></button>
                        </td>
                    </tr>
                    <tr v-if="!products.data.length"><td colspan="9" class="py-10 text-center text-muted">Aucune offre. Ajoutez votre premier produit pour commencer à vendre.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="products.links" />
    </DashboardLayout>
</template>
