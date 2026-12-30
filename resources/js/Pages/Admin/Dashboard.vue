<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import StatCard from '@/Components/StatCard.vue';
import CardHeader from '@/Components/CardHeader.vue';
import { fcfa, formatDate, formatNumber } from '@/utils';

defineProps({ stats: Object, recentOrders: Array });
</script>

<template>
    <Head title="Administration" />
    <DashboardLayout title="Vue d'ensemble" subtitle="Toute la plateforme en un coup d'œil : ventes, fournisseurs, catalogue">
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <StatCard label="Volume des ventes" icon="wallet" color="emerald" :value="fcfa(stats.volume)" :hint="`Commission : ${fcfa(stats.commission)} (moy. ${String(Math.round(stats.commission_rate * 10000) / 100).replace('.', ',')} %)`" />
            <StatCard label="Commandes" icon="truck" color="indigo" href="/admin/commandes" :value="formatNumber(stats.orders)" :hint="`${stats.orders_pending} en attente`" :tone="stats.orders_pending ? 'warn' : ''" />
            <StatCard label="Fournisseurs vérifiés" icon="store" color="teal" href="/admin/fournisseurs?statut=en_attente" :value="stats.suppliers" :hint="`${stats.suppliers_pending} à valider`" :tone="stats.suppliers_pending ? 'warn' : ''" />
            <StatCard label="Produits publiés" icon="box" color="amber" href="/admin/produits" :value="stats.products_published" :hint="`${stats.products_pending} à modérer`" :tone="stats.products_pending ? 'warn' : ''" />
        </div>

        <Link v-if="stats.disputes_open" href="/admin/reclamations" class="mt-4 flex items-center gap-3 rounded-xl border p-4 text-sm" :class="stats.disputes_late ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-900'">
            <Icon name="alert" /> <span><strong>{{ stats.disputes_open }} réclamation{{ stats.disputes_open > 1 ? 's' : '' }} à traiter</strong><template v-if="stats.disputes_late">, dont {{ stats.disputes_late }} hors délai</template></span><span class="ml-auto font-bold">Ouvrir ›</span>
        </Link>

        <div class="card mt-4 overflow-hidden">
            <CardHeader title="Dernières commandes" subtitle="Les 8 commandes les plus récentes" icon="truck" color="indigo">
                <Link href="/admin/commandes" class="btn-outline btn-sm">Toutes les commandes</Link>
            </CardHeader>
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
