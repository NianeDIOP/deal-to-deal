<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import ProductImage from '@/Components/ProductImage.vue';
import QuantityInput from '@/Components/QuantityInput.vue';
import Icon from '@/Components/Icon.vue';
import Stars from '@/Components/Stars.vue';
import PhotoViewer from '@/Components/PhotoViewer.vue';
import RatingSummary from '@/Components/RatingSummary.vue';
import { fcfa, formatDate, formatNumber, plural, unitPriceFor } from '@/utils';

const props = defineProps({ product: Object, offers: Array, similar: Array, reviews: Object, supplierOffer: Object });
const page = usePage();
const user = computed(() => page.props.auth.user);
const on = (key) => page.props.features?.[key] !== false;

const shownReviews = ref(5);
const shown = ref(0); // photo affichée
const viewer = ref(null); // photo ouverte en grand

// Tri des offres : la moins chère (par défaut), la plus rapide ou le fournisseur le mieux noté.
const sort = ref('prix');
const sortedOffers = computed(() => {
    const list = [...props.offers];
    if (sort.value === 'note') list.sort((a, b) => (b.shop.rating || 0) - (a.shop.rating || 0) || a.price - b.price);
    if (sort.value === 'delai') list.sort((a, b) => a.delivery_days - b.delivery_days || a.price - b.price);
    return list;
});
const cheapestId = computed(() => props.offers[0]?.id);
const fastestId = computed(() => [...props.offers].sort((a, b) => a.delivery_days - b.delivery_days || a.price - b.price)[0]?.id);

const selectedId = ref(props.offers[0]?.id);
const selected = computed(() => props.offers.find((o) => o.id === selectedId.value) || props.offers[0]);

const form = useForm({ offer_id: selected.value?.id, quantity: selected.value?.min_quantity || 1 });
watch(selected, (offer) => {
    form.offer_id = offer.id;
    form.quantity = Math.max(offer.min_quantity, Math.min(form.quantity, offer.stock));
});

const unitPrice = computed(() => unitPriceFor(selected.value, form.quantity));
const tiers = computed(() => [{ min_quantity: selected.value.min_quantity, unit_price: selected.value.price }, ...selected.value.price_tiers]);
const delay = (days) => (days === 0 ? 'Livré le jour même' : days === 1 ? 'Livré en 24 h' : `Livré en ${days} jours`);

function addToCart() {
    form.post('/panier', { preserveScroll: true });
}
</script>

