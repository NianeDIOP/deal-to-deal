<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Logo from '@/Components/Logo.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';
import FlashMessages from '@/Components/FlashMessages.vue';
import InstallApp from '@/Components/InstallApp.vue';

const page = usePage();
// Fonctionnalités coupées depuis le centre de contrôle : leurs liens disparaissent.
const on = (key) => page.props.features?.[key] !== false;
const user = computed(() => page.props.auth.user);
const params = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '');
const search = ref(params.get('q') || '');
// La liste ne contient que les catégories principales : dans une sous-catégorie, on affiche « Toutes catégories ».
const currentSlug = params.get('categorie') || '';
const searchCategory = ref(page.props.menuCategories?.some((c) => c.slug === currentSlug) ? currentSlug : '');

function submitSearch() {
    const query = {};
    if (search.value) query.q = search.value;
    if (searchCategory.value) query.categorie = searchCategory.value;
    router.get('/catalogue', query);
}

const guarantees = [
    { icon: 'shield', title: 'Paiement protégé', text: 'Le fournisseur est payé après la réception de votre commande.' },
    { icon: 'check', title: 'Fournisseurs vérifiés', text: 'Registre de commerce et NINEA contrôlés par notre équipe.' },
    { icon: 'truck', title: 'Livraison suivie', text: 'Suivez chaque étape, de la confirmation à la livraison.' },
    { icon: 'quote', title: 'Devis gratuits', text: 'Décrivez votre besoin, les fournisseurs vous répondent.' },
];

// Menu du bas sur téléphone (acheteurs et visiteurs).
const tabs = computed(() => [
    { href: '/', label: 'Accueil', icon: 'home' },
    { href: '/catalogue', label: 'Catalogue', icon: 'grid' },
    { href: '/demandes-de-devis', label: 'Devis', icon: 'quote', feature: 'quotes' },
    { href: '/mes-commandes', label: 'Commandes', icon: 'box' },
    { href: '/panier', label: 'Panier', icon: 'cart', badge: true, feature: 'orders' },
].filter((t) => !t.feature || on(t.feature)));
const social = computed(() => Object.entries(page.props.site?.social || {}));
const socialLabels = { facebook: 'Facebook', instagram: 'Instagram', tiktok: 'TikTok', linkedin: 'LinkedIn', youtube: 'YouTube', x: 'X' };
const showTabs = computed(() => !user.value || user.value.role === 'acheteur');
const isTab = (tab) => {
    const url = page.url.split('?')[0];
    return tab.href === '/' ? url === '/' : url.startsWith(tab.href) || (tab.href === '/catalogue' && url.startsWith('/produits'));
};

const spaceLink = computed(() => {
    if (!user.value) return null;
    if (user.value.role === 'fournisseur') return { href: '/fournisseur', label: 'Espace' };
    if (user.value.role === 'admin') return { href: '/admin', label: 'Espace' };
    return { href: '/mes-commandes', label: 'Commandes' };
});
</script>

