<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductCard from '@/Components/ProductCard.vue';
import ProductImage from '@/Components/ProductImage.vue';
import Icon from '@/Components/Icon.vue';
import { formatNumber } from '@/utils';

defineProps({ categories: Array, featured: Array, latest: Array, shops: Array, stats: Object });
</script>

<template>
    <Head title="Grossistes et fournisseurs du Sénégal" />
    <ShopLayout>
        <div class="mx-auto max-w-7xl space-y-8 px-4">
            <!-- Bannière -->
            <section class="grid gap-4 lg:grid-cols-[220px_1fr]">
                <div class="card hidden p-3 lg:block">
                    <p class="px-2 pb-2 text-sm font-extrabold">Catégories</p>
                    <ul>
                        <template v-for="c in categories" :key="c.id">
                            <li><Link :href="`/catalogue?categorie=${c.slug}`" class="block rounded-md px-2 py-1.5 font-semibold text-ink hover:bg-navy-50">{{ c.name }}</Link></li>
                            <li v-for="child in c.children" :key="child.id">
                                <Link :href="`/catalogue?categorie=${child.slug}`" class="block rounded-md px-2 py-1 pl-5 text-[13px] text-muted hover:bg-navy-50 hover:text-ink">{{ child.name }}</Link>
                            </li>
                        </template>
                    </ul>
                </div>
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-navy-900 via-navy-800 to-navy-600 p-8 text-white sm:p-10">
                    <p class="text-xs font-bold uppercase tracking-widest text-gold-500">Achat en gros · Sénégal</p>
                    <h1 class="mt-3 max-w-xl text-3xl font-extrabold leading-tight sm:text-4xl">Achetez en gros directement auprès des fournisseurs vérifiés</h1>
                    <p class="mt-3 max-w-lg text-white/80">Vêtements, chaussures et électronique : prix dégressifs selon la quantité, paiement mobile protégé et livraison suivie.</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <Link href="/catalogue" class="btn-gold">Voir le catalogue <Icon name="arrow" :size="16" /></Link>
                        <Link href="/inscription?role=fournisseur" class="btn border border-white/40 text-white hover:bg-white/10 hover:text-white">Devenir fournisseur</Link>
                    </div>
                    <div class="mt-8 flex gap-8 text-sm">
                        <div><p class="text-2xl font-extrabold text-gold-500">{{ formatNumber(stats.suppliers) }}</p><p class="text-white/70">fournisseurs vérifiés</p></div>
                        <div><p class="text-2xl font-extrabold text-gold-500">{{ formatNumber(stats.products) }}</p><p class="text-white/70">produits en gros</p></div>
                    </div>
                </div>
            </section>

            <!-- Garanties -->
            <section class="grid gap-3 sm:grid-cols-3">
                <div v-for="g in [
                    { icon: 'shield', title: 'Paiement protégé', text: 'Le fournisseur est payé après la réception de votre commande.' },
                    { icon: 'store', title: 'Fournisseurs vérifiés', text: 'Registre de commerce et NINEA contrôlés par notre équipe.' },
                    { icon: 'truck', title: 'Livraison suivie', text: 'Suivez chaque étape, de la confirmation à la livraison.' },
                ]" :key="g.title" class="card flex items-start gap-3 p-4">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-gold-100 text-navy-900"><Icon :name="g.icon" /></span>
                    <div><p class="font-bold">{{ g.title }}</p><p class="text-xs text-muted">{{ g.text }}</p></div>
                </div>
            </section>

            <!-- Produits à la une -->
            <section v-if="featured.length">
                <div class="mb-3 flex items-end justify-between">
                    <h2 class="section-title">Produits à la une</h2>
                    <Link href="/catalogue" class="text-xs font-bold">Tout voir ›</Link>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                    <ProductCard v-for="p in featured" :key="p.id" :product="p" />
                </div>
            </section>

            <!-- Catégories -->
            <section>
                <h2 class="section-title mb-3">Catégories populaires</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                    <template v-for="c in categories" :key="c.id">
                        <Link v-for="child in c.children" :key="child.id" :href="`/catalogue?categorie=${child.slug}`" class="card p-3 text-center text-ink hover:text-navy-600 hover:shadow-md">
                            <ProductImage :icon="child.icon" class="mx-auto aspect-square w-full" />
                            <p class="mt-2 text-[13px] font-bold">{{ child.name }}</p>
                            <p class="text-xs text-muted">{{ formatNumber(child.products_count) }} produits</p>
                        </Link>
                    </template>
                </div>
            </section>

            <!-- Fournisseurs -->
            <section v-if="shops.length">
                <h2 class="section-title mb-3">Fournisseurs vérifiés</h2>
                <div class="grid gap-3 md:grid-cols-3">
                    <div v-for="s in shops" :key="s.id" class="card p-5">
                        <div class="flex items-center gap-3">
                            <span class="grid h-12 w-12 place-items-center rounded-lg bg-navy-900 text-lg font-extrabold text-white">{{ s.name.slice(0, 2).toUpperCase() }}</span>
                            <div>
                                <p class="font-extrabold">{{ s.name }} <span class="ml-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Vérifié</span></p>
                                <p class="flex items-center gap-1 text-xs text-muted"><Icon name="pin" :size="13" /> {{ s.city }} · {{ s.products_count }} produits</p>
                            </div>
                        </div>
                        <p class="mt-3 line-clamp-2 text-xs text-muted">{{ s.description }}</p>
                        <Link :href="`/catalogue?fournisseur=${s.slug}`" class="btn-outline btn-sm mt-4 w-full">Voir la boutique</Link>
                    </div>
                </div>
            </section>

            <!-- Nouveautés -->
            <section v-if="latest.length">
                <h2 class="section-title mb-3">Nouveautés</h2>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
                    <ProductCard v-for="p in latest" :key="p.id" :product="p" />
                </div>
            </section>
        </div>
    </ShopLayout>
</template>
