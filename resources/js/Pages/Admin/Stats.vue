<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Icon from '@/Components/Icon.vue';
import StatCard from '@/Components/StatCard.vue';
import CardHeader from '@/Components/CardHeader.vue';
import { chip } from '@/Components/colors';
import { fcfa, formatNumber } from '@/utils';

const props = defineProps({
    days: Number, periods: Array, tracking: Boolean, totals: Object, series: Array, devices: Array,
    pages: Array, products: Array, searches: Array, referrers: Array, business: Array, site: String,
});

const max = computed(() => Math.max(1, ...props.series.map((d) => d.visitors)));
const hover = ref(null);
const dayLabel = (d) => new Date(d + 'T12:00:00').toLocaleDateString('fr-FR', { weekday: 'short', day: 'numeric', month: 'short' });
const shortDay = (d) => new Date(d + 'T12:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' });
const trend = computed(() => {
    if (!props.totals.previous) return null;
    return Math.round(((props.totals.visitors - props.totals.previous) * 100) / props.totals.previous);
});
const deviceTotal = computed(() => props.devices.reduce((s, d) => s + d.visitors, 0) || 1);
const deviceIcon = { mobile: 'smartphone', tablette: 'smartphone', ordinateur: 'monitor' };

const encoded = computed(() => encodeURIComponent(props.site));
const tools = computed(() => [
    { label: 'Vitesse sur téléphone', text: 'Google PageSpeed Insights, version mobile.', href: `https://pagespeed.web.dev/analysis?url=${encoded.value}&form_factor=mobile`, icon: 'smartphone' },
    { label: 'Vitesse sur ordinateur', text: 'Google PageSpeed Insights, version ordinateur.', href: `https://pagespeed.web.dev/analysis?url=${encoded.value}&form_factor=desktop`, icon: 'monitor' },
    { label: 'Google Search Console', text: 'Pages indexées, recherches qui mènent au site, erreurs.', href: `https://search.google.com/search-console?resource_id=${encoded.value}`, icon: 'search' },
    { label: 'Pages déjà dans Google', text: 'Recherche « site: » sur Google.', href: `https://www.google.com/search?q=site:${props.site.replace(/^https?:\/\//, '').replace(/\/$/, '')}`, icon: 'globe' },
    { label: 'Bing Webmaster Tools', text: 'Le même suivi pour Bing.', href: 'https://www.bing.com/webmasters', icon: 'globe' },
    { label: 'Aperçu des partages', text: 'Ce que montrent Facebook et WhatsApp d\'un lien.', href: `https://developers.facebook.com/tools/debug/?q=${encoded.value}`, icon: 'share' },
]);
</script>

