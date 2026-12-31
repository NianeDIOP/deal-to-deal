<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Icon from '@/Components/Icon.vue';
import StatCard from '@/Components/StatCard.vue';
import CardHeader from '@/Components/CardHeader.vue';
import { chip } from '@/Components/colors';

const props = defineProps({ features: Array, status: Array, counts: Array });

const form = useForm({
    features: Object.fromEntries(props.features.map((f) => [f.key, f.on])),
    current_password: '',
});
const groups = computed(() => {
    const out = {};
    props.features.forEach((f) => { (out[f.group] ||= []).push(f); });
    return Object.entries(out);
});
const changed = computed(() => props.features.filter((f) => form.features[f.key] !== f.on));
const save = () => form.put('/admin/controle', { preserveScroll: true, onFinish: () => form.reset('current_password') });

// Icône et couleur de chaque carte, d'après son libellé.
const looks = {
    'Site': ['home', 'blue'], 'Inscriptions': ['users', 'violet'], 'Paiement en ligne': ['wallet', 'emerald'], 'WhatsApp et SMS': ['message', 'green'],
    'E-mails': ['send', 'sky'], 'Moteurs de recherche': ['globe', 'teal'],
    'Visites aujourd\'hui': ['eye', 'sky'], 'Acheteurs': ['users', 'violet'], 'Fournisseurs validés': ['store', 'teal'], 'Boutiques à valider': ['shield', 'amber'],
    'Produits à modérer': ['box', 'amber'], 'Réclamations ouvertes': ['alert', 'rose'], 'Commandes aujourd\'hui': ['truck', 'indigo'], 'Catégories actives': ['folder', 'orange'],
};
const look = (label) => looks[label] || ['chart', 'slate'];
const groupIcons = { Vente: ['cart', 'indigo'], 'Échanges': ['message', 'sky'], Vitrine: ['store', 'teal'], Technique: ['server', 'slate'], Comptes: ['key', 'violet'] };

const shortcuts = [
    { href: '/admin/statistiques', icon: 'eye', color: 'sky', label: 'Statistiques et visites', text: 'Visiteurs, appareils, pages et produits les plus vus.' },
    { href: '/admin/referencement', icon: 'globe', color: 'emerald', label: 'Référencement (SEO)', text: 'Textes de Google, indexation, Search Console.' },
    { href: '/admin/journal', icon: 'list', color: 'slate', label: 'Journal d\'activité', text: 'Connexions et actions de l\'équipe.' },
    { href: '/admin/utilisateurs', icon: 'users', color: 'violet', label: 'Comptes', text: 'Créer un compte, suspendre, nouveau lien de mot de passe.' },
    { href: '/admin/categories', icon: 'folder', color: 'orange', label: 'Catégories', text: 'Activer, masquer, changer les icônes.' },
    { href: '/admin/fournisseurs', icon: 'store', color: 'teal', label: 'Boutiques', text: 'Valider, suspendre, boutique officielle.' },
    { href: '/admin/parametres/paiement', icon: 'wallet', color: 'emerald', label: 'Paiement', text: 'Moyens de paiement, PayDunya ou PayTech, commissions.' },
    { href: '/admin/parametres/messages', icon: 'message', color: 'green', label: 'WhatsApp et SMS', text: 'Envois au téléphone, clés Meta et Orange.' },
    { href: '/admin/parametres/site', icon: 'sliders', color: 'slate', label: 'Paramètres du site', text: 'Identité, société, réseaux, pause du site, e-mails, équipe.' },
    { href: '/admin/parametres/serveur', icon: 'server', color: 'slate', label: 'État du serveur', text: 'PHP, base, tâches planifiées, file d\'attente.' },
];
</script>

