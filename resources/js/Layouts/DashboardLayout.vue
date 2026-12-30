<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import Icon from '@/Components/Icon.vue';
import FlashMessages from '@/Components/FlashMessages.vue';
import { chip } from '@/Components/colors';

defineProps({ title: { type: String, default: '' }, subtitle: { type: String, default: '' } });

const page = usePage();
const user = computed(() => page.props.auth.user);
const role = computed(() => (user.value?.role === 'admin' ? 'admin' : user.value?.role === 'fournisseur' ? 'fournisseur' : 'acheteur'));
const open = ref(false);
const menu = ref('');
watch(() => page.url, () => { open.value = false; menu.value = ''; });

// Menu groupé, une couleur par entrée (comme les pastilles d'AVI-SOW).
const groups = {
    admin: [
        { label: 'Pilotage', items: [
            { href: '/admin', label: 'Vue d\'ensemble', icon: 'chart', color: 'blue', exact: true, short: 'Accueil' },
            { href: '/admin/commandes', label: 'Commandes', icon: 'truck', color: 'indigo', short: 'Ventes' },
            { href: '/admin/reversements', label: 'Reversements', icon: 'wallet', color: 'emerald', badge: 'payoutsToMake' },
            { href: '/admin/reclamations', label: 'Réclamations', icon: 'alert', color: 'rose', badge: 'disputesToHandle' },
        ] },
        { label: 'Catalogue', items: [
            { href: '/admin/fournisseurs', label: 'Fournisseurs', icon: 'store', color: 'teal', short: 'Boutiques' },
            { href: '/admin/produits', label: 'Modération catalogue', icon: 'box', color: 'amber', short: 'Produits' },
            { href: '/admin/categories', label: 'Catégories', icon: 'folder', color: 'orange' },
            { href: '/admin/avis', label: 'Avis', icon: 'star', color: 'yellow' },
        ] },
        { label: 'Comptes', items: [
            { href: '/admin/utilisateurs', label: 'Utilisateurs', icon: 'users', color: 'violet' },
        ] },
        { label: 'Super administrateur', super: true, items: [
            { href: '/admin/controle', label: 'Centre de contrôle', icon: 'toggle', color: 'blue' },
            { href: '/admin/statistiques', label: 'Statistiques et visites', icon: 'eye', color: 'sky' },
            { href: '/admin/referencement', label: 'Référencement (SEO)', icon: 'globe', color: 'emerald' },
            { href: '/admin/journal', label: 'Journal d\'activité', icon: 'list', color: 'slate' },
        ] },
        { label: 'Paramètres', super: true, items: [
            { href: '/admin/parametres/site', label: 'Paramètres du site', icon: 'sliders', color: 'slate' },
            { href: '/admin/parametres/paiement', label: 'Paramètres de paiement', icon: 'wallet', color: 'emerald' },
            { href: '/admin/parametres/messages', label: 'WhatsApp et SMS', icon: 'message', color: 'green' },
            { href: '/admin/parametres/serveur', label: 'État du serveur', icon: 'server', color: 'slate' },
        ] },
    ],
    fournisseur: [
        { label: 'Pilotage', items: [
            { href: '/fournisseur', label: 'Tableau de bord', icon: 'chart', color: 'blue', exact: true, short: 'Accueil' },
            { href: '/fournisseur/boutique', label: 'Ma boutique', icon: 'store', color: 'teal' },
        ] },
        { label: 'Ventes', items: [
            { href: '/fournisseur/produits', label: 'Produits et stock', icon: 'box', color: 'amber', short: 'Produits' },
            { href: '/fournisseur/commandes', label: 'Commandes', icon: 'truck', color: 'indigo', short: 'Ventes' },
            { href: '/fournisseur/reversements', label: 'Mes reversements', icon: 'wallet', color: 'emerald' },
        ] },
        { label: 'Clients', items: [
            { href: '/fournisseur/demandes-de-devis', label: 'Demandes de devis', icon: 'quote', color: 'violet', badge: 'quotesToAnswer', feature: 'quotes', short: 'Devis' },
            { href: '/fournisseur/messages', label: 'Messages', icon: 'message', color: 'sky', badge: 'unreadMessages', feature: 'messaging' },
            { href: '/fournisseur/reclamations', label: 'Réclamations', icon: 'alert', color: 'rose', badge: 'disputesToHandle' },
            { href: '/fournisseur/avis', label: 'Avis clients', icon: 'star', color: 'yellow', badge: 'reviewsToAnswer', feature: 'reviews' },
        ] },
    ],
    acheteur: [
        { label: 'Mes achats', items: [
            { href: '/mes-commandes', label: 'Mes commandes', icon: 'truck', color: 'indigo', short: 'Achats' },
            { href: '/panier', label: 'Mon panier', icon: 'cart', color: 'amber', badge: 'cartCount', feature: 'orders', short: 'Panier' },
            { href: '/demandes-de-devis', label: 'Demandes de devis', icon: 'quote', color: 'violet', feature: 'quotes', short: 'Devis' },
        ] },
        { label: 'Échanges', items: [
            { href: '/messages', label: 'Messages', icon: 'message', color: 'sky', badge: 'unreadMessages', feature: 'messaging' },
            { href: '/reclamations', label: 'Réclamations', icon: 'alert', color: 'rose' },
        ] },
        { label: 'Acheter', items: [
            { href: '/catalogue', label: 'Catalogue', icon: 'grid', color: 'blue' },
            { href: '/fournisseurs', label: 'Fournisseurs', icon: 'store', color: 'teal', feature: 'shops_directory' },
        ] },
    ],
};
// Barre du bas sur téléphone : 4 raccourcis, puis « Plus » ouvre le menu complet.
const bottom = {
    admin: ['/admin', '/admin/commandes', '/admin/fournisseurs', '/admin/produits'],
    fournisseur: ['/fournisseur', '/fournisseur/produits', '/fournisseur/commandes', '/fournisseur/messages'],
    acheteur: ['/mes-commandes', '/panier', '/messages', '/catalogue'],
};

