<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import CategoryIcon from '@/Components/CategoryIcon.vue';
import Icon from '@/Components/Icon.vue';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatNumber } from '@/utils';

const props = defineProps({ products: Object, filters: Object, categories: Array, currentCategory: Object, currentShop: Object });
const user = computed(() => usePage().props.auth.user);
const on = (key) => usePage().props.features?.[key] !== false;

// Vitrine : initiales et couleur du fournisseur sans logo (comme sur sa carte).
const tones = ['bg-navy-800', 'bg-emerald-700', 'bg-navy-600', 'bg-slate-700', 'bg-amber-800'];
const shopTone = computed(() => props.currentShop && tones[props.currentShop.id % tones.length]);
const shopInitials = computed(() => {
    const name = props.currentShop?.name || '';
    return name.split(/\s+/).filter((w) => w.length > 2).slice(0, 2).map((w) => w[0]).join('').toUpperCase() || name.slice(0, 2).toUpperCase();
});

const form = reactive({
    prix_min: props.filters.prix_min || '',
    prix_max: props.filters.prix_max || '',
    tri: props.filters.tri || 'recent',
});

// Sur téléphone, les filtres sont repliés pour montrer les produits d'abord.
const showFilters = ref(false);

function apply(extra = {}) {
    showFilters.value = false;
    const query = { ...props.filters, ...form, ...extra };
    Object.keys(query).forEach((k) => (query[k] === '' || query[k] === null || query[k] === undefined) && delete query[k]);
    if (query.tri === 'recent') delete query.tri;
    router.get('/catalogue', query, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="currentCategory?.name || currentShop?.name || 'Catalogue'" />
    <ShopLayout>
        <div class="mx-auto grid max-w-[1400px] gap-6 px-4 lg:grid-cols-[240px_1fr]">
            <button type="button" class="btn-outline w-full lg:hidden" :aria-expanded="showFilters" @click="showFilters = !showFilters">
                <Icon :name="showFilters ? 'x' : 'menu'" :size="16" /> {{ showFilters ? 'Masquer les filtres' : 'Catégories et prix' }}
            </button>
            <aside class="space-y-4 lg:block" :class="!showFilters && 'hidden'">
                <div class="card p-4">
                    <p class="mb-2 font-extrabold">Catégories</p>
                    <button type="button" class="flex w-full items-center gap-2.5 rounded-md px-2 py-1.5 text-left font-semibold hover:bg-navy-50" :class="!filters.categorie ? 'bg-navy-50 text-navy-600' : 'text-ink'" @click="apply({ categorie: undefined, page: undefined })"><Icon name="grid" /> Toutes</button>
                    <template v-for="c in categories" :key="c.id">
                        <button type="button" class="flex w-full items-center gap-2.5 rounded-md px-2 py-1.5 text-left font-semibold hover:bg-navy-50" :class="filters.categorie === c.slug ? 'bg-navy-50 text-navy-600' : 'text-ink'" @click="apply({ categorie: c.slug, page: undefined })"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-navy-50 text-navy-800"><CategoryIcon :icon="c.icon" :size="17" /></span> {{ c.name }}</button>
                        <button v-for="child in c.children" :key="child.id" type="button" class="flex w-full items-center gap-2.5 rounded-md py-1 pl-5 pr-2 text-left text-[13px] hover:bg-navy-50" :class="filters.categorie === child.slug ? 'bg-navy-50 font-bold text-navy-600' : 'text-muted'" @click="apply({ categorie: child.slug, page: undefined })"><span class="grid w-7 shrink-0 place-items-center text-navy-600/70"><CategoryIcon :icon="child.icon" :size="16" /></span> {{ child.name }}</button>
                    </template>
                </div>
                <form class="card space-y-3 p-4" @submit.prevent="apply({ page: undefined })">
                    <p class="font-extrabold">Prix unitaire (FCFA)</p>
                    <div class="flex gap-2">
                        <input v-model="form.prix_min" type="number" min="0" placeholder="Min" class="field" aria-label="Prix minimum" />
                        <input v-model="form.prix_max" type="number" min="0" placeholder="Max" class="field" aria-label="Prix maximum" />
                    </div>
                    <button class="btn-primary w-full">Appliquer</button>
                </form>
            </aside>

            <section>
                <!-- Vitrine du fournisseur -->
                <div v-if="currentShop" class="card mb-4 overflow-hidden">
                    <div class="relative h-20 bg-gradient-to-r from-navy-900 via-navy-800 to-navy-600 sm:h-24">
                        <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 20% 30%, #FDB913 0 2px, transparent 3px), radial-gradient(circle at 70% 60%, #fff 0 1.5px, transparent 2.5px); background-size: 38px 38px, 52px 52px" />
                    </div>
                    <div class="px-4 pb-4 sm:px-5">
                        <div class="relative -mt-9 flex flex-wrap items-end gap-3 sm:-mt-10 sm:gap-4">
                            <img v-if="currentShop.logo_url" :src="currentShop.logo_url" :alt="`Logo de ${currentShop.name}`" class="h-[72px] w-[72px] shrink-0 rounded-2xl border-4 border-white bg-white object-cover shadow-md sm:h-20 sm:w-20" />
                            <span v-else class="grid h-[72px] w-[72px] shrink-0 place-items-center rounded-2xl border-4 border-white text-xl font-extrabold text-white shadow-md sm:h-20 sm:w-20" :class="shopTone">{{ shopInitials }}</span>
                            <div class="min-w-0 flex-1 pb-1 pt-10 sm:pt-11">
                                <h1 class="flex flex-wrap items-center gap-x-2 text-lg font-extrabold sm:text-xl">{{ currentShop.name }} <span v-if="currentShop.is_official" class="rounded bg-gold-500 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-navy-950">Officiel</span> <span class="flex items-center gap-1 rounded bg-emerald-50 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700"><Icon name="shield" :size="12" /> Fournisseur vérifié</span></h1>
                                <p v-if="currentShop.city" class="flex items-center gap-1 text-xs text-muted"><Icon name="pin" :size="12" class="shrink-0" /> {{ [currentShop.area, currentShop.city].filter(Boolean).join(', ') }}</p>
                            </div>
                            <div v-if="!user || user.role === 'acheteur'" class="flex w-full gap-2 sm:w-auto">
                                <Link v-if="on('messaging')" :href="`/messages/${currentShop.slug}`" class="btn-primary btn-sm flex-1 sm:flex-none"><Icon name="message" :size="14" /> Contacter</Link>
                                <Link v-if="on('quotes')" href="/demandes-de-devis/nouvelle" class="btn-outline btn-sm flex-1 sm:flex-none"><Icon name="quote" :size="14" /> <span class="sm:hidden">Devis</span><span class="hidden sm:inline">Demander un devis</span></Link>
                            </div>
                        </div>
                        <p v-if="currentShop.description" class="mt-3 max-w-3xl whitespace-pre-line text-sm text-ink/80">{{ currentShop.description }}</p>
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <p class="rounded-lg bg-[#F7F8FA] px-3 py-2 text-[11px] text-muted"><span class="block text-sm font-extrabold text-ink">{{ currentShop.rating ? `${String(currentShop.rating.toFixed(1)).replace('.', ',')} / 5` : 'Nouveau' }}</span>{{ currentShop.rating ? `${currentShop.reviews_count} avis` : 'pas encore d\'avis' }}</p>
                            <p class="rounded-lg bg-[#F7F8FA] px-3 py-2 text-[11px] text-muted"><span class="block text-sm font-extrabold text-ink">{{ formatNumber(currentShop.products_count) }}</span>produit{{ currentShop.products_count > 1 ? 's' : '' }} en vente</p>
                            <p class="rounded-lg bg-[#F7F8FA] px-3 py-2 text-[11px] text-muted"><span class="block text-sm font-extrabold text-ink">{{ currentShop.fastest_days === null ? '—' : currentShop.fastest_days <= 1 ? '24 h' : `${currentShop.fastest_days} jours` }}</span>livraison dès</p>
                            <p class="rounded-lg bg-[#F7F8FA] px-3 py-2 text-[11px] text-muted"><span class="block text-sm font-extrabold text-ink">{{ currentShop.verified_year || '—' }}</span>vérifié par DEAL TO DEAL</p>
                        </div>
                    </div>
                </div>

                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <component :is="currentShop ? 'h2' : 'h1'" :class="currentShop ? 'text-base font-extrabold' : 'text-xl font-extrabold'">{{ currentShop ? 'Produits de la boutique' : currentCategory?.name || { offres: 'Offres du jour', expedition: 'Prêt à expédier : livré en 24 h' }[filters.selection] || (filters.q ? `Résultats pour « ${filters.q} »` : 'Tout le catalogue') }}</component>
                        <p class="text-xs text-muted">{{ formatNumber(products.total) }} {{ products.total > 1 ? 'produits' : 'produit' }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold">Trier par
                        <select v-model="form.tri" class="field w-auto py-2" @change="apply({ page: undefined })">
                            <option value="recent">Nouveautés</option>
                            <option value="ventes">Meilleures ventes</option>
                            <option value="prix_asc">Prix croissant</option>
                            <option value="prix_desc">Prix décroissant</option>
                        </select>
                    </label>
                </div>
                <div v-if="products.data.length" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    <ProductCard v-for="p in products.data" :key="p.id" :product="p" />
                </div>
                <div v-else class="card p-10 text-center">
                    <p class="font-bold">Aucun produit ne correspond à votre recherche.</p>
                    <Link href="/catalogue" class="mt-2 inline-block text-sm font-semibold">Voir tout le catalogue</Link>
                </div>
                <Pagination :links="products.links" />
            </section>
        </div>
    </ShopLayout>
</template>
