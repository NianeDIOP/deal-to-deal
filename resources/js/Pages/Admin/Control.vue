<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Icon from '@/Components/Icon.vue';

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

const shortcuts = [
    { href: '/admin/statistiques', icon: 'eye', label: 'Statistiques et visites', text: 'Visiteurs, appareils, pages et produits les plus vus.' },
    { href: '/admin/referencement', icon: 'globe', label: 'Référencement (SEO)', text: 'Textes de Google, indexation, Search Console.' },
    { href: '/admin/journal', icon: 'list', label: 'Journal d\'activité', text: 'Connexions et actions de l\'équipe.' },
    { href: '/admin/utilisateurs', icon: 'users', label: 'Comptes', text: 'Créer un compte, suspendre, nouveau lien de mot de passe.' },
    { href: '/admin/categories', icon: 'folder', label: 'Catégories', text: 'Activer, masquer, changer les icônes.' },
    { href: '/admin/fournisseurs', icon: 'store', label: 'Boutiques', text: 'Valider, suspendre, boutique officielle.' },
    { href: '/admin/parametres/paiement', icon: 'wallet', label: 'Paiement', text: 'Moyens de paiement, PayDunya ou PayTech, commissions.' },
    { href: '/admin/parametres/messages', icon: 'message', label: 'WhatsApp et SMS', text: 'Envois au téléphone, clés Meta et Orange.' },
    { href: '/admin/parametres/site', icon: 'sliders', label: 'Paramètres du site', text: 'Identité, société, réseaux, pause du site, e-mails, équipe.' },
    { href: '/admin/parametres/serveur', icon: 'server', label: 'État du serveur', text: 'PHP, base, tâches planifiées, file d\'attente.' },
];
</script>

<template>
    <Head title="Centre de contrôle" />
    <DashboardLayout title="Centre de contrôle">
        <div class="space-y-6">
            <section class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
                <Link v-for="s in status" :key="s.label" :href="s.href" class="card p-3 text-ink hover:text-ink">
                    <p class="text-[11px] font-bold uppercase text-muted">{{ s.label }}</p>
                    <p class="mt-1 flex items-center gap-1.5 text-sm font-extrabold" :class="s.ok ? 'text-emerald-700' : 'text-amber-700'">
                        <Icon :name="s.ok ? 'check' : 'alert'" :size="15" /> {{ s.value }}
                    </p>
                </Link>
            </section>

            <section class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <Link v-for="c in counts" :key="c.label" :href="c.href" class="card p-3 text-ink hover:text-ink">
                    <p class="text-xs text-muted">{{ c.label }}</p>
                    <p class="text-xl font-extrabold" :class="c.alert && c.value ? 'text-amber-700' : 'text-navy-900'">{{ c.value }}</p>
                </Link>
            </section>

            <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
                <form class="card space-y-5 p-5" @submit.prevent="save">
                    <div>
                        <h2 class="text-base font-extrabold">Fonctionnalités du site</h2>
                        <p class="text-xs text-muted">Une fonctionnalité fermée disparaît des menus et des pages ; ses adresses renvoient vers l'accueil avec un message. Les données restent : en la rouvrant, tout revient comme avant.</p>
                    </div>
                    <div v-for="[group, list] in groups" :key="group" class="space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-muted">{{ group }}</p>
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
                </form>

                <aside class="space-y-3">
                    <h2 class="text-base font-extrabold">Tout régler</h2>
                    <Link v-for="s in shortcuts" :key="s.href" :href="s.href" class="card flex items-start gap-3 p-3 text-ink hover:text-ink">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-navy-50 text-navy-800"><Icon :name="s.icon" :size="18" /></span>
                        <span class="min-w-0"><span class="block text-sm font-bold">{{ s.label }}</span><span class="block text-xs text-muted">{{ s.text }}</span></span>
                    </Link>
                </aside>
            </div>
        </div>
    </DashboardLayout>
</template>