const visible = (item) => !item.feature || page.props.features?.[item.feature] !== false;
const sections = computed(() => (groups[role.value] || [])
    .filter((g) => !g.super || user.value?.is_super_admin)
    .map((g) => ({ ...g, items: g.items.filter(visible) }))
    .filter((g) => g.items.length));
const flat = computed(() => sections.value.flatMap((g) => g.items));
const isActive = (item) => {
    const url = page.url.split('?')[0];
    return item.exact ? url === item.href : url === item.href || url.startsWith(item.href + '/');
};
const current = computed(() => flat.value.filter(isActive).sort((a, b) => b.href.length - a.href.length)[0] || null);
const tabs = computed(() => (bottom[role.value] || []).map((h) => flat.value.find((i) => i.href === h)).filter(Boolean));

const alerts = computed(() => flat.value.filter((i) => i.badge && page.props[i.badge]).map((i) => ({ ...i, count: page.props[i.badge] })));
const alertCount = computed(() => alerts.value.filter((a) => a.badge !== 'cartCount').reduce((n, a) => n + a.count, 0));

const spaceLabel = computed(() => ({ admin: 'Administration', fournisseur: 'Espace fournisseur', acheteur: 'Mon espace acheteur' })[role.value]);
const roleLabel = computed(() => (user.value?.is_super_admin ? 'Super administrateur' : { admin: 'Administrateur', fournisseur: 'Fournisseur', acheteur: 'Acheteur' }[role.value]));
const initials = computed(() => (user.value?.name || '?').trim().split(/\s+/).filter(Boolean).map((w) => w[0]).filter((c, i, a) => i === 0 || i === a.length - 1).join('').toUpperCase());
const today = new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const toggle = (name) => { menu.value = menu.value === name ? '' : name; };