<template>
    <Head title="Statistiques et visites" />
    <DashboardLayout title="Statistiques et visites" subtitle="Visiteurs, appareils, pages vues et activité commerciale">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-1 rounded-lg border border-line bg-white p-1" role="group" aria-label="Période">
                    <Link v-for="p in periods" :key="p" :href="`/admin/statistiques?jours=${p}`" preserve-scroll
                        class="rounded-md px-3 py-1.5 text-sm font-bold" :class="p === days ? 'bg-navy-900 text-white hover:text-white' : 'text-ink hover:bg-navy-50 hover:text-ink'">{{ p }} jours</Link>
                </div>
                <p v-if="!tracking" class="flex items-center gap-1.5 rounded-lg bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800">
                    <Icon name="alert" :size="14" /> Le comptage des visites est fermé. <Link href="/admin/controle" class="underline">Le rouvrir</Link>
                </p>
            </div>

            <section class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                <StatCard :label="`Visiteurs (${days} jours)`" icon="users" color="blue" :value="formatNumber(totals.visitors)"
                    :hint="trend !== null ? `${trend >= 0 ? '+' : ''}${trend} % par rapport aux ${days} jours d'avant` : 'Pas de période précédente à comparer'" :tone="trend === null ? '' : trend >= 0 ? 'good' : 'danger'" />
                <StatCard label="Pages vues" icon="eye" color="sky" :value="formatNumber(totals.views)" :hint="`${totals.visitors ? (totals.views / totals.visitors).toFixed(1).replace('.', ',') : 0} page(s) par visiteur`" />
                <StatCard label="Visiteurs aujourd'hui" icon="calendar" color="emerald" :value="formatNumber(totals.today)" hint="Depuis minuit" />
                <StatCard label="Sur téléphone ou tablette" icon="smartphone" color="violet" :value="`${totals.mobile_share} %`" hint="des pages vues" />
            </section>

            <section class="card overflow-hidden">
                <CardHeader title="Visiteurs par jour" icon="chart" color="blue">
                    <p class="text-xs text-muted" aria-live="polite">
                        <template v-if="hover">{{ dayLabel(hover.day) }} : <b class="text-ink">{{ hover.visitors }} visiteur{{ hover.visitors > 1 ? 's' : '' }}</b>, {{ hover.views }} page{{ hover.views > 1 ? 's' : '' }} vue{{ hover.views > 1 ? 's' : '' }}</template>
                        <template v-else>Survolez une barre pour le détail du jour.</template>
                    </p>
                </CardHeader>
                <div class="px-4 pt-4"><div class="flex h-48 items-end gap-[2px] border-b border-line" @mouseleave="hover = null">
                    <button v-for="d in series" :key="d.day" type="button" class="group flex h-full min-w-0 flex-1 items-end" :aria-label="`${dayLabel(d.day)} : ${d.visitors} visiteurs`"
                        @mouseenter="hover = d" @focus="hover = d">
                        <span class="block w-full rounded-t-[4px] transition-colors" :class="hover === d ? 'bg-gold-500' : 'bg-navy-800 group-hover:bg-gold-500'"
                            :style="{ height: d.visitors ? `${Math.max(2, (d.visitors / max) * 100)}%` : '2px', opacity: d.visitors ? 1 : 0.25 }"></span>
                    </button>
                </div>
                <div class="mt-1 flex justify-between text-[11px] text-muted"><span>{{ shortDay(series[0].day) }}</span><span>max. {{ max }} visiteurs</span><span>{{ shortDay(series[series.length - 1].day) }}</span></div></div>
                <div class="h-4"></div>
            </section>

            <div class="grid gap-4 lg:grid-cols-2">
                <section class="card overflow-hidden">
                    <CardHeader title="Appareils des visiteurs" icon="monitor" color="violet" />
                    <div class="p-4">
                    <p v-if="!devices.length" class="text-sm text-muted">Pas encore de visite sur la période.</p>
                    <div v-for="d in devices" :key="d.label" class="mb-3">
                        <div class="mb-1 flex items-center justify-between text-sm">
                            <span class="flex items-center gap-2 font-bold capitalize"><Icon :name="deviceIcon[d.label] || 'monitor'" :size="15" /> {{ d.label }}</span>
                            <span class="text-muted">{{ d.visitors }} visiteur{{ d.visitors > 1 ? 's' : '' }} · {{ Math.round((d.visitors * 100) / deviceTotal) }} %</span>
                        </div>
                        <div class="h-2 rounded-full bg-navy-50"><div class="h-2 rounded-full bg-navy-800" :style="{ width: `${(d.visitors * 100) / deviceTotal}%` }"></div></div>
                    </div>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <CardHeader title="Activité commerciale" :subtitle="`Sur les ${days} derniers jours`" icon="wallet" color="emerald" />
                    <div class="grid grid-cols-2 gap-3 p-4">
                        <div v-for="b in business" :key="b.label" class="rounded-lg bg-[#F7F8FA] p-3">
                            <p class="text-xs text-muted">{{ b.label }}</p>
                            <p class="text-lg font-extrabold text-navy-900">{{ b.money ? fcfa(b.value) : formatNumber(b.value) }}</p>
                        </div>
                    </div>
                </section>

                <section v-for="block in [
                    { title: 'Pages les plus vues', icon: 'list', color: 'blue', rows: pages, name: (r) => r.label, empty: 'Pas encore de visite.' },
                    { title: 'Produits les plus vus', icon: 'box', color: 'amber', rows: products, name: (r) => r.name, link: (r) => r.label, empty: 'Aucun produit vu sur la période.' },
                    { title: 'Recherches des visiteurs', icon: 'search', color: 'violet', rows: searches, name: (r) => `« ${r.label} »`, empty: 'Aucune recherche sur la période.' },
                    { title: 'Sites d\'où viennent les visiteurs', icon: 'share', color: 'teal', rows: referrers, name: (r) => r.label, empty: 'Visiteurs venus directement (adresse tapée, application, favoris).' },
                ]" :key="block.title" class="card overflow-hidden">
                    <CardHeader :title="block.title" :icon="block.icon" :color="block.color" />
                    <p v-if="!block.rows.length" class="p-4 text-sm text-muted">{{ block.empty }}</p>
                    <table v-else class="w-full text-left text-[13px]">
                        <thead class="bg-[#F7F8FA] text-[11px] font-bold uppercase text-muted"><tr><th class="px-4 py-2">Nom</th><th class="px-2 py-2 text-right">Vues</th><th class="px-4 py-2 text-right">Visiteurs</th></tr></thead>
                        <tbody>
                            <tr v-for="r in block.rows" :key="r.label" class="border-t border-line">
                                <td class="max-w-0 truncate px-4 py-2">
                                    <a v-if="block.link" :href="block.link(r)" target="_blank" class="font-semibold">{{ block.name(r) }}</a>
                                    <span v-else>{{ block.name(r) }}</span>
                                </td>
                                <td class="whitespace-nowrap px-2 py-2 text-right font-bold">{{ formatNumber(r.views) }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right text-muted">{{ formatNumber(r.visitors) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </section>
            </div>

            <section class="card overflow-hidden">
                <CardHeader title="Analyser le site sur téléphone et ordinateur" icon="smartphone" color="indigo"
                    subtitle="Outils gratuits de Google, Bing et Facebook, dans un nouvel onglet. La vitesse sur téléphone compte le plus (3G, 4G)." />
                <div class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                    <a v-for="t in tools" :key="t.label" :href="t.href" target="_blank" rel="noopener" class="flex items-start gap-3 rounded-xl border border-line p-3 text-ink transition hover:-translate-y-0.5 hover:border-navy-100 hover:text-ink hover:shadow-md">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg" :class="chip(t.color || 'indigo')"><Icon :name="t.icon" :size="18" /></span>
                        <span class="min-w-0"><span class="block text-sm font-bold">{{ t.label }}</span><span class="block text-xs text-muted">{{ t.text }}</span></span>
                    </a>
                </div>
            </section>

            <p class="text-xs text-muted">Les visites sont comptées par le site lui-même, sans cookie ni publicité. Les robots, l'équipe d'administration et les aperçus de liens ne sont pas comptés. Un visiteur est reconnu le jour même seulement : quelqu'un qui revient trois jours compte pour trois.</p>
        </div>
    </DashboardLayout>
</template>
