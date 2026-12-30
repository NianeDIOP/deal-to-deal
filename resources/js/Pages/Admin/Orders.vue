<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate } from '@/utils';

const props = defineProps({ orders: Object, filters: Object, statuses: Array, toCollect: Object });
const q = ref(props.filters.q || '');
const load = (extra = {}) => router.get('/admin/commandes', { statut: props.filters.statut || undefined, q: q.value || undefined, ...extra }, { preserveState: true });
</script>

<template>
    <Head title="Commandes" />
    <DashboardLayout title="Commandes et paiements">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <button type="button" class="btn-sm btn" :class="!filters.statut ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ statut: undefined })">Toutes</button>
            <button v-for="s in statuses" :key="s.value" type="button" class="btn-sm btn" :class="filters.statut === s.value ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ statut: s.value })">{{ s.label }}</button>
            <button type="button" class="btn-sm btn" :class="filters.statut === toCollect.value ? 'bg-gold-500 text-navy-900' : 'border border-gold-500 bg-white'" @click="load({ statut: toCollect.value })">
                Argent de la livraison à recevoir<span v-if="toCollect.count" class="ml-1 rounded-full bg-navy-900 px-1.5 text-[11px] text-white">{{ toCollect.count }}</span>
            </button>
            <form class="ml-auto flex gap-2" @submit.prevent="load()">
                <input v-model="q" type="search" placeholder="Référence" class="field py-1.5" />
                <button class="btn-primary btn-sm"><Icon name="search" :size="14" /></button>
            </form>
        </div>
        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Référence</th><th>Acheteur</th><th>Fournisseur</th><th>Date</th><th>Paiement</th><th class="text-right">Montant</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="o in orders.data" :key="o.id">
                        <td class="whitespace-nowrap font-bold"><Link :href="`/admin/commandes/${o.id}`" class="text-navy-900 hover:underline">{{ o.reference }}</Link></td>
                        <td class="min-w-36">{{ o.buyer?.company_name || o.buyer?.name }}<span class="block text-xs text-muted">{{ o.buyer?.phone }}</span></td>
                        <td class="min-w-32">{{ o.shop?.name }}</td>
                        <td class="whitespace-nowrap">{{ formatDate(o.created_at) }}</td>
                        <td class="whitespace-nowrap">{{ o.payment_method_label }}<span class="block"><StatusBadge :status="o.payment_status" :label="o.payment_status_label" /></span></td>
                        <td class="whitespace-nowrap text-right font-bold">{{ fcfa(o.total) }}</td>
                        <td><StatusBadge :status="o.status" :label="o.status_label" /></td>
                        <td><Link :href="`/admin/commandes/${o.id}`" class="btn-outline btn-sm whitespace-nowrap">Ouvrir</Link></td>
                    </tr>
                    <tr v-if="!orders.data.length"><td colspan="8" class="py-10 text-center text-muted">Aucune commande.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="orders.links" />
    </DashboardLayout>
</template>
