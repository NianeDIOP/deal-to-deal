<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { fcfa, formatDate } from '@/utils';

const props = defineProps({ orders: Object, filters: Object, statuses: Array });

function filter(statut) {
    router.get('/fournisseur/commandes', statut ? { statut } : {}, { preserveState: true });
}
</script>

<template>
    <Head title="Commandes" />
    <DashboardLayout title="Commandes reçues">
        <div class="mb-4 flex flex-wrap gap-2">
            <button type="button" class="btn-sm btn" :class="!filters.statut ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="filter(null)">Toutes</button>
            <button v-for="s in statuses" :key="s.value" type="button" class="btn-sm btn" :class="filters.statut === s.value ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="filter(s.value)">{{ s.label }}</button>
        </div>
        <div class="card overflow-x-auto">
            <table class="data-table">
                <thead><tr><th>Référence</th><th>Client</th><th>Produits</th><th>Date</th><th>Paiement</th><th class="text-right">Montant</th><th>Statut</th></tr></thead>
                <tbody>
                    <tr v-for="o in orders.data" :key="o.id">
                        <td><Link :href="`/fournisseur/commandes/${o.id}`" class="font-bold">{{ o.reference }}</Link></td>
                        <td>{{ o.buyer?.company_name || o.buyer?.name }}<span class="block text-xs text-muted">{{ o.buyer?.phone }}</span></td>
                        <td class="max-w-56 truncate">{{ o.first_item }}<span v-if="o.items_count > 1" class="text-muted"> +{{ o.items_count - 1 }}</span></td>
                        <td class="whitespace-nowrap">{{ formatDate(o.created_at) }}</td>
                        <td class="whitespace-nowrap">{{ o.payment_method_label }}<span class="block text-xs text-muted">{{ o.payment_status_label }}</span></td>
                        <td class="whitespace-nowrap text-right font-bold">{{ fcfa(o.total) }}</td>
                        <td><StatusBadge :status="o.status" :label="o.status_label" /></td>
                    </tr>
                    <tr v-if="!orders.data.length"><td colspan="7" class="py-10 text-center text-muted">Aucune commande.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="orders.links" />
    </DashboardLayout>
</template>
