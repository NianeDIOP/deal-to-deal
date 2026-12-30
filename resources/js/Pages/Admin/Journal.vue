<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate } from '@/utils';

const props = defineProps({ entries: Object, categories: Array, filters: Object });
const type = ref(props.filters.type || '');
const q = ref(props.filters.q || '');
const apply = () => router.get('/admin/journal', { type: type.value || undefined, q: q.value || undefined }, { preserveState: true, preserveScroll: true });
const tones = {
    connexion: 'bg-sky-50 text-sky-800', comptes: 'bg-violet-50 text-violet-800', boutiques: 'bg-emerald-50 text-emerald-800',
    catalogue: 'bg-amber-50 text-amber-800', controle: 'bg-navy-50 text-navy-800', parametres: 'bg-gray-100 text-gray-700',
};
</script>

<template>
    <Head title="Journal d'activité" />
    <DashboardLayout title="Journal d'activité">
        <div class="space-y-4">
            <form class="card flex flex-wrap items-end gap-3 p-4" @submit.prevent="apply">
                <div>
                    <label class="label" for="type">Type</label>
                    <select id="type" v-model="type" class="field" @change="apply">
                        <option value="">Tout</option>
                        <option v-for="c in categories" :key="c.value" :value="c.value">{{ c.label }}</option>
                    </select>
                </div>
                <div class="min-w-[220px] flex-1">
                    <label class="label" for="q">Rechercher</label>
                    <input id="q" v-model="q" class="field" placeholder="Nom, boutique, catégorie…" />
                </div>
                <button class="btn-primary">Filtrer</button>
            </form>

            <div class="card overflow-x-auto">
                <table class="data-table w-full text-left text-sm">
                    <thead><tr><th>Date</th><th>Type</th><th>Action</th><th>Par</th><th>Adresse IP</th></tr></thead>
                    <tbody>
                        <tr v-for="e in entries.data" :key="e.key">
                            <td class="whitespace-nowrap text-xs text-muted">{{ formatDate(e.at, true) }}</td>
                            <td><span class="whitespace-nowrap rounded px-2 py-0.5 text-[11px] font-bold" :class="tones[e.type] || tones.parametres">{{ e.category }}</span></td>
                            <td class="min-w-64">{{ e.summary }}</td>
                            <td class="whitespace-nowrap">{{ e.by }}<span v-if="e.role" class="block text-[11px] text-muted">{{ e.role }}</span></td>
                            <td class="whitespace-nowrap text-xs text-muted">{{ e.ip || '—' }}</td>
                        </tr>
                        <tr v-if="!entries.data.length"><td colspan="5" class="py-8 text-center text-muted">Rien dans le journal pour ce filtre.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="entries.links" />
            <p class="text-xs text-muted">Le journal garde les connexions de l'équipe et des fournisseurs, les connexions refusées (identifiant en partie masqué), les comptes créés ou suspendus, la validation des boutiques, la modération du catalogue et chaque changement de paramètre.</p>
        </div>
    </DashboardLayout>
</template>
