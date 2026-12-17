<script setup>
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate } from '@/utils';

const props = defineProps({ orders: Object, filters: Object, statuses: Array });
const q = ref(props.filters.q || '');
const load = (extra = {}) => router.get('/admin/commandes', { statut: props.filters.statut || undefined, q: q.value || undefined, ...extra }, { preserveState: true });
</script>

<template>
    <Head title="Commandes" />
    <DashboardLayout title="Commandes et paiements">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <button type="button" class="btn-sm btn" :class="!filters.statut ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ statut: undefined })">Toutes</button>
            <button v-for="s in statuses" :key="s.value" type="button" class="btn-sm btn" :class="filters.statut === s.value ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ statut: s.value })">{{ s.label }}</button>
            <form class="ml-auto flex gap-2" @submit.prevent="load()">
                <input v-model="q" type="search" placeholder="Référence" class="field py-1.5" />
                <button class="btn-primary btn-sm"><Icon name="search" :size="14" /></button>
            </form>
        </div>
        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Référence</th><th>Acheteur</th><th>Fournisseur</th><th>Date</th><th>Paiement</th><th class="text-right">Montant</th><th>Statut</th></tr></thead>
                <tbody>
                    <tr v-for="o in orders.data" :key="o.id">
                        <td class="font-bold">{{ o.reference }}</td>
                        <td>{{ o.buyer?.company_name || o.buyer?.name }}<span class="block text-xs text-muted">{{ o.buyer?.phone }}</span></td>
                        <td>{{ o.shop?.name }}</td>
                        <td class="whitespace-nowrap">{{ formatDate(o.created_at) }}</td>
                        <td class="whitespace-nowrap">{{ o.payment_method_label }}<span class="block"><StatusBadge :status="o.payment_status" :label="o.payment_status_label" /></span></td>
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