<template>
    <Head title="Centre de contrôle" />
    <DashboardLayout title="Centre de contrôle" subtitle="État du site, chiffres du jour et interrupteurs de toutes les fonctionnalités">
        <div class="space-y-4">
            <section class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                <Link v-for="s in status" :key="s.label" :href="s.href" class="card flex flex-col gap-2 p-3 text-ink transition hover:-translate-y-0.5 hover:text-ink hover:shadow-md">
                    <span class="flex items-center gap-2">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg" :class="chip(look(s.label)[1])"><Icon :name="look(s.label)[0]" :size="16" /></span>
                        <span class="min-w-0 text-xs font-semibold leading-tight text-muted">{{ s.label }}</span>
                    </span>
                    <span class="inline-flex w-fit items-center gap-1 rounded-full px-2 py-0.5 text-xs font-bold" :class="s.ok ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-800'">
                        <Icon :name="s.ok ? 'check' : 'alert'" :size="13" /> {{ s.value }}
                    </span>
                </Link>
            </section>

            <section class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <StatCard v-for="c in counts" :key="c.label" :label="c.label" :value="c.value" :href="c.href" :icon="look(c.label)[0]" :color="look(c.label)[1]"
                    :value-class="c.alert && c.value ? 'text-amber-700' : ''" />
            </section>

            <div class="grid gap-4 xl:grid-cols-[1fr_360px]">
                <form class="card overflow-hidden" @submit.prevent="save">
                    <CardHeader title="Fonctionnalités du site" icon="toggle" color="blue"
                        subtitle="Une fonctionnalité fermée disparaît des menus et des pages. Les données restent : en la rouvrant, tout revient." />
                    <div class="space-y-5 p-4 sm:p-5">
                    <div v-for="[group, list] in groups" :key="group" class="space-y-2">
                        <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-muted">
                            <span class="grid h-6 w-6 place-items-center rounded-md" :class="chip((groupIcons[group] || ['', 'slate'])[1])"><Icon :name="(groupIcons[group] || ['chart'])[0]" :size="13" /></span> {{ group }}
                        </p>
                        <label v-for="f in list" :key="f.key" class="flex cursor-pointer items-start gap-3 rounded-lg border p-3"
                            :class="form.features[f.key] ? 'border-line' : 'border-amber-300 bg-amber-50'">
                            <input v-model="form.features[f.key]" type="checkbox" class="peer sr-only" />
                            <span class="relative mt-0.5 h-5 w-9 shrink-0 rounded-full transition-colors" :class="form.features[f.key] ? 'bg-emerald-600' : 'bg-gray-300'" aria-hidden="true">
                                <span class="absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition-all" :class="form.features[f.key] ? 'left-[18px]' : 'left-0.5'"></span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex flex-wrap items-center gap-2 text-sm font-bold">
                                    {{ f.label }}
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-extrabold uppercase" :class="form.features[f.key] ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-100 text-amber-800'">{{ form.features[f.key] ? 'Ouverte' : 'Fermée' }}</span>
                                </span>
                                <span class="mt-0.5 block text-xs text-muted">{{ f.help }}</span>
                            </span>
                        </label>
                    </div>
                    <div class="flex flex-wrap items-end gap-3 border-t border-line pt-4">
                        <div class="min-w-[220px] flex-1">
                            <label class="label" for="current_password">Votre mot de passe, pour confirmer</label>
                            <input id="current_password" v-model="form.current_password" type="password" autocomplete="current-password" class="field" required />
                            <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
                        </div>
                        <button class="btn-primary" :disabled="form.processing || !changed.length">
                            {{ changed.length ? `Enregistrer (${changed.length} changement${changed.length > 1 ? 's' : ''})` : 'Aucun changement' }}
                        </button>
                    </div>
                    </div>
                </form>

                <aside class="space-y-3">
                    <h2 class="flex items-center gap-2 text-[15px] font-extrabold"><span class="grid h-8 w-8 place-items-center rounded-lg" :class="chip('gold')"><Icon name="sliders" :size="16" /></span> Tout régler</h2>
                    <Link v-for="s in shortcuts" :key="s.href" :href="s.href" class="card flex items-start gap-3 p-3 text-ink transition hover:-translate-y-0.5 hover:text-ink hover:shadow-md">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg" :class="chip(s.color)"><Icon :name="s.icon" :size="18" /></span>
                        <span class="min-w-0"><span class="block text-sm font-bold">{{ s.label }}</span><span class="block text-xs text-muted">{{ s.text }}</span></span>
                    </Link>
                </aside>
            </div>
        </div>
    </DashboardLayout>
</template>
