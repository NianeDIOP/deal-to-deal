<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Logo from '@/Components/Logo.vue';
import Icon from '@/Components/Icon.vue';
import FlashMessages from '@/Components/FlashMessages.vue';

defineProps({ title: { type: String, default: '' } });

const page = usePage();
const user = computed(() => page.props.auth.user);
const open = ref(false);

const menus = {
    fournisseur: [
        { href: '/fournisseur', label: 'Tableau de bord', icon: 'chart', exact: true },
        { href: '/fournisseur/boutique', label: 'Ma boutique', icon: 'store' },
        { href: '/fournisseur/produits', label: 'Produits et stock', icon: 'box' },
        { href: '/fournisseur/commandes', label: 'Commandes', icon: 'truck' },
        { href: '/fournisseur/reversements', label: 'Mes reversements', icon: 'wallet' },
        { href: '/fournisseur/demandes-de-devis', label: 'Demandes de devis', icon: 'quote', badge: 'quotesToAnswer', feature: 'quotes' },
        { href: '/fournisseur/messages', label: 'Messages', icon: 'message', badge: 'unreadMessages', feature: 'messaging' },
        { href: '/fournisseur/reclamations', label: 'Réclamations', icon: 'alert', badge: 'disputesToHandle' },
        { href: '/fournisseur/avis', label: 'Avis clients', icon: 'star', badge: 'reviewsToAnswer', feature: 'reviews' },
    ],
    admin: [
        { href: '/admin', label: 'Vue d\'ensemble', icon: 'chart', exact: true },
        { href: '/admin/fournisseurs', label: 'Fournisseurs', icon: 'store' },
        { href: '/admin/produits', label: 'Modération catalogue', icon: 'box' },
        { href: '/admin/commandes', label: 'Commandes', icon: 'truck' },
        { href: '/admin/reversements', label: 'Reversements', icon: 'wallet', badge: 'payoutsToMake' },
        { href: '/admin/categories', label: 'Catégories', icon: 'folder' },
        { href: '/admin/reclamations', label: 'Réclamations', icon: 'alert', badge: 'disputesToHandle' },
        { href: '/admin/avis', label: 'Avis', icon: 'star' },
        { href: '/admin/utilisateurs', label: 'Utilisateurs', icon: 'users' },
    ],
};
const items = computed(() => [
    ...(menus[user.value?.role] || []).filter((i) => !i.feature || page.props.features?.[i.feature] !== false),
    ...(user.value?.is_super_admin ? [
        { section: 'Super administrateur' },
        { href: '/admin/controle', label: 'Centre de contrôle', icon: 'toggle' },
        { href: '/admin/statistiques', label: 'Statistiques et visites', icon: 'eye' },
        { href: '/admin/referencement', label: 'Référencement (SEO)', icon: 'globe' },
        { href: '/admin/journal', label: 'Journal d\'activité', icon: 'list' },
        { href: '/admin/parametres/site', label: 'Paramètres du site', icon: 'sliders' },
        { href: '/admin/parametres/paiement', label: 'Paramètres de paiement', icon: 'wallet' },
        { href: '/admin/parametres/messages', label: 'WhatsApp et SMS', icon: 'message' },
        { href: '/admin/parametres/serveur', label: 'État du serveur', icon: 'server' },
    ] : []),
]);
const isActive = (item) => {
    const url = page.url.split('?')[0];
    return item.exact ? url === item.href : url.startsWith(item.href);
};
</script>

<template>
    <div class="min-h-screen lg:flex">
        <aside class="fixed inset-y-0 left-0 z-40 flex h-screen w-64 shrink-0 -translate-x-full flex-col bg-navy-900 text-white transition lg:sticky lg:top-0 lg:translate-x-0" :class="{ 'translate-x-0': open }">
            <div class="flex shrink-0 items-center justify-between px-5 pb-2 pt-4">
                <Logo light href="/" />
                <button class="text-white lg:hidden" aria-label="Fermer le menu" @click="open = false"><Icon name="x" /></button>
            </div>
            <p class="shrink-0 px-5 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-gold-500">{{ user?.role === 'admin' ? 'Administration' : 'Espace fournisseur' }}</p>
            <nav class="min-h-0 flex-1 space-y-0.5 overflow-y-auto px-3 pb-3">
                <template v-for="item in items" :key="item.href || item.section">
                    <p v-if="item.section" class="px-3 pb-1 pt-4 text-[11px] font-bold uppercase tracking-wider text-gold-500">{{ item.section }}</p>
                    <Link v-else :href="item.href"
                        class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold"
                        :class="isActive(item) ? 'bg-white/10 text-gold-500 hover:text-gold-500' : 'text-white/80 hover:bg-white/5 hover:text-white'">
                        <Icon :name="item.icon" /> {{ item.label }}
                        <span v-if="item.badge && page.props[item.badge]" class="ml-auto grid h-5 min-w-5 place-items-center rounded-full bg-gold-500 px-1.5 text-[11px] font-extrabold text-navy-950">{{ page.props[item.badge] }}</span>
                    </Link>
                </template>
            </nav>
            <div class="flex shrink-0 items-center gap-2 border-t border-white/10 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold">{{ user?.company_name || user?.name }}</p>
                    <p class="truncate text-xs text-white/60">{{ user?.email }}</p>
                </div>
                <Link href="/" class="grid h-8 w-8 place-items-center rounded-lg border border-white/20 text-white hover:bg-white/10 hover:text-white" title="Voir le site" aria-label="Voir le site"><Icon name="home" :size="16" /></Link>
                <Link href="/deconnexion" method="post" as="button" class="grid h-8 w-8 place-items-center rounded-lg border border-white/20 text-white hover:bg-white/10" title="Déconnexion" aria-label="Déconnexion"><Icon name="logout" :size="16" /></Link>
            </div>
        </aside>
        <div v-if="open" class="fixed inset-0 z-30 bg-black/40 lg:hidden" @click="open = false" />

        <div class="flex-1 min-w-0">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-white px-4 py-3 lg:px-8">
                <button class="text-navy-900 lg:hidden" aria-label="Ouvrir le menu" @click="open = true"><Icon name="menu" /></button>
                <h1 class="min-w-0 truncate text-base font-extrabold text-ink sm:text-lg">{{ title }}</h1>
                <div class="ml-auto shrink-0"><slot name="actions" /></div>
            </header>
            <main class="px-4 py-6 lg:px-8">
                <FlashMessages />
                <slot />
            </main>
        </div>
    </div>
</template>
