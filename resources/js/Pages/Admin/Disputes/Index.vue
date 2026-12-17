<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import DisputeList from '@/Components/DisputeList.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({ disputes: Object, filter: String, stats: Object, reasons: Array });
const tabs = computed(() => [
    { value: null, label: `Ouvertes (${props.stats.open})` }, { value: 'retard', label: `Hors délai (${props.stats.late})` },
    { value: 'mediation', label: `En médiation (${props.stats.mediation})` }, { value: 'clos', label: 'Closes' },
]);
const total = computed(() => props.reasons.reduce((sum, r) => sum + r.count, 0));
</script>

<template>
    <Head title="Réclamations" />
    <DashboardLayout title="Réclamations">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Réclamations ouvertes</p><p class="mt-1 text-2xl font-extrabold">{{ stats.open }}</p><p class="text-xs" :class="stats.late ? 'font-bold text-red-700' : 'text-muted'">dont {{ stats.late }} hors délai</p></div>
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Taux de réclamation</p><p class="mt-1 text-2xl font-extrabold">{{ stats.rate === null ? '—' : `${String(stats.rate).replace('.', ',')} %` }}</p><p class="text-xs text-muted">des commandes expédiées, 30 jours</p></div>
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Délai de résolution</p><p class="mt-1 text-2xl font-extrabold">{{ stats.hours === null ? '—' : `${stats.hours} h` }}</p><p class="text-xs text-muted">objectif 72 h</p></div>
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Décisions en faveur de l'acheteur</p><p class="mt-1 text-2xl font-extrabold">{{ stats.buyer_share === null ? '—' : `${stats.buyer_share} %` }}</p><p class="text-xs text-muted">sur {{ stats.resolved }} dossier{{ stats.resolved > 1 ? 's' : '' }}, 30 jours</p></div>
        </div>
        <div class="mt-6 grid items-start gap-4 xl:grid-cols-[minmax(0,1fr)_320px]">
            <div class="space-y-4">
                <div class="flex flex-wrap gap-2"><Link v-for="t in tabs" :key="t.label" :href="t.value ? `/admin/reclamations?filtre=${t.value}` : '/admin/reclamations'" class="btn btn-sm" :class="filter === t.value ? 'bg-navy-900 text-white hover:text-white' : 'border border-line bg-white text-ink'">{{ t.label }}</Link></div>
                <DisputeList :disputes="disputes.data" base-url="/admin/reclamations" show-parties empty="Aucun dossier dans cette liste." />
                <Pagination :links="disputes.links" />
            </div>
            <section v-if="reasons.length" class="card space-y-3 p-5">
                <h2 class="font-extrabold">Motifs sur 30 jours</h2>
                <div v-for="r in reasons" :key="r.label" class="text-xs"><p class="mb-1 flex justify-between gap-2 font-semibold"><span>{{ r.label }}</span><span>{{ Math.round(r.count / total * 100) }} %</span></p><div class="h-2 overflow-hidden rounded-full bg-line/70"><div class="h-full rounded-full bg-navy-600" :style="{ width: `${r.count / total * 100}%` }" /></div></div>
            </section>
        </div>
    </DashboardLayout>
</template>
