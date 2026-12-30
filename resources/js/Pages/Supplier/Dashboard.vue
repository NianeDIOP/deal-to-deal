<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate, formatNumber } from '@/utils';

defineProps({ shop: Object, stats: Object, recentOrders: Array });
</script>

<template>
    <Head title="Tableau de bord fournisseur" />
    <DashboardLayout :title="shop.name">
        <template #actions><Link href="/fournisseur/produits/create" class="btn-gold btn-sm"><Icon name="plus" :size="16" /> <span class="hidden sm:inline">Ajouter un produit</span><span class="sm:hidden">Ajouter</span></Link></template>

        <div v-if="shop.status !== 'valide'" class="mb-6 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <Icon name="alert" class="mt-0.5 shrink-0" />
            <p><span class="font-bold">{{ shop.status_label }}.</span> Vous pouvez déjà ajouter vos produits : ils seront visibles par les acheteurs dès que votre boutique sera validée.</p>
        </div>

        <Link v-if="shop.missing.length" href="/fournisseur/boutique" class="card mb-6 flex items-center gap-3 p-4 text-sm text-ink hover:border-navy-600 hover:text-ink">
            <Icon name="store" class="shrink-0 text-navy-600" />
            <p class="flex-1"><span class="font-bold">Complétez votre boutique</span> : il manque {{ shop.missing.join(', ') }}. Une boutique bien présentée inspire confiance aux acheteurs.</p>
            <Icon name="chevron" :size="16" class="shrink-0" />
        </Link>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
            <div class="card col-span-2 p-4 sm:col-span-1 sm:p-5"><p class="text-xs font-semibold text-muted">Ventes (hors annulations)</p><p class="mt-1 text-xl font-extrabold sm:text-2xl text-navy-900">{{ fcfa(stats.revenue) }}</p></div>
            <div class="card p-4 sm:p-5"><p class="text-xs font-semibold text-muted">Commandes à confirmer</p><p class="mt-1 text-xl font-extrabold sm:text-2xl text-navy-900">{{ stats.orders_pending }}</p><p class="text-xs text-muted">sur {{ stats.orders_total }} au total</p></div>
            <div class="card p-4 sm:p-5"><p class="text-xs font-semibold text-muted">Produits publiés</p><p class="mt-1 text-xl font-extrabold sm:text-2xl text-navy-900">{{ stats.products_published }}</p><p class="text-xs text-muted">{{ stats.products_pending }} en modération</p></div>
            <div class="card col-span-2 p-4 sm:col-span-1 sm:p-5"><p class="text-xs font-semibold text-muted">Stock sous le minimum</p><p class="mt-1 text-xl font-extrabold sm:text-2xl" :class="stats.low_stock ? 'text-red-600' : 'text-navy-900'">{{ stats.low_stock }}</p><p class="text-xs text-muted">produits à réapprovisionner</p></div>
        </div>

        <div class="card mt-6 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4">
                <p class="font-extrabold">Dernières commandes</p>
                <Link href="/fournisseur/commandes" class="text-xs font-bold">Toutes les commandes ›</Link>
            </div>
            <div class="overflow-x-auto">
                <table v-stack class="data-table">
                    <thead><tr><th>Référence</th><th>Client</th><th>Produits</th><th>Date</th><th class="text-right">Montant</th><th>Statut</th></tr></thead>
                    <tbody>
                        <tr v-for="o in recentOrders" :key="o.id">
                            <td><Link :href="`/fournisseur/commandes/${o.id}`" class="font-bold">{{ o.reference }}</Link></td>
                            <td>{{ o.buyer?.code }}</td>
                            <td class="max-w-56 truncate">{{ o.first_item }}</td>
                            <td class="whitespace-nowrap">{{ formatDate(o.created_at) }}</td>
                            <td class="text-right font-bold">{{ fcfa(o.total) }}</td>
                            <td><StatusBadge :status="o.status" :label="o.status_label" /></td>
                        </tr>
                        <tr v-if="!recentOrders.length"><td colspan="6" class="py-8 text-center text-muted">Aucune commande pour l'instant.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </DashboardLayout>
</template>
