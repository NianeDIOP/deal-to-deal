<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import SectionTitle from '@/Components/SectionTitle.vue';
import { formatDate } from '@/utils';

const props = defineProps({ checks: Array, failedJobs: Array });

const tones = {
    ok: ['bg-emerald-500', 'Bon'],
    warn: ['bg-amber-500', 'À surveiller'],
    error: ['bg-red-600', 'À corriger'],
};
const problems = computed(() => props.checks.filter((c) => c.status !== 'ok').length);
const post = (url) => router.post(url, {}, { preserveScroll: true });
</script>

<template>
    <Head title="État du serveur" />
    <DashboardLayout title="État du serveur">
        <div class="space-y-6">
            <div class="card flex flex-wrap items-center justify-between gap-3 p-5">
                <div>
                    <p class="text-lg font-extrabold" :class="problems ? 'text-amber-700' : 'text-emerald-700'">
                        {{ problems ? `${problems} point${problems > 1 ? 's' : ''} à regarder` : 'Tout fonctionne' }}
                    </p>
                    <p class="text-xs text-muted">Vérifié à l'ouverture de cette page. Rechargez-la après une correction.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button class="btn-outline btn-sm" @click="post('/admin/parametres/serveur/relancer')">Relancer les tâches d'arrière-plan</button>
                    <button v-if="failedJobs.length" class="btn-outline btn-sm" @click="post('/admin/parametres/serveur/renvoyer')">Renvoyer les envois échoués</button>
                </div>
            </div>

            <div class="card divide-y divide-line">
                <div v-for="c in checks" :key="c.label" class="flex flex-wrap items-start gap-3 p-4">
                    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full" :class="tones[c.status][0]" :title="tones[c.status][1]"></span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold">{{ c.label }} <span class="font-normal text-muted">· {{ c.value }}</span></p>
                        <p v-if="c.help" class="text-xs" :class="c.status === 'error' ? 'text-red-700' : 'text-amber-800'">{{ c.help }}</p>
                    </div>
                </div>
            </div>

            <div v-if="failedJobs.length" class="card p-5">
                <SectionTitle icon="alert" color="rose" class="mb-3">Derniers envois échoués</SectionTitle>
                <ul class="space-y-2 text-sm">
                    <li v-for="j in failedJobs" :key="j.id"><span class="text-xs text-muted">{{ formatDate(j.at, true) }}</span> · {{ j.error }}</li>
                </ul>
            </div>
        </div>
    </DashboardLayout>
</template>