// Groupes du menu repliables : le choix est gardé sur l'appareil ; le groupe de la page ouverte reste visible.
const folded = ref(JSON.parse((typeof localStorage !== 'undefined' && localStorage.getItem('menu.folded')) || '[]'));
const isOpen = (g) => !folded.value.includes(g.label) || g.items.some((i) => i === current.value);
const fold = (g) => {
    folded.value = isOpen(g) ? [...folded.value, g.label] : folded.value.filter((l) => l !== g.label);
    localStorage.setItem('menu.folded', JSON.stringify(folded.value));
};

// Sur ordinateur, le menu peut se réduire aux seules icônes.
const slim = ref(typeof localStorage !== 'undefined' && localStorage.getItem('menu.slim') === '1');
const toggleSlim = () => { slim.value = !slim.value; localStorage.setItem('menu.slim', slim.value ? '1' : '0'); };
</script>

<template>
    <div class="min-h-screen bg-page lg:flex">
        <!-- Barre latérale -->
        <aside class="fixed inset-y-0 left-0 z-50 flex h-dvh w-[264px] shrink-0 -translate-x-full flex-col border-r border-line bg-white transition-[transform,width] duration-200 lg:sticky lg:top-0 lg:translate-x-0" :class="{ 'translate-x-0 shadow-2xl': open, 'lg:w-[76px]': slim }">
            <div class="flex shrink-0 items-center gap-3 border-b border-line px-4 py-3.5">
                <Link href="/" class="flex min-w-0 items-center gap-3 text-ink hover:text-ink" aria-label="DEAL TO DEAL, accueil">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-line bg-white"><img src="/images/logo-sac.svg" alt="" class="h-8 w-8 object-contain" /></span>
                    <span class="min-w-0 leading-tight" :class="slim && 'lg:hidden'">
                        <strong class="block text-[15px] font-extrabold tracking-tight">DEAL <span class="rounded bg-gold-500 px-1 text-[10px] text-navy-950 align-middle">TO</span> DEAL</strong>
                        <span class="block truncate text-[11.5px] font-medium text-muted">{{ spaceLabel }}</span>
                    </span>
                </Link>
                <button class="ml-auto grid h-8 w-8 place-items-center rounded-lg text-muted hover:bg-page lg:hidden" aria-label="Fermer le menu" @click="open = false"><Icon name="x" :size="18" /></button>
            </div>
            <nav class="hover-scrollbar min-h-0 flex-1 overflow-y-auto px-3 pb-4">
                <template v-for="g in sections" :key="g.label">
                    <button type="button" class="flex w-full items-center gap-2 rounded-lg px-2 pb-1.5 pt-5 text-left text-[11px] font-bold uppercase tracking-wider text-muted hover:text-ink" :class="slim && 'lg:hidden'"
                        :aria-expanded="isOpen(g)" @click="fold(g)">
                        <span class="flex-1">{{ g.label }}</span>
                        <span v-if="!isOpen(g) && g.items.some((i) => i.badge && page.props[i.badge])" class="h-2 w-2 rounded-full bg-red-500" title="Des éléments attendent"></span>
                        <Icon name="chevron" :size="13" class="transition-transform" :class="isOpen(g) ? 'rotate-90' : ''" />
                    </button>
                    <div v-if="slim" class="mx-2 my-2 hidden h-px bg-line lg:block" />
                    <Link v-for="item in g.items" v-show="isOpen(g) || slim" :key="item.href" :href="item.href" :title="slim ? item.label : null"
                        class="group mb-0.5 flex items-center gap-3 rounded-xl px-2 py-1.5 text-[13.5px] font-medium transition"
                        :class="isActive(item) && item === current ? 'bg-navy-50 font-bold text-navy-900 hover:text-navy-900' : 'text-ink hover:bg-page hover:text-ink'">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg" :class="chip(item.color)"><Icon :name="item.icon" :size="16" /></span>
                        <span class="min-w-0 flex-1 truncate" :class="slim && 'lg:hidden'">{{ item.label }}</span>
                        <span v-if="item.badge && page.props[item.badge]" :class="slim && 'lg:hidden'" class="grid h-5 min-w-5 place-items-center rounded-full bg-red-100 px-1.5 text-[11px] font-bold text-red-700">{{ page.props[item.badge] }}</span>
                    </Link>
                </template>
            </nav>
            <div class="shrink-0 border-t border-line p-3">
                <Link href="/" class="flex items-center gap-3 rounded-xl px-2 py-1.5 text-[13.5px] font-medium text-ink hover:bg-page hover:text-ink">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-gold-100 text-amber-700"><Icon name="home" :size="16" /></span> <span :class="slim && 'lg:hidden'">Voir le site</span>
                </Link>
            </div>
        </aside>
        <div v-if="open" class="fixed inset-0 z-40 bg-navy-950/40 backdrop-blur-[1px] lg:hidden" @click="open = false" />

        <div class="min-w-0 flex-1">
            <!-- Barre du haut -->
            <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-line bg-white/95 px-3 py-2.5 backdrop-blur sm:px-4 lg:px-6">
                <button class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-line text-ink hover:bg-page lg:hidden" aria-label="Ouvrir le menu" @click="open = true"><Icon name="menu" :size="18" /></button>
                <button class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl border border-line text-ink hover:bg-page lg:grid" :aria-label="slim ? 'Agrandir le menu' : 'Réduire le menu'" :title="slim ? 'Agrandir le menu' : 'Réduire le menu'" @click="toggleSlim"><Icon name="menu" :size="18" /></button>
                <span v-if="current" class="hidden h-10 w-10 shrink-0 place-items-center rounded-xl sm:grid" :class="chip(current.color)"><Icon :name="current.icon" :size="18" /></span>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-[15px] font-extrabold leading-tight text-ink sm:text-[17px]">{{ title }}</h1>
                    <p v-if="subtitle" class="hidden truncate text-xs text-muted sm:block">{{ subtitle }}</p>
                </div>
                <div class="hidden shrink-0 items-center gap-2 md:flex"><slot name="actions" /></div>
                <p class="hidden shrink-0 items-center gap-1.5 text-[13px] font-medium capitalize text-muted xl:flex"><Icon name="calendar" :size="15" /> {{ today }}</p>

                <!-- Alertes -->
                <div class="relative shrink-0">
                    <button class="relative grid h-10 w-10 place-items-center rounded-full border border-line bg-white text-ink hover:bg-page" aria-label="Notifications" @click="toggle('alerts')">
                        <Icon name="bell" :size="18" />
                        <span v-if="alertCount" class="absolute -right-0.5 -top-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">{{ alertCount }}</span>
                    </button>
                    <div v-if="menu === 'alerts'" class="absolute right-0 top-12 z-50 w-72 overflow-hidden rounded-xl border border-line bg-white shadow-xl">
                        <p class="border-b border-line px-4 py-3 text-sm font-bold">Notifications</p>
                        <p v-if="!alerts.length" class="px-4 py-6 text-center text-sm text-muted"><Icon name="check" :size="20" class="mx-auto mb-1.5 text-emerald-600" />Tout est en ordre.</p>
                        <Link v-for="a in alerts" :key="a.href" :href="a.href" class="flex items-center gap-3 border-b border-line px-4 py-3 text-sm text-ink last:border-0 hover:bg-page hover:text-ink">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg" :class="chip(a.color)"><Icon :name="a.icon" :size="15" /></span>
                            <span class="min-w-0 flex-1"><b>{{ a.count }}</b> · {{ a.label }}</span>
                            <Icon name="chevron" :size="14" class="text-muted" />
                        </Link>
                    </div>
                </div>

                <!-- Compte -->
                <div class="relative shrink-0">
                    <button class="flex items-center gap-2 rounded-full border border-line bg-white py-1 pl-1 pr-2 hover:bg-page sm:rounded-xl sm:pr-3" aria-label="Mon compte" @click="toggle('user')">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-navy-100 text-xs font-extrabold text-navy-900">{{ initials }}</span>
                        <span class="hidden max-w-40 text-left leading-tight sm:block">
                            <strong class="block truncate text-[13px] text-ink">{{ user?.name }}</strong>
                            <span class="block truncate text-[11px] font-semibold" :class="user?.is_super_admin ? 'text-amber-700' : 'text-muted'">{{ roleLabel }}</span>
                        </span>
                        <Icon name="chevron" :size="13" class="rotate-90 text-muted" />
                    </button>
                    <div v-if="menu === 'user'" class="absolute right-0 top-12 z-50 w-60 overflow-hidden rounded-xl border border-line bg-white py-1 shadow-xl">
                        <div class="border-b border-line px-4 py-3">
                            <p class="truncate text-sm font-bold">{{ user?.company_name || user?.name }}</p>
                            <p class="truncate text-xs text-muted">{{ user?.email }}</p>
                        </div>
                        <Link href="/" class="flex items-center gap-3 px-4 py-2.5 text-sm text-ink hover:bg-page hover:text-ink"><Icon name="home" :size="16" class="text-muted" /> Voir le site</Link>
                        <Link v-if="role === 'fournisseur'" href="/fournisseur/boutique" class="flex items-center gap-3 px-4 py-2.5 text-sm text-ink hover:bg-page hover:text-ink"><Icon name="store" :size="16" class="text-muted" /> Ma boutique</Link>
                        <Link v-if="user?.is_super_admin" href="/admin/parametres/site" class="flex items-center gap-3 px-4 py-2.5 text-sm text-ink hover:bg-page hover:text-ink"><Icon name="sliders" :size="16" class="text-muted" /> Paramètres du site</Link>
                        <div class="my-1 h-px bg-line" />
                        <Link href="/deconnexion" method="post" as="button" class="flex w-full items-center gap-3 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50"><Icon name="logout" :size="16" /> Se déconnecter</Link>
                    </div>
                </div>
            </header>
            <div v-if="menu" class="fixed inset-0 z-20" @click="menu = ''" />

            <main class="px-3 pb-24 pt-4 sm:px-4 lg:px-6 lg:pb-8 lg:pt-6">
                <div v-if="$slots.actions" class="mb-4 flex flex-wrap items-center justify-end gap-2 md:hidden"><slot name="actions" /></div>
                <FlashMessages />
                <slot />
            </main>
        </div>

        <!-- Barre du bas (téléphone) -->
        <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
            <Link v-for="t in tabs" :key="t.href" :href="t.href" class="relative flex flex-col items-center gap-0.5 py-2 text-[10.5px] font-semibold" :class="isActive(t) ? 'text-navy-900 hover:text-navy-900' : 'text-muted hover:text-ink'">
                <span class="grid h-7 w-10 place-items-center rounded-full transition" :class="isActive(t) ? 'bg-navy-100' : ''"><Icon :name="t.icon" :size="18" /></span>
                <span class="max-w-full truncate px-1">{{ t.short || t.label }}</span>
                <span v-if="t.badge && page.props[t.badge]" class="absolute right-[18%] top-1 grid h-4 min-w-4 place-items-center rounded-full bg-red-600 px-1 text-[9px] font-bold text-white">{{ page.props[t.badge] }}</span>
            </Link>
            <button class="flex flex-col items-center gap-0.5 py-2 text-[10.5px] font-semibold text-muted" @click="open = true">
                <span class="grid h-7 w-10 place-items-center rounded-full"><Icon name="dots" :size="20" /></span> Plus
            </button>
        </nav>
    </div>
</template>