<template>
    <div class="flex min-h-screen flex-col" :class="showTabs && 'pb-16 md:pb-0'">
        <!-- Bandeau « Installer l'application » (téléphone) -->
        <InstallApp v-if="on('install_app')" variant="banner" />

        <!-- Bandeau supérieur -->
        <div class="bg-navy-950 text-[12px] text-white/80">
            <div class="mx-auto flex max-w-[1400px] items-center justify-between gap-4 px-4 py-1.5">
                <div class="flex items-center gap-5">
                    <span v-if="user?.role === 'acheteur' && user.city" class="hidden items-center gap-1.5 sm:flex"><Icon name="pin" :size="14" class="text-gold-500" /> <span>Livrer à : <strong class="text-white">{{ user.company_name || user.name }}, {{ user.city }}</strong></span></span>
                    <span class="flex items-center gap-1.5"><Icon name="shield" :size="14" class="text-emerald-400" /> Paiement protégé sur chaque commande</span>
                </div>
                <div class="hidden items-center gap-5 sm:flex">
                    <Link v-if="!user" href="/inscription?role=fournisseur" class="text-white/80 hover:text-gold-500">Vendre sur DEAL TO DEAL</Link>
                    <span>Centre d'aide · 33 800 00 00</span>
                </div>
            </div>
        </div>

        <!-- En-tête -->
        <header class="sticky top-0 z-30 bg-navy-900 shadow-md">
            <div class="mx-auto flex max-w-[1400px] flex-wrap items-center gap-x-3 gap-y-3 px-4 py-3 sm:gap-x-6">
                <Logo light />
                <form class="order-3 flex w-full overflow-hidden rounded-lg border-2 border-gold-500 bg-white md:order-none md:min-w-[280px] md:flex-1" @submit.prevent="submitSearch">
                    <select v-model="searchCategory" class="hidden border-r border-line bg-navy-50 px-3 text-xs font-semibold text-ink focus:outline-none sm:block" aria-label="Catégorie">
                        <option value="">Toutes catégories</option>
                        <option v-for="c in page.props.menuCategories" :key="c.id" :value="c.slug">{{ c.name }}</option>
                    </select>
                    <input v-model="search" type="search" placeholder="Rechercher un produit ou un fournisseur" class="min-w-0 flex-1 px-3 py-2.5 text-sm focus:outline-none" aria-label="Recherche" />
                    <button type="submit" class="bg-gold-500 px-4 text-navy-950 hover:bg-gold-400" aria-label="Rechercher"><Icon name="search" /></button>
                </form>
                <nav class="ml-auto flex items-center gap-3 text-white sm:gap-5 md:ml-0">
                    <Link v-if="on('quotes') && (!user || user.role === 'acheteur')" href="/demandes-de-devis/nouvelle" class="hidden items-center gap-2 text-white hover:text-gold-500" :class="user ? '2xl:flex' : 'xl:flex'">
                        <Icon name="quote" />
                        <span class="text-xs leading-tight"><span class="block text-white/70">Publier une</span><span class="font-bold">Demande de devis</span></span>
                    </Link>
                    <template v-if="user">
                        <Link v-if="user.role === 'acheteur' && on('messaging')" href="/messages" class="flex items-center gap-2 text-white hover:text-gold-500" aria-label="Messages">
                            <span class="relative"><Icon name="message" /><span v-if="page.props.unreadMessages" class="absolute -right-2 -top-2 grid h-4 min-w-4 place-items-center rounded-full bg-gold-500 px-1 text-[10px] font-extrabold text-navy-950">{{ page.props.unreadMessages }}</span></span>
                            <span class="hidden text-xs leading-tight 2xl:block"><span class="block text-white/70">Vos</span><span class="font-bold">Messages</span></span>
                        </Link>
                        <Link :href="spaceLink.href" class="flex items-center gap-2 text-white hover:text-gold-500" :aria-label="spaceLink.label">
                            <Icon :name="user.role === 'acheteur' ? 'box' : 'store'" />
                            <span class="hidden text-xs leading-tight xl:block"><span class="block text-white/70">{{ user.role === 'acheteur' ? 'Suivre mes' : 'Ouvrir mon' }}</span><span class="font-bold">{{ spaceLink.label }}</span></span>
                        </Link>
                        <Link href="/deconnexion" method="post" as="button" class="flex items-center gap-2 text-left text-white hover:text-gold-500" aria-label="Se déconnecter">
                            <Icon name="logout" />
                            <span class="hidden text-xs leading-tight xl:block"><span class="block text-white/70">Bonjour, {{ user.name.split(' ')[0] }}</span><span class="whitespace-nowrap font-bold">Se déconnecter</span></span>
                        </Link>
                    </template>
                    <Link v-else href="/connexion" aria-label="Se connecter" class="flex items-center gap-2 text-white hover:text-gold-500">
                        <Icon name="user" />
                        <span class="hidden text-xs leading-tight min-[430px]:block"><span class="hidden text-white/70 sm:block">Bonjour</span><span class="font-bold">Se connecter</span></span>
                    </Link>
                    <InstallApp v-if="on('install_app')" />
                    <Link v-if="on('orders') && (!user || user.role === 'acheteur')" href="/panier" class="relative flex items-center gap-2 text-white hover:text-gold-500">
                        <Icon name="cart" :size="22" />
                        <span v-if="page.props.cartCount" class="absolute -top-2 left-3 grid h-5 min-w-5 place-items-center rounded-full bg-gold-500 px-1 text-[11px] font-extrabold text-navy-950">{{ page.props.cartCount }}</span>
                        <span class="hidden whitespace-nowrap text-xs leading-tight sm:block" :class="page.props.cartTotal && 'pl-1.5'"><span v-if="page.props.cartTotal" class="block text-white/70">{{ fcfa(page.props.cartTotal) }}</span><span class="font-bold">Panier</span></span>
                    </Link>
                </nav>
            </div>
            <div class="bg-navy-800">
                <div class="no-scrollbar mx-auto flex max-w-[1400px] items-center gap-5 overflow-x-auto px-4 py-1.5 text-[13px] font-semibold">
                    <Link href="/catalogue" class="flex shrink-0 items-center gap-1.5 rounded-md bg-white/15 px-3 py-1.5 text-white hover:bg-white/25 hover:text-white"><Icon name="grid" :size="15" /> Toutes les catégories</Link>
                    <Link v-if="on('deals')" href="/catalogue?selection=offres" class="shrink-0 text-white/90 hover:text-gold-500">Offres du jour</Link>
                    <Link href="/catalogue?selection=expedition" class="shrink-0 text-white/90 hover:text-gold-500">Prêt à expédier</Link>
                    <Link v-if="on('shops_directory')" href="/fournisseurs" class="shrink-0 text-white/90 hover:text-gold-500">Fournisseurs vérifiés</Link>
                    <Link v-for="c in page.props.menuCategories" :key="c.id" :href="`/catalogue?categorie=${c.slug}`" class="shrink-0 text-white/90 hover:text-gold-500">{{ c.name }}</Link>
                    <Link v-if="on('quotes') && (!user || user.role === 'acheteur')" href="/demandes-de-devis" class="shrink-0 text-white/90 hover:text-gold-500">Demandes de devis</Link>
                    <span class="ml-auto hidden shrink-0 items-center gap-1.5 text-gold-500 min-[1400px]:flex"><Icon name="truck" :size="16" /> Livraison offerte à Dakar dès 300 000 FCFA</span>
                </div>
            </div>
        </header>

        <main class="page-in flex-1 py-6">
            <FlashMessages />
            <slot />
        </main>

        <!-- Garanties -->
        <div class="border-t border-line bg-white">
            <div class="mx-auto grid max-w-[1400px] gap-5 px-4 py-6 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="g in guarantees" :key="g.title" class="flex gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-navy-50 text-navy-800"><Icon :name="g.icon" /></span>
                    <div><p class="text-sm font-bold">{{ g.title }}</p><p class="text-xs text-muted">{{ g.text }}</p></div>
                </div>
            </div>
        </div>

        <!-- Pied de page -->
        <footer class="bg-navy-950 text-white/70">
            <div class="mx-auto grid max-w-[1400px] gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <Logo light />
                    <p class="mt-3 text-xs leading-5">La place de marché B2B qui relie les fournisseurs et les commerçants du Sénégal.</p>
                    <ul v-if="page.props.site" class="mt-3 space-y-1 text-xs">
                        <li v-if="page.props.site.phone">Téléphone : <a :href="'tel:' + page.props.site.phone.replace(/\s/g, '')" class="text-white/70 hover:text-gold-500">{{ page.props.site.phone }}</a></li>
                        <li v-if="page.props.site.whatsapp">WhatsApp : <a :href="'https://wa.me/221' + page.props.site.whatsapp.replace(/\D/g, '').slice(-9)" target="_blank" rel="noopener" class="text-white/70 hover:text-gold-500">{{ page.props.site.whatsapp }}</a></li>
                        <li v-if="page.props.site.email"><a :href="'mailto:' + page.props.site.email" class="text-white/70 hover:text-gold-500">{{ page.props.site.email }}</a></li>
                        <li v-if="page.props.site.hours">{{ page.props.site.hours }}</li>
                    </ul>
                    <div v-if="social.length" class="mt-4 flex flex-wrap gap-2">
                        <a v-for="[key, href] in social" :key="key" :href="href" target="_blank" rel="noopener" :aria-label="socialLabels[key]" :title="socialLabels[key]"
                            class="grid h-8 w-8 place-items-center rounded-full bg-white/10 text-white hover:bg-gold-500 hover:text-navy-950">
                            <Icon :name="key === 'x' ? 'xbrand' : key" :size="15" />
                        </a>
                    </div>
                </div>
                <div>
                    <p class="mb-3 font-bold text-white">Acheter</p>
                    <ul class="space-y-2 text-xs">
                        <li><Link href="/catalogue" class="text-white/70 hover:text-gold-500">Tout le catalogue</Link></li>
                        <li v-if="on('deals')"><Link href="/catalogue?selection=offres" class="text-white/70 hover:text-gold-500">Offres du jour</Link></li>
                        <li><Link href="/catalogue?selection=expedition" class="text-white/70 hover:text-gold-500">Prêt à expédier</Link></li>
                        <li v-if="on('shops_directory')"><Link href="/fournisseurs" class="text-white/70 hover:text-gold-500">Fournisseurs vérifiés</Link></li>
                        <li><Link href="/catalogue?tri=ventes" class="text-white/70 hover:text-gold-500">Meilleures ventes</Link></li>
                        <li v-if="on('quotes')"><Link href="/demandes-de-devis/nouvelle" class="text-white/70 hover:text-gold-500">Demander un devis</Link></li>
                        <li><Link href="/mes-commandes" class="text-white/70 hover:text-gold-500">Suivre une commande</Link></li>
                        <li><Link href="/reclamations" class="text-white/70 hover:text-gold-500">Mes réclamations</Link></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-3 font-bold text-white">Vendre</p>
                    <ul class="space-y-2 text-xs">
                        <li><Link href="/inscription?role=fournisseur" class="text-white/70 hover:text-gold-500">Ouvrir ma boutique</Link></li>
                        <li><Link href="/fournisseur" class="text-white/70 hover:text-gold-500">Espace fournisseur</Link></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-3 font-bold text-white">Paiements acceptés</p>
                    <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                        <span class="rounded bg-white px-2 py-1 text-sky-600">Wave</span>
                        <span class="rounded bg-white px-2 py-1 text-orange-600">Orange Money</span>
                        <span class="rounded bg-white px-2 py-1 text-red-600">Free Money</span>
                        <span class="rounded bg-white px-2 py-1 text-navy-900">Carte</span>
                        <span class="rounded bg-white px-2 py-1 text-emerald-700">À la livraison</span>
                    </div>
                </div>
            </div>
            <div class="border-t border-white/10 px-4 py-4 text-center text-[11px]">
                © {{ new Date().getFullYear() }} {{ page.props.site?.company?.legal_name || page.props.appName }} · {{ page.props.site?.address || 'Dakar, Sénégal' }}
                <template v-if="page.props.site?.company?.ninea"> · NINEA {{ page.props.site.company.ninea }}</template>
                <template v-if="page.props.site?.company?.rccm"> · RCCM {{ page.props.site.company.rccm }}</template>
            </div>
        </footer>

        <nav v-if="showTabs" class="fixed inset-x-0 bottom-0 z-30 grid border-t border-line bg-white pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Menu principal" :style="{ gridTemplateColumns: `repeat(${tabs.length}, minmax(0, 1fr))` }">
            <Link v-for="t in tabs" :key="t.href" :href="t.href" class="relative flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold" :class="isTab(t) ? 'text-navy-600' : 'text-muted'">
                <Icon :name="t.icon" :size="22" />
                <span v-if="t.badge && page.props.cartCount" class="absolute left-1/2 top-1 ml-1 grid h-4 min-w-4 place-items-center rounded-full bg-gold-500 px-1 text-[10px] font-extrabold text-navy-950">{{ page.props.cartCount }}</span>
                {{ t.label }}
            </Link>
        </nav>
    </div>
</template>
