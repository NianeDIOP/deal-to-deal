<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate } from '@/utils';

defineProps({ shops: Object, filters: Object, statuses: Array });

const filter = (statut) => router.get('/admin/fournisseurs', statut ? { statut } : {}, { preserveState: true });
const isSuper = usePage().props.auth.user?.is_super_admin;
const setOfficial = (shop) => router.patch(`/admin/fournisseurs/${shop.id}/officielle`, { is_official: !shop.is_official }, { preserveScroll: true });
const setStatus = (shop, status) => router.patch(`/admin/fournisseurs/${shop.id}`, { status }, { preserveScroll: true });
</script>

<template>
    <Head title="Fournisseurs" />
    <DashboardLayout title="Validation des fournisseurs">
        <div class="mb-4 flex flex-wrap gap-2">
            <button type="button" class="btn-sm btn" :class="!filters.statut ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="filter(null)">Tous</button>
            <button v-for="s in statuses" :key="s.value" type="button" class="btn-sm btn" :class="filters.statut === s.value ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="filter(s.value)">{{ s.label }}</button>
        </div>
        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Boutique</th><th>Responsable</th><th>Ville</th><th>Produits</th><th>Inscrit le</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="s in shops.data" :key="s.id">
                        <td class="font-bold">{{ s.name }} <span v-if="s.is_official" class="rounded bg-gold-500 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-navy-950">Officiel</span><span v-if="s.ninea" class="block text-xs font-normal text-muted">NINEA {{ s.ninea }}</span></td>
                        <td>{{ s.owner?.name }}<span class="block text-xs text-muted">{{ s.owner?.email }} · {{ s.owner?.phone }}</span></td>
                        <td>{{ s.city }}</td>
                        <td>{{ s.products_count }}</td>
                        <td class="whitespace-nowrap">{{ formatDate(s.created_at) }}</td>
                        <td><StatusBadge :status="s.status" :label="s.status_label" /></td>
                        <td class="whitespace-nowrap text-right">
                            <button v-if="s.status !== 'valide'" type="button" class="btn-primary btn-sm" @click="setStatus(s, 'valide')">Valider</button>
                            <button v-if="s.status !== 'suspendu'" type="button" class="btn-danger btn-sm ml-2" @click="setStatus(s, 'suspendu')">Suspendre</button>
                            <button v-if="isSuper" type="button" class="btn-outline btn-sm ml-2" :title="s.is_official ? 'Retirer le badge Officiel' : 'Boutique officielle de DEAL TO DEAL'" @click="setOfficial(s)">{{ s.is_official ? 'Retirer officiel' : 'Officielle' }}</button>
                        </td>
                    </tr>
                    <tr v-if="!shops.data.length"><td colspan="7" class="py-10 text-center text-muted">Aucun fournisseur.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="shops.links" />
    </DashboardLayout>
</template>