<template>
    <Head :title="product.name" />
    <ShopLayout>
        <div class="mx-auto max-w-[1400px] space-y-8 px-4">
            <nav class="text-xs text-muted">
                <Link href="/catalogue">Catalogue</Link>
                <template v-if="product.category.parent"> › <Link :href="`/catalogue?categorie=${product.category.parent.slug}`">{{ product.category.parent.name }}</Link></template>
                › <Link :href="`/catalogue?categorie=${product.category.slug}`">{{ product.category.name }}</Link>
            </nav>

            <div class="grid gap-6 lg:grid-cols-[1fr_1fr_340px]">
                <div class="space-y-3">
                    <button v-if="product.image_urls.length" type="button" class="group relative block w-full cursor-zoom-in" :aria-label="`Voir ${product.name} en grand`" @click="viewer = shown">
                        <ProductImage :src="product.image_urls[shown]" :icon="product.category.icon" :alt="product.name" size="lg" class="card aspect-square" />
                        <span class="absolute bottom-3 right-3 rounded-md bg-white/90 px-2 py-1 text-[11px] font-semibold text-ink opacity-0 transition group-hover:opacity-100">Agrandir</span>
                    </button>
                    <ProductImage v-else :icon="product.category.icon" :alt="product.name" size="lg" class="card aspect-square" />
                    <div v-if="product.image_urls.length > 1" class="flex gap-2 overflow-x-auto">
                        <button v-for="(url, k) in product.image_urls" :key="url" type="button" class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border-2 bg-[#F7F8FA]"
                            :class="k === shown ? 'border-gold-500' : 'border-line hover:border-navy-600'" :aria-label="`Photo ${k + 1}`" @click="shown = k" @mouseenter="shown = k">
                            <img :src="url" alt="" class="h-full w-full object-cover" loading="lazy" />
                        </button>
                    </div>
                    <PhotoViewer v-if="viewer !== null" :photos="product.image_urls" :start="viewer" :title="product.name" @close="viewer = null" />
                </div>

                <div class="space-y-5">
                    <div>
                        <h1 class="text-2xl font-extrabold leading-tight">{{ product.name }}</h1>
                        <a v-if="product.rating" href="#avis" class="mt-1 inline-block text-ink"><Stars :rating="product.rating" :count="product.reviews_count" :size="15" /></a>
                        <p class="mt-1 text-xs text-muted">
                            {{ product.offers_count }} {{ product.offers_count > 1 ? 'fournisseurs proposent' : 'fournisseur propose' }} ce produit
                            · {{ formatNumber(product.sold_count) }} {{ plural(product.unit, product.sold_count) }} vendus
                        </p>
                    </div>

                    <div class="rounded-xl border border-navy-100 bg-navy-50 p-3 text-sm">
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Offre choisie</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-2 font-extrabold">
                            <Link :href="`/catalogue?fournisseur=${selected.shop.slug}`" class="text-ink hover:text-navy-600">{{ selected.shop.name }}</Link> <span v-if="selected.shop.is_official" class="rounded bg-gold-500 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-navy-950">Officiel</span>
                            <span class="flex items-center gap-1 text-xs font-semibold text-emerald-700"><Icon name="shield" :size="13" /> Vérifié</span>
                        </p>
                        <p class="text-xs text-muted">{{ delay(selected.delivery_days) }} · Stock : {{ formatNumber(selected.stock) }} {{ plural(product.unit) }}</p>
                        <a v-if="offers.length > 1" href="#offres" class="mt-1 inline-block text-xs font-bold lg:hidden">Comparer les {{ offers.length }} offres ↓</a>
                    </div>

                    <div class="card overflow-hidden">
                        <p v-if="selected.promo_percent" class="bg-red-50 px-4 py-2 text-xs font-bold text-red-700">Promotion −{{ selected.promo_percent }} % jusqu'au {{ formatDate(selected.promo_ends_at) }}, déjà comprise dans les prix <s class="font-medium text-muted">({{ fcfa(selected.original_price) }})</s></p>
                        <p class="bg-navy-50 px-4 py-2 text-xs font-bold uppercase tracking-wide text-navy-900">Prix selon la quantité</p>
                        <div class="grid divide-x divide-line" :style="{ gridTemplateColumns: `repeat(${Math.min(tiers.length, 4)}, minmax(0, 1fr))` }">
                            <div v-for="(t, i) in tiers" :key="i" class="min-w-0 px-3 py-3 sm:px-4" :class="unitPrice === t.unit_price ? 'bg-gold-100' : ''">
                                <p class="text-[15px] font-extrabold leading-tight text-navy-900 sm:text-lg"><span class="whitespace-nowrap">{{ formatNumber(t.unit_price) }}</span> <span class="block text-[11px] font-bold sm:inline">FCFA</span></p>
                                <p class="text-xs text-muted">dès {{ formatNumber(t.min_quantity) }} {{ plural(product.unit, t.min_quantity) }}</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="!user || user.role === 'acheteur'" class="space-y-3">
                        <div class="flex flex-wrap items-center gap-4">
                            <QuantityInput v-model="form.quantity" :min="selected.min_quantity" :max="selected.stock" />
                            <p class="text-sm">Total : <span class="text-lg font-extrabold text-navy-900">{{ fcfa(unitPrice * form.quantity) }}</span></p>
                        </div>
                        <p class="text-xs text-muted">Commande minimum chez ce fournisseur : {{ formatNumber(selected.min_quantity) }} {{ plural(product.unit) }}. Grosse quantité ou personnalisation ? Demandez un devis gratuit à tous les fournisseurs.</p>
                        <p v-if="form.errors.quantity" class="error">{{ form.errors.quantity }}</p>
                        <div class="flex flex-wrap gap-3">
                            <button v-if="user && on('orders')" type="button" class="btn-gold" :disabled="form.processing || selected.stock < selected.min_quantity" @click="addToCart"><Icon name="cart" /> Ajouter au panier</button>
                            <Link v-else-if="on('orders')" href="/connexion" class="btn-gold"><Icon name="cart" /> Se connecter pour commander</Link>
                            <Link v-if="on('quotes')" :href="`/demandes-de-devis/nouvelle?produit=${product.slug}&quantite=${form.quantity}`" class="btn-outline"><Icon name="quote" /> Demander un devis</Link>
                            <Link v-if="on('messaging')" :href="`/messages/${selected.shop.slug}?produit=${product.id}`" class="btn border border-line bg-white text-ink hover:bg-navy-50 hover:text-ink"><Icon name="message" /> Poser une question</Link>
                        </div>
                    </div>
                    <div v-else-if="supplierOffer" class="rounded-lg bg-navy-50 p-3 text-sm text-navy-900">
                        <template v-if="supplierOffer.has_offer">
                            Vous vendez déjà ce produit.
                            <Link :href="`/fournisseur/produits/${supplierOffer.offer_id}/edit`" class="font-bold">Modifier mon offre</Link>
                        </template>
                        <template v-else>
                            Vous avez ce produit en stock ?
                            <Link :href="`/fournisseur/produits/create?produit=${product.id}`" class="btn-primary btn-sm ml-2"><Icon name="plus" :size="14" /> Vendre aussi ce produit</Link>
                        </template>
                    </div>
                    <p v-else class="rounded-lg bg-navy-50 p-3 text-xs text-navy-900">Les commandes se passent avec un compte acheteur.</p>
                </div>

                <aside id="offres" class="scroll-mt-40 space-y-3">
                    <div class="card overflow-hidden">
                        <div class="flex items-center justify-between gap-2 border-b border-line px-4 py-3">
                            <p class="font-extrabold">Comparer les offres <span class="text-xs font-semibold text-muted">({{ offers.length }})</span></p>
                            <div v-if="offers.length > 1" class="flex rounded-lg border border-line text-xs font-semibold">
                                <button type="button" class="rounded-l-lg px-2 py-1" :class="sort === 'prix' ? 'bg-navy-900 text-white' : ''" @click="sort = 'prix'">Prix</button>
                                <button type="button" class="px-2 py-1" :class="sort === 'delai' ? 'bg-navy-900 text-white' : ''" @click="sort = 'delai'">Délai</button>
                                <button type="button" class="rounded-r-lg px-2 py-1" :class="sort === 'note' ? 'bg-navy-900 text-white' : ''" @click="sort = 'note'">Note</button>
                            </div>
                        </div>
                        <ul>
                            <li v-for="offer in sortedOffers" :key="offer.id">
                                <button type="button" class="flex w-full gap-3 border-b border-line px-4 py-3 text-left last:border-0 hover:bg-navy-50"
                                    :class="offer.id === selected.id ? 'bg-navy-50 ring-2 ring-inset ring-navy-600' : ''" @click="selectedId = offer.id">
                                    <span class="mt-1 grid h-4 w-4 shrink-0 place-items-center rounded-full border-2" :class="offer.id === selected.id ? 'border-navy-600' : 'border-line'">
                                        <span v-if="offer.id === selected.id" class="h-2 w-2 rounded-full bg-navy-600" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-1">
                                            <span class="font-bold">{{ offer.shop.name }}</span> <span v-if="offer.shop.is_official" class="rounded bg-gold-500 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-navy-950">Officiel</span>
                                            <span v-if="offer.id === cheapestId && offers.length > 1" class="rounded bg-gold-100 px-1.5 text-[10px] font-bold text-navy-900">Meilleur prix</span>
                                            <span v-if="offer.id === fastestId && offers.length > 1 && fastestId !== cheapestId" class="rounded bg-emerald-50 px-1.5 text-[10px] font-bold text-emerald-700">Plus rapide</span>
                                        </span>
                                        <Stars :rating="offer.shop.rating" :count="offer.shop.reviews_count" />
                                        <span class="block text-xs text-muted">{{ offer.shop.city }} · vérifié<template v-if="offer.shop.verified_at"> depuis {{ formatDate(offer.shop.verified_at) }}</template></span>
                                        <span class="mt-1 block text-xs text-muted">Min. {{ formatNumber(offer.min_quantity) }} · {{ delay(offer.delivery_days) }}</span>
                                    </span>
                                    <span class="text-right">
                                        <span class="block font-extrabold" :class="offer.promo_percent ? 'text-red-700' : 'text-navy-900'">{{ fcfa(offer.price) }}</span>
                                        <s v-if="offer.original_price" class="block text-[11px] text-muted">{{ fcfa(offer.original_price) }}</s>
                                        <span v-if="offer.lowest_price < offer.price" class="block text-[11px] text-muted">dès {{ fcfa(offer.lowest_price) }}</span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <div class="card space-y-2 p-4 text-xs">
                        <p class="flex gap-2"><Icon name="shield" :size="16" class="shrink-0 text-navy-600" /> Fournisseurs vérifiés par DEAL TO DEAL. Vous commandez et échangez uniquement sur la plateforme.</p>
                        <p class="flex gap-2"><Icon name="truck" :size="16" class="shrink-0 text-navy-600" /> Livraison suivie, offerte dès 300 000 FCFA par fournisseur.</p>
                    </div>
                </aside>
            </div>

            <section class="card p-5">
                <h2 class="mb-2 font-extrabold">Description</h2>
                <p class="whitespace-pre-line text-sm text-ink/80">{{ product.description || 'Pas encore de description.' }}</p>
            </section>

            <section v-if="on('reviews')" id="avis" class="card scroll-mt-40 space-y-5 p-5">
                <h2 class="font-extrabold">Avis des acheteurs</h2>
                <template v-if="product.reviews_count">
                    <RatingSummary :rating="product.rating" :count="product.reviews_count" :distribution="reviews.distribution" />
                    <article v-for="r in reviews.items.slice(0, shownReviews)" :key="r.id" class="border-t border-line pt-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="font-bold">{{ r.author }}<span v-if="r.city" class="font-normal text-muted"> · {{ r.city }}</span></p>
                            <Stars :rating="r.rating" :size="15" :show-value="false" />
                        </div>
                        <p class="text-xs text-muted">{{ formatDate(r.created_at) }} · {{ formatNumber(r.quantity) }} {{ plural(r.unit) }} chez {{ r.shop_name }}</p>
                        <p v-if="r.comment" class="mt-2 whitespace-pre-line">{{ r.comment }}</p>
                        <p v-if="r.reply" class="mt-2 rounded-lg bg-navy-50 p-3 text-xs"><strong>Réponse de {{ r.shop_name }} :</strong> {{ r.reply }}</p>
                    </article>
                    <button v-if="reviews.items.length > shownReviews" type="button" class="btn-outline btn-sm" @click="shownReviews += 10">Voir plus d'avis</button>
                </template>
                <p v-else class="text-sm text-muted">Pas encore d'avis. Seuls les commerçants qui ont reçu ce produit peuvent en laisser un.</p>
            </section>

            <section v-if="similar.length">
                <h2 class="section-title mb-3">Produits similaires</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <ProductCard v-for="p in similar" :key="p.id" :product="p" />
                </div>
            </section>
        </div>
    </ShopLayout>
</template>
