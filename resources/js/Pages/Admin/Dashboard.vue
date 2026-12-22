<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate, formatNumber } from '@/utils';

defineProps({ stats: Object, recentOrders: Array });
</script>

<template>
    <Head title="Administration" />
    <DashboardLayout title="Vue d'ensemble">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Volume des ventes</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(stats.volume) }}</p><p class="text-xs text-muted">Commission sur les livrées (moyenne {{ String(Math.round(stats.commission_rate * 10000) / 100).replace('.', ',') }} %) : {{ fcfa(stats.commission) }}</p></div>
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Commandes</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ formatNumber(stats.orders) }}</p><p class="text-xs text-muted">{{ stats.orders_pending }} en attente</p></div>
            <Link href="/admin/fournisseurs?statut=en_attente" class="card p-5 text-ink hover:text-ink hover:shadow-md"><p class="text-xs font-semibold text-muted">Fournisseurs vérifiés</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ stats.suppliers }}</p><p class="text-xs" :class="stats.suppliers_pending ? 'font-bold text-amber-700' : 'text-muted'">{{ stats.suppliers_pending }} à valider</p></Link>
            <Link href="/admin/produits" class="card p-5 text-ink hover:text-ink hover:shadow-md"><p class="text-xs font-semibold text-muted">Produits publiés</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ stats.products_published }}</p><p class="text-xs" :class="stats.products_pending ? 'font-bold text-amber-700' : 'text-muted'">{{ stats.products_pending }} à modérer</p></Link>
        </div>

        <Link v-if="stats.disputes_open" href="/admin/reclamations" class="mt-4 flex items-center gap-3 rounded-xl border p-4 text-sm" :class="stats.disputes_late ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-900'">
            <Icon name="alert" /> <span><strong>{{ stats.disputes_open }} réclamation{{ stats.disputes_open > 1 ? 's' : '' }} à traiter</strong><template v-if="stats.disputes_late">, dont {{ stats.disputes_late }} hors délai</template></span><span class="ml-auto font-bold">Ouvrir ›</span>
        </Link>

        <div class="card mt-6 overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4">
                <p class="font-extrabold">Dernières commandes</p>
                <Link href="/admin/commandes" class="text-xs font-bold">Toutes les commandes ›</Link>
            </div>
            <div class="overflow-x-auto">
                <table v-stack class="data-table">
                    <thead><tr><th>Référence</th><th>Acheteur</th><th>Fournisseur</th><th>Date</th><th class="text-right">Montant</th><th>Statut</th></tr></thead>
                    <tbody>
                        <tr v-for="o in recentOrders" :key="o.id">
                            <td class="font-bold">{{ o.reference }}</td>
                            <td>{{ o.buyer?.company_name || o.buyer?.name }}</td>
                            <td>{{ o.shop?.name }}</td>
                            <td class="whitespace-nowrap">{{ formatDate(o.created_at) }}</td>
                            <td class="text-right font-bold">{{ fcfa(o.total) }}</td>
                            <td><StatusBadge :status="o.status" :label="o.status_label" /></td>
                        </tr>
                        <tr v-if="!recentOrders.length"><td colspan="6" class="py-8 text-center text-muted">Aucune commande.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </DashboardLayout>
</template>
