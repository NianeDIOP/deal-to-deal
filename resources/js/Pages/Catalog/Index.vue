<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import CategoryIcon from '@/Components/CategoryIcon.vue';
import Icon from '@/Components/Icon.vue';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatNumber } from '@/utils';

const props = defineProps({ products: Object, filters: Object, categories: Array, currentCategory: Object, currentShop: Object });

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
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-extrabold">{{ currentShop?.name || currentCategory?.name || { offres: 'Offres du jour', expedition: 'Prêt à expédier : livré en 24 h' }[filters.selection] || (filters.q ? `Résultats pour « ${filters.q} »` : 'Tout le catalogue') }}</h1>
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
                <div v-if="currentShop" class="card mb-4 flex items-start gap-4 p-4">
                    <img v-if="currentShop.logo_url" :src="currentShop.logo_url" :alt="`Logo de ${currentShop.name}`" class="h-16 w-16 shrink-0 rounded-xl border border-line object-cover" />
                    <div class="min-w-0 text-sm">
                        <p v-if="currentShop.city" class="flex items-center gap-1 text-xs font-semibold text-navy-900"><Icon name="pin" :size="13" /> {{ [currentShop.area, currentShop.city].filter(Boolean).join(', ') }}</p>
                        <p class="mt-1 whitespace-pre-line text-muted">{{ currentShop.description || 'Fournisseur vérifié par DEAL TO DEAL.' }}</p>
                    </div>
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
