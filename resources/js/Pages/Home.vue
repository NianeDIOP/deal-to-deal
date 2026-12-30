<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import ProductImage from '@/Components/ProductImage.vue';
import ShopCard from '@/Components/ShopCard.vue';
import Countdown from '@/Components/Countdown.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import Stars from '@/Components/Stars.vue';
import CategoryIcon from '@/Components/CategoryIcon.vue';
import { fcfa, formatNumber, plural, timeAgo } from '@/utils';

// Construite sur la maquette AO02 (ordinateur) et A02 (téléphone).
const props = defineProps({
    categories: Array, popular: Array, deals: Array, latest: Object, fast: Object, wholesale: Array,
    requests: Object, shops: Array, recommended: Object, account: Object, stats: Object,
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const on = (key) => page.props.features?.[key] !== false;
const isSupplier = computed(() => user.value?.role === 'fournisseur');
const canRequestQuote = computed(() => on('quotes') && (!user.value || user.value.role === 'acheteur'));
const firstName = computed(() => user.value?.name.split(' ')[0]);
const initials = computed(() => user.value?.name.split(' ').map((w) => w[0]).slice(0, 2).join('').toUpperCase());

const hero = computed(() => props.deals[0] || null);
const heroSide = computed(() => props.deals.slice(1, 3));
const cheapest = computed(() => [...props.deals].sort((a, b) => a.lowest_price - b.lowest_price)[0] || null);
const ends = computed(() => props.deals.map((d) => d.promo_ends_at).sort());
const sameEnd = computed(() => new Set(ends.value).size === 1);

const tiles = computed(() => [
    cheapest.value && { label: 'Prix du jour', title: `${cheapest.value.category?.name} dès ${fcfa(cheapest.value.lowest_price)}`, href: '/catalogue?selection=offres', product: cheapest.value },
    props.fast.product && { label: 'Prêt à expédier', title: `${props.fast.count} produit${props.fast.count > 1 ? 's' : ''} en 24 h`, href: '/catalogue?selection=expedition', product: props.fast.product },
    props.latest && { label: 'Nouveaux arrivages', title: props.latest.category?.name, href: '/catalogue', product: props.latest },
].filter(Boolean));

// Raccourcis du téléphone (maquette A02).
const shortcuts = computed(() => [
    { label: 'Offres', href: '/catalogue?selection=offres', icon: 'percent', tone: 'bg-red-50 text-red-700', feature: 'deals' },
    { label: 'Prêt à expédier', href: '/catalogue?selection=expedition', icon: 'truck', tone: 'bg-emerald-50 text-emerald-700' },
    { label: 'Devis', href: '/demandes-de-devis', icon: 'quote', tone: 'bg-blue-50 text-navy-800', feature: 'quotes' },
    { label: 'Vérifiés', href: '/fournisseurs', icon: 'shield', tone: 'bg-emerald-50 text-emerald-700', feature: 'shops_directory' },
].filter((s) => !s.feature || on(s.feature)));
const shortcutCategories = computed(() => props.popular.slice(0, 4));
// Sans offre du jour, la bannière montre quatre catégories populaires.
const heroCategories = computed(() => props.popular.slice(0, 4));

// Demande de devis rapide : ouvre le formulaire complet, déjà rempli.
const quick = reactive({ besoin: '', quantite: null, unite: 'pièce' });
const units = ['pièce', 'paire', 'lot', 'carton', 'rouleau', 'ensemble', 'douzaine', 'kg', 'sac'];
function startQuote() {
    router.get('/demandes-de-devis/nouvelle', { besoin: quick.besoin, quantite: quick.quantite || undefined, unite: quick.unite });
}
</script>

<template>
    <Head title="Grossistes et fournisseurs du Sénégal" />
    <ShopLayout>
        <div class="mx-auto max-w-[1400px] space-y-4 px-4">
            <section class="grid grid-cols-1 gap-4 lg:grid-cols-[252px_minmax(0,1fr)] xl:grid-cols-[252px_minmax(0,1fr)_280px]">
                <!-- Catégories -->
                <nav class="card hidden self-start py-3 lg:block" aria-label="Catégories">
                    <p class="px-4 pb-2 text-sm font-extrabold">Catégories</p>
                    <template v-for="c in categories" :key="c.id">
                        <Link :href="`/catalogue?categorie=${c.slug}`" class="group mt-1 flex items-center gap-2.5 px-4 py-1.5 text-[13px] font-bold text-ink transition-colors hover:bg-navy-50 hover:text-navy-600"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-navy-50 text-navy-800 transition-colors group-hover:bg-navy-800 group-hover:text-white"><CategoryIcon :icon="c.icon" :size="17" /></span> <span class="flex-1">{{ c.name }}</span><Icon name="chevron" :size="14" class="text-muted transition-transform group-hover:translate-x-0.5" /></Link>
                        <Link v-for="child in c.children" :key="child.id" :href="`/catalogue?categorie=${child.slug}`" class="group flex items-center gap-2 py-1 pl-[22px] pr-3 text-[13px] font-medium text-ink/80 transition-colors hover:bg-navy-50 hover:text-navy-600"><span class="grid w-7 shrink-0 place-items-center text-navy-600/70 group-hover:text-navy-600"><CategoryIcon :icon="child.icon" :size="16" /></span> <span class="flex-1 leading-tight">{{ child.name }}</span><Icon name="chevron" :size="12" class="text-muted/60 transition-transform group-hover:translate-x-0.5" /></Link>
                    </template>
                    <Link href="/catalogue" class="block px-4 pt-2 text-[13px] font-bold">Toutes les catégories ›</Link>
                </nav>

                <div class="flex min-w-0 flex-col gap-4">
                    <!-- Bannière -->
                    <div class="grid flex-1 grid-cols-1 items-center gap-6 rounded-xl bg-gradient-to-br from-navy-900 via-navy-800 to-navy-600 p-6 text-white sm:p-8" :class="(hero || heroCategories.length) && 'md:grid-cols-[minmax(0,1fr)_262px]'">
                        <div>
                            <p class="inline-block rounded bg-navy-900 px-2 py-1 text-[11px] font-extrabold uppercase text-gold-500">{{ hero ? 'Offres du jour' : 'Achat en gros · Sénégal' }}</p>
                            <h1 class="mt-3 text-2xl font-extrabold leading-tight sm:text-3xl">{{ hero ? `Jusqu'à −${hero.promo_percent} % sur vos achats en gros` : 'Achetez en gros auprès des fournisseurs vérifiés' }}</h1>
                            <p class="mt-3 max-w-md text-sm text-white/85">Vêtements, chaussures, électronique : prix dégressifs selon la quantité, chez {{ stats.suppliers }} fournisseurs vérifiés.</p>
                            <div class="mt-5 flex flex-wrap gap-3">
                                <Link :href="hero ? '/catalogue?selection=offres' : '/catalogue'" class="btn-gold">{{ hero ? 'Voir les offres' : 'Voir le catalogue' }}</Link>
                                <Link v-if="canRequestQuote" href="/demandes-de-devis/nouvelle" class="btn bg-white text-ink hover:bg-navy-50 hover:text-ink"><Icon name="quote" :size="16" /> Demander un devis</Link>
                            </div>
                        </div>
                        <div v-if="!hero && heroCategories.length" class="hidden grid-cols-2 gap-3 md:grid">
                            <Link v-for="(c, i) in heroCategories" :key="c.id" :href="`/catalogue?categorie=${c.slug}`" class="hero-tile group rounded-xl bg-white p-2 text-center text-ink hover:text-ink" :style="{ animationDelay: `${i * 90}ms` }">
                                <ProductImage :icon="c.icon" :alt="c.name" class="aspect-square transition duration-300 group-hover:scale-105" />
                                <span class="mt-1 block truncate text-xs font-bold">{{ c.name }}</span>
                            </Link>
                        </div>
                        <div v-if="hero" class="rounded-xl bg-white p-3 text-ink">
                            <div class="grid grid-cols-[2fr_1fr] gap-2">
                                <Link :href="`/produits/${hero.slug}`" :aria-label="hero.name"><ProductImage :src="hero.image_url" :icon="hero.category?.icon" :alt="hero.name" class="h-full" /></Link>
                                <div class="grid gap-2"><Link v-for="p in heroSide" :key="p.id" :href="`/produits/${p.slug}`" :aria-label="p.name"><ProductImage :src="p.image_url" :icon="p.category?.icon" :alt="p.name" class="aspect-square" /></Link></div>
                            </div>
                            <div class="mt-2 flex items-center gap-2">
                                <div class="min-w-0 flex-1">
                                    <Link :href="`/produits/${hero.slug}`" class="block truncate text-xs font-bold text-ink">{{ hero.name }}</Link>
                                    <p class="font-extrabold"><span class="text-[11px] font-medium text-muted">dès</span> {{ formatNumber(hero.lowest_price) }} <span class="text-[10px]">FCFA</span> <span class="text-[11px] font-medium text-muted">/ {{ hero.unit }}</span></p>
                                </div>
                                <span class="rounded bg-red-50 px-1.5 py-1 text-xs font-extrabold text-red-700">−{{ hero.promo_percent }} %</span>
                            </div>
                        </div>
                    </div>

                    <!-- Vignettes -->
                    <div v-if="tiles.length" class="hidden gap-4 sm:grid" :class="['sm:grid-cols-1', 'sm:grid-cols-2', 'sm:grid-cols-3'][tiles.length - 1]">
                        <Link v-for="t in tiles" :key="t.label" :href="t.href" class="card flex items-center gap-3 p-3 text-ink hover:text-ink hover:shadow-md">
                            <ProductImage :src="t.product.image_url" :icon="t.product.category?.icon" class="h-16 w-16 shrink-0" />
                            <span class="min-w-0 text-[13px]"><span class="block text-muted">{{ t.label }}</span><span class="block font-bold leading-tight">{{ t.title }}</span><span class="font-bold text-navy-600">Découvrir ›</span></span>
                        </Link>
                    </div>

                    <!-- Raccourcis (téléphone) -->
                    <nav class="card grid grid-cols-4 gap-x-2 gap-y-4 p-4 lg:hidden" aria-label="Raccourcis">
                        <Link v-for="s in shortcuts" :key="s.label" :href="s.href" class="flex flex-col items-center gap-1.5 text-center text-[11px] font-semibold leading-tight text-ink"><span class="grid h-11 w-11 place-items-center rounded-lg" :class="s.tone"><Icon :name="s.icon" :size="22" /></span>{{ s.label }}</Link>
                        <Link v-for="c in shortcutCategories" :key="c.id" :href="`/catalogue?categorie=${c.slug}`" class="flex flex-col items-center gap-1.5 text-center text-[10px] font-semibold leading-tight text-ink"><span class="grid h-11 w-11 place-items-center rounded-lg bg-gold-100 text-navy-900"><CategoryIcon :icon="c.icon" :size="22" /></span>{{ c.name }}</Link>
                    </nav>
                </div>

                <!-- Compte et devis rapide -->
                <div class="grid grid-cols-1 content-start gap-4 md:grid-cols-2 lg:col-span-2 xl:col-span-1 xl:grid-cols-1">
                    <div class="card p-4">
                        <template v-if="user">
                            <div class="flex items-center gap-3">
                                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-gold-500 text-sm font-extrabold text-navy-950">{{ initials }}</span>
                                <div class="min-w-0"><p class="font-extrabold">Bonjour, {{ firstName }}</p><p class="text-xs text-muted">{{ user.company_name || user.role_label }}<template v-if="account"> · client depuis {{ account.since }}</template></p></div>
                            </div>
                            <div v-if="account" class="mt-3 grid grid-cols-2 gap-2">
                                <Link href="/mes-commandes" class="btn-primary btn-sm whitespace-nowrap px-1">Mes commandes</Link>
                                <Link v-if="on('quotes')" href="/demandes-de-devis" class="btn btn-sm border border-line bg-white px-1 text-ink hover:bg-navy-50 hover:text-ink">Mes devis</Link>
                            </div>
                            <Link v-else :href="isSupplier ? '/fournisseur' : '/admin'" class="btn-primary btn-sm mt-3 w-full">Ouvrir mon espace</Link>
                            <Link v-if="account?.to_review" :href="`/mes-commandes/${account.to_review.id}#avis`" class="mt-3 flex items-center gap-2 rounded-lg bg-gold-100 p-2.5 text-xs font-bold text-ink hover:text-ink"><Icon name="star" :size="16" class="shrink-0 text-amber-700" /> <span class="flex-1">Votre commande est arrivée : notez-la</span> ›</Link>
                            <div v-if="account?.order" class="mt-3 border-t border-line pt-3">
                                <div class="flex justify-between text-xs"><span class="text-muted">Commande en cours</span><Link :href="`/mes-commandes/${account.order.id}`" class="font-bold">Suivre ›</Link></div>
                                <div class="mt-2 flex items-center gap-3">
                                    <ProductImage :src="account.order.image_url" :icon="account.order.icon" class="h-10 w-10 shrink-0" />
                                    <div class="min-w-0"><p class="truncate text-xs font-bold">{{ account.order.item }}</p><StatusBadge :status="account.order.status" :label="account.order.status_label" class="mt-0.5" /></div>
                                </div>
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-navy-600" :style="{ width: `${account.order.progress}%` }" /></div>
                            </div>
                        </template>
                        <template v-else>
                            <p class="font-extrabold">Bienvenue sur DEAL TO DEAL</p>
                            <p class="mt-1 text-xs text-muted">Créez votre compte pour commander, comparer et suivre vos livraisons.</p>
                            <div class="mt-3 grid grid-cols-2 gap-2"><Link href="/connexion" class="btn-primary btn-sm">Se connecter</Link><Link href="/inscription" class="btn btn-sm border border-line bg-white text-ink hover:bg-navy-50 hover:text-ink">S'inscrire</Link></div>
                        </template>
                    </div>
                    <form v-if="canRequestQuote" class="card space-y-3 p-4" @submit.prevent="startQuote">
                        <div><p class="font-extrabold">Demande de devis rapide</p><p class="mt-1 text-xs text-muted">Les fournisseurs vérifiés vous répondent avec leur prix. C'est gratuit.</p></div>
                        <input v-model="quick.besoin" class="field" placeholder="Ex. : 200 t-shirts marine" aria-label="Votre besoin" required />
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model.number="quick.quantite" type="number" min="1" class="field" placeholder="200" aria-label="Quantité" required />
                            <select v-model="quick.unite" class="field" aria-label="Unité"><option v-for="u in units" :key="u" :value="u">{{ plural(u) }}</option></select>
                        </div>
                        <button type="submit" class="btn-gold w-full whitespace-nowrap px-2"><Icon name="send" :size="16" /> Envoyer aux fournisseurs</button>
                    </form>
                </div>
            </section>

            <!-- Offres du jour -->
            <section v-if="deals.length" class="card p-4">
                <div class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-1">
                    <h2 class="section-title">Offres du jour</h2>
                    <span class="text-xs text-muted">{{ sameEnd ? 'Se termine dans' : 'Prochaine fin dans' }}</span><Countdown :until="ends[0]" />
                    <Link href="/catalogue?selection=offres" class="ml-auto text-[13px] font-bold">Toutes les offres ›</Link>
                </div>
                <div class="grid auto-cols-[150px] grid-flow-col gap-3 overflow-x-auto pb-1 md:auto-cols-auto md:grid-flow-row md:grid-cols-3 xl:grid-cols-6">
                    <Link v-for="p in deals" :key="p.id" :href="`/produits/${p.slug}`" class="group overflow-hidden rounded-lg border border-line text-ink hover:text-ink hover:shadow-md">
                        <div class="relative"><ProductImage :src="p.image_url" :icon="p.category?.icon" :alt="p.name" class="aspect-[4/3] rounded-none!" /><span class="absolute left-2 top-2 rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-extrabold text-red-700">−{{ p.promo_percent }} %</span></div>
                        <div class="space-y-1 p-3">
                            <p class="line-clamp-2 min-h-10 text-[13px] font-semibold leading-5 group-hover:text-navy-600">{{ p.name }}</p>
                            <p class="font-extrabold text-red-700">{{ formatNumber(p.price) }} <span class="text-[11px]">FCFA</span> <s class="whitespace-nowrap text-[11px] font-medium text-muted">{{ fcfa(p.original_price) }}</s></p>
                            <p class="text-xs text-muted">Reste {{ formatNumber(p.best_stock) }} {{ plural(p.unit) }}</p>
                            <Stars :rating="p.rating" :count="p.reviews_count" />
                        </div>
                    </Link>
                </div>
            </section>

            <!-- Prix de gros et demandes de devis -->
            <section class="grid grid-cols-1 items-start gap-4" :class="on('quotes') && 'lg:grid-cols-[1.25fr_1fr]'">
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 p-4"><h2 class="font-extrabold">Prix de gros du jour</h2><span class="text-xs text-muted">Produits les plus comparés</span></div>
                    <table class="w-full text-left text-[13px]">
                        <thead class="bg-[#F7F8FA] text-[11px] font-bold uppercase text-muted"><tr><th class="px-4 py-2">Produit</th><th class="px-2 py-2">Dès</th><th class="hidden px-2 py-2 sm:table-cell">Offres</th><th class="hidden px-4 py-2 sm:table-cell"><span class="sr-only">Comparer</span></th></tr></thead>
                        <tbody>
                            <tr v-for="p in wholesale" :key="p.id" class="border-t border-line">
                                <td class="px-4 py-2.5"><div class="flex items-center gap-3"><ProductImage :src="p.image_url" :icon="p.category?.icon" class="h-9 w-9 shrink-0" /><Link :href="`/produits/${p.slug}`" class="line-clamp-2 font-semibold text-ink">{{ p.name }}</Link></div></td>
                                <td class="whitespace-nowrap px-2 py-2.5 font-extrabold">{{ formatNumber(p.lowest_price) }} <span class="text-[10px]">FCFA</span></td>
                                <td class="hidden whitespace-nowrap px-2 py-2.5 text-muted sm:table-cell">{{ p.offers_count }} fournisseur{{ p.offers_count > 1 ? 's' : '' }}</td>
                                <td class="hidden px-4 py-2.5 text-right sm:table-cell"><Link :href="`/produits/${p.slug}`" class="btn btn-sm border border-line bg-white text-ink hover:bg-navy-50 hover:text-ink">{{ p.offers_count > 1 ? 'Comparer' : 'Voir' }}</Link></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="on('quotes')" class="card p-4">
                    <div class="flex items-center justify-between gap-3"><h2 class="font-extrabold">Demandes de devis en cours au Sénégal</h2><Link v-if="canRequestQuote" href="/demandes-de-devis/nouvelle" class="shrink-0 text-[13px] font-bold">Publier la mienne ›</Link></div>
                    <p class="mt-2"><span class="rounded bg-gold-100 px-2 py-1 text-[11px] font-bold text-amber-800">{{ requests.month_count }} demande{{ requests.month_count > 1 ? 's' : '' }} publiée{{ requests.month_count > 1 ? 's' : '' }} ce mois</span></p>
                    <ul class="mt-2">
                        <li v-for="r in requests.items" :key="r.id" class="border-t border-line first:border-0">
                            <component :is="isSupplier ? Link : 'div'" :href="isSupplier ? `/fournisseur/demandes-de-devis/${r.id}` : undefined" class="flex items-center gap-3 py-2.5 text-ink">
                                <span class="min-w-0 flex-1"><span class="block text-[13px] font-bold">{{ r.title }}</span><span class="text-xs text-muted">{{ formatNumber(r.quantity) }} {{ plural(r.unit) }} · {{ r.delivery_city }} · {{ timeAgo(r.created_at) }}</span></span>
                                <span class="shrink-0 rounded bg-blue-50 px-2 py-1 text-[11px] font-bold text-navy-800">{{ r.quotes_count }} devis</span>
                            </component>
                        </li>
                        <li v-if="!requests.items.length" class="py-6 text-center text-sm text-muted">Aucune demande en attente de devis en ce moment.</li>
                    </ul>
                </div>
            </section>

            <!-- Catégories populaires -->
            <section class="card p-4">
                <div class="mb-3 flex items-center justify-between"><h2 class="section-title">Catégories populaires</h2><Link href="/catalogue" class="text-[13px] font-bold">Toutes les catégories ›</Link></div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-8">
                    <Link v-for="c in popular" :key="c.id" :href="`/catalogue?categorie=${c.slug}`" class="text-center text-ink hover:text-navy-600">
                        <ProductImage :icon="c.icon" :alt="c.name" class="aspect-[4/3]" />
                        <p class="mt-2 text-[13px] font-bold leading-tight">{{ c.name }}</p>
                        <p class="text-xs text-muted">{{ formatNumber(c.products_count) }} {{ c.products_count > 1 ? 'produits' : 'produit' }}</p>
                    </Link>
                </div>
            </section>

            <!-- Fournisseurs -->
            <section v-if="shops.length && on('shops_directory')">
                <div class="mb-3 flex items-center justify-between gap-3"><h2 class="section-title">Fournisseurs vérifiés à la une</h2><Link href="/fournisseurs" class="shrink-0 text-[13px] font-bold">Tous les fournisseurs ›</Link></div>
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3"><ShopCard v-for="s in shops" :key="s.id" :shop="s" /></div>
            </section>

            <!-- Recommandé -->
            <section class="card p-4">
                <div class="mb-3 flex flex-wrap items-baseline gap-x-3">
                    <h2 class="section-title">{{ account ? `Recommandé pour ${user.company_name || firstName}` : 'Les plus vendus' }}</h2>
                    <span v-if="recommended.based_on.length" class="text-xs text-muted">selon vos achats : {{ recommended.based_on.join(', ').toLowerCase() }}</span>
                    <Link href="/catalogue?tri=ventes" class="ml-auto text-[13px] font-bold">Voir plus ›</Link>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6"><ProductCard v-for="p in recommended.products" :key="p.id" :product="p" /></div>
            </section>
        </div>
    </ShopLayout>
</template>
