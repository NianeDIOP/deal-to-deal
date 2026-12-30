<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import StatCard from '@/Components/StatCard.vue';
import CardHeader from '@/Components/CardHeader.vue';
import { fcfa, formatDate, formatNumber } from '@/utils';

defineProps({ shop: Object, stats: Object, recentOrders: Array });
</script>

<template>
    <Head title="Tableau de bord fournisseur" />
    <DashboardLayout :title="shop.name" subtitle="Votre activité : ventes, commandes et produits">
        <template #actions><Link href="/fournisseur/produits/create" class="btn-gold btn-sm"><Icon name="plus" :size="16" /> <span class="hidden sm:inline">Ajouter un produit</span><span class="sm:hidden">Ajouter</span></Link></template>

        <div v-if="shop.status !== 'valide'" class="mb-4 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <Icon name="alert" class="mt-0.5 shrink-0" />
            <p><span class="font-bold">{{ shop.status_label }}.</span> Vous pouvez déjà ajouter vos produits : ils seront visibles par les acheteurs dès que votre boutique sera validée.</p>
        </div>

        <Link v-if="shop.missing.length" href="/fournisseur/boutique" class="card mb-4 flex items-center gap-3 p-4 text-sm text-ink hover:border-navy-600 hover:text-ink">
            <Icon name="store" class="shrink-0 text-navy-600" />
            <p class="flex-1"><span class="font-bold">Complétez votre boutique</span> : il manque {{ shop.missing.join(', ') }}. Une boutique bien présentée inspire confiance aux acheteurs.</p>
            <Icon name="chevron" :size="16" class="shrink-0" />
        </Link>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <StatCard class="col-span-2 sm:col-span-1" label="Ventes" icon="wallet" color="emerald" :value="fcfa(stats.revenue)" hint="Hors commandes annulées" />
            <StatCard label="À confirmer" icon="truck" color="indigo" href="/fournisseur/commandes" :value="stats.orders_pending" :hint="`sur ${stats.orders_total} commandes`" :tone="stats.orders_pending ? 'warn' : ''" />
            <StatCard label="Produits publiés" icon="box" color="amber" href="/fournisseur/produits" :value="stats.products_published" :hint="`${stats.products_pending} en modération`" />
            <StatCard class="col-span-2 sm:col-span-1" label="Stock sous le minimum" icon="alert" :color="stats.low_stock ? 'rose' : 'slate'" href="/fournisseur/produits" :value="stats.low_stock" :value-class="stats.low_stock ? 'text-red-600' : ''" hint="Produits à réapprovisionner" :tone="stats.low_stock ? 'danger' : ''" />
        </div>

        <div class="card mt-4 overflow-hidden">
            <CardHeader title="Dernières commandes" subtitle="Les commandes reçues récemment" icon="truck" color="indigo">
                <Link href="/fournisseur/commandes" class="btn-outline btn-sm">Toutes les commandes</Link>
            </CardHeader>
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
