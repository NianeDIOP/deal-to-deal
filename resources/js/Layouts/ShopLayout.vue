<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Logo from '@/Components/Logo.vue';
import Icon from '@/Components/Icon.vue';
import FlashMessages from '@/Components/FlashMessages.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const params = new URLSearchParams(typeof window !== 'undefined' ? window.location.search : '');
const search = ref(params.get('q') || '');
const searchCategory = ref(params.get('categorie') || '');

function submitSearch() {
    const query = {};
    if (search.value) query.q = search.value;
    if (searchCategory.value) query.categorie = searchCategory.value;
    router.get('/catalogue', query);
}

const spaceLink = computed(() => {
    if (!user.value) return null;
    if (user.value.role === 'fournisseur') return { href: '/fournisseur', label: 'Espace fournisseur' };
    if (user.value.role === 'admin') return { href: '/admin', label: 'Administration' };
    return { href: '/mes-commandes', label: 'Mes commandes' };
});
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <!-- Bandeau supérieur -->
        <div class="bg-navy-950 text-[12px] text-white/80">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-1.5">
                <span class="flex items-center gap-1.5"><Icon name="shield" :size="14" class="text-gold-500" /> Paiement protégé sur chaque commande</span>
                <div class="hidden items-center gap-5 sm:flex">
                    <Link v-if="!user" href="/inscription?role=fournisseur" class="text-white/80 hover:text-gold-500">Vendre sur DEAL TO DEAL</Link>
                    <span>Service client : 33 800 00 00</span>
                </div>
            </div>
        </div>

        <!-- En-tête -->
        <header class="sticky top-0 z-30 bg-navy-900 shadow-md">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3">
                <Logo light />
                <form class="order-3 flex w-full overflow-hidden rounded-lg border-2 border-gold-500 bg-white md:order-none md:flex-1" @submit.prevent="submitSearch">
                    <select v-model="searchCategory" class="hidden border-r border-line bg-navy-50 px-3 text-xs font-semibold text-ink focus:outline-none sm:block" aria-label="Catégorie">
                        <option value="">Toutes catégories</option>
                        <option v-for="c in page.props.menuCategories" :key="c.id" :value="c.slug">{{ c.name }}</option>
                    </select>
                    <input v-model="search" type="search" placeholder="Rechercher un produit ou un fournisseur" class="min-w-0 flex-1 px-3 py-2.5 text-sm focus:outline-none" aria-label="Recherche" />
                    <button type="submit" class="bg-gold-500 px-4 text-navy-950 hover:bg-gold-400" aria-label="Rechercher"><Icon name="search" /></button>
                </form>
                <nav class="ml-auto flex items-center gap-5 text-white md:ml-0">
                    <template v-if="user">
                        <Link :href="spaceLink.href" class="flex items-center gap-2 text-white hover:text-gold-500">
                            <Icon name="user" />
                            <span class="hidden text-xs leading-tight lg:block"><span class="block text-white/70">Bonjour, {{ user.name.split(' ')[0] }}</span><span class="font-bold">{{ spaceLink.label }}</span></span>
                        </Link>
                        <Link href="/deconnexion" method="post" as="button" class="text-white/70 hover:text-gold-500" title="Se déconnecter"><Icon name="logout" /></Link>
                    </template>
                    <Link v-else href="/connexion" class="flex items-center gap-2 text-white hover:text-gold-500">
                        <Icon name="user" />
                        <span class="text-xs leading-tight"><span class="block text-white/70">Bonjour</span><span class="font-bold">Se connecter</span></span>
                    </Link>
                    <Link v-if="!user || user.role === 'acheteur'" href="/panier" class="relative flex items-center gap-2 text-white hover:text-gold-500">
                        <Icon name="cart" :size="22" />
                        <span v-if="page.props.cartCount" class="absolute -top-2 left-3 grid h-5 min-w-5 place-items-center rounded-full bg-gold-500 px-1 text-[11px] font-extrabold text-navy-950">{{ page.props.cartCount }}</span>
                        <span class="hidden text-xs font-bold sm:block">Panier</span>
                    </Link>
                </nav>
            </div>
            <div class="bg-navy-800">
                <div class="mx-auto flex max-w-7xl items-center gap-6 overflow-x-auto px-4 py-2 text-xs font-semibold">
                    <Link href="/catalogue" class="flex shrink-0 items-center gap-1.5 text-white hover:text-gold-500"><Icon name="menu" :size="16" /> Tout le catalogue</Link>
                    <Link v-for="c in page.props.menuCategories" :key="c.id" :href="`/catalogue?categorie=${c.slug}`" class="shrink-0 text-white/90 hover:text-gold-500">{{ c.name }}</Link>
                    <Link href="/catalogue?tri=ventes" class="shrink-0 text-white/90 hover:text-gold-500">Meilleures ventes</Link>
                    <span class="ml-auto hidden shrink-0 items-center gap-1.5 text-gold-500 md:flex"><Icon name="truck" :size="16" /> Livraison offerte à Dakar dès 300 000 FCFA</span>
                </div>
            </div>
        </header>

        <main class="flex-1 py-6">
            <FlashMessages />
            <slot />
        </main>

        <!-- Pied de page -->
        <footer class="bg-navy-950 text-white/70">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <Logo light />
                    <p class="mt-3 text-xs leading-5">La place de marché B2B qui relie les fournisseurs et les commerçants du Sénégal.</p>
                </div>
                <div>
                    <p class="mb-3 font-bold text-white">Acheter</p>
                    <ul class="space-y-2 text-xs">
                        <li><Link href="/catalogue" class="text-white/70 hover:text-gold-500">Tout le catalogue</Link></li>
                        <li><Link href="/catalogue?tri=ventes" class="text-white/70 hover:text-gold-500">Meilleures ventes</Link></li>
                        <li><Link href="/mes-commandes" class="text-white/70 hover:text-gold-500">Suivre une commande</Link></li>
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
                    </div>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-[11px]">© {{ new Date().getFullYear() }} DEAL TO DEAL · Dakar, Sénégal</div>
        </footer>
    </div>
</template>
