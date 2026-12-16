<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import ProductImage from '@/Components/ProductImage.vue';
import QuantityInput from '@/Components/QuantityInput.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate, formatNumber, plural, unitPriceFor } from '@/utils';

const props = defineProps({ product: Object, similar: Array });
const page = usePage();
const user = computed(() => page.props.auth.user);

const form = useForm({ product_id: props.product.id, quantity: props.product.min_quantity });
const unitPrice = computed(() => unitPriceFor(props.product, form.quantity));
const tiers = computed(() => [{ min_quantity: props.product.min_quantity, unit_price: props.product.price }, ...props.product.price_tiers]);

function addToCart() {
    form.post('/panier', { preserveScroll: true });
}
</script>

<template>
    <Head :title="product.name" />
    <ShopLayout>
        <div class="mx-auto max-w-7xl space-y-8 px-4">
            <nav class="text-xs text-muted">
                <Link href="/catalogue">Catalogue</Link>
                <template v-if="product.category.parent"> › <Link :href="`/catalogue?categorie=${product.category.parent.slug}`">{{ product.category.parent.name }}</Link></template>
                › <Link :href="`/catalogue?categorie=${product.category.slug}`">{{ product.category.name }}</Link>
            </nav>

            <div class="grid gap-6 lg:grid-cols-[1fr_1fr_300px]">
                <ProductImage :src="product.image_url" :icon="product.category.icon" :alt="product.name" size="lg" class="card aspect-square" />

                <div class="space-y-5">
                    <div>
                        <h1 class="text-2xl font-extrabold leading-tight">{{ product.name }}</h1>
                        <p class="mt-1 text-xs text-muted">{{ formatNumber(product.sold_count) }} {{ plural(product.unit) }} vendus · Stock : {{ formatNumber(product.stock) }}</p>
                    </div>

                    <div class="card overflow-hidden">
                        <p class="bg-navy-50 px-4 py-2 text-xs font-bold uppercase tracking-wide text-navy-900">Prix selon la quantité</p>
                        <div class="grid grid-cols-3 divide-x divide-line">
                            <div v-for="(t, i) in tiers" :key="i" class="px-4 py-3" :class="unitPrice === t.unit_price ? 'bg-gold-100' : ''">
                                <p class="text-lg font-extrabold text-navy-900">{{ fcfa(t.unit_price) }}</p>
                                <p class="text-xs text-muted">dès {{ formatNumber(t.min_quantity) }} {{ plural(product.unit) }}</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="!user || user.role === 'acheteur'" class="space-y-3">
                        <div class="flex flex-wrap items-center gap-4">
                            <QuantityInput v-model="form.quantity" :min="product.min_quantity" :max="product.stock" />
                            <p class="text-sm">Total : <span class="text-lg font-extrabold text-navy-900">{{ fcfa(unitPrice * form.quantity) }}</span></p>
                        </div>
                        <p class="text-xs text-muted">Commande minimum : {{ formatNumber(product.min_quantity) }} {{ plural(product.unit) }}</p>
                        <p v-if="form.errors.quantity" class="error">{{ form.errors.quantity }}</p>
                        <div class="flex flex-wrap gap-3">
                            <button v-if="user" type="button" class="btn-gold" :disabled="form.processing || product.stock < product.min_quantity" @click="addToCart"><Icon name="cart" /> Ajouter au panier</button>
                            <Link v-else href="/connexion" class="btn-gold"><Icon name="cart" /> Se connecter pour commander</Link>
                        </div>
                    </div>
                    <p v-else class="rounded-lg bg-navy-50 p-3 text-xs text-navy-900">Les commandes se passent avec un compte acheteur.</p>

                    <div class="card p-4">
                        <p class="mb-2 font-extrabold">Description</p>
                        <p class="whitespace-pre-line text-sm text-ink/80">{{ product.description || 'Pas encore de description.' }}</p>
                    </div>
                </div>

                <aside class="space-y-3">
                    <div class="card p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Vendu par</p>
                        <p class="mt-1 text-base font-extrabold">{{ product.shop.name }}</p>
                        <p class="mt-1 flex items-center gap-1 text-xs font-semibold text-emerald-700"><Icon name="shield" :size="14" /> Fournisseur vérifié<span v-if="product.shop.verified_at" class="font-normal text-muted">&nbsp;depuis {{ formatDate(product.shop.verified_at) }}</span></p>
                        <p class="mt-1 flex items-center gap-1 text-xs text-muted"><Icon name="pin" :size="14" /> {{ product.shop.city }} · {{ product.shop.products_count }} produits</p>
                        <Link :href="`/catalogue?fournisseur=${product.shop.slug}`" class="btn-outline btn-sm mt-3 w-full">Voir la boutique</Link>
                    </div>
                    <div class="card space-y-2 p-4 text-xs">
                        <p class="flex gap-2"><Icon name="shield" :size="16" class="shrink-0 text-navy-600" /> Paiement protégé : le fournisseur est payé après réception.</p>
                        <p class="flex gap-2"><Icon name="truck" :size="16" class="shrink-0 text-navy-600" /> Livraison suivie, offerte à Dakar dès 300 000 FCFA.</p>
                    </div>
                </aside>
            </div>

            <section v-if="similar.length">
                <h2 class="section-title mb-3">Produits similaires</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <ProductCard v-for="p in similar" :key="p.id" :product="p" />
                </div>
            </section>
        </div>
    </ShopLayout>
</template>
