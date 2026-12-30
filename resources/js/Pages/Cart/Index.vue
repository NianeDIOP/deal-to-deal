<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductImage from '@/Components/ProductImage.vue';
import QuantityInput from '@/Components/QuantityInput.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatNumber, plural } from '@/utils';

const props = defineProps({ cart: Object, freeDeliveryThreshold: Number });

function updateQuantity(line) {
    router.patch(`/panier/${line.id}`, { quantity: line.quantity }, { preserveScroll: true });
}
function remove(line) {
    router.delete(`/panier/${line.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Panier" />
    <ShopLayout>
        <div class="mx-auto max-w-[1400px] px-4">
            <h1 class="mb-4 text-2xl font-extrabold">Mon panier <span class="text-base font-semibold text-muted">({{ cart.count }} article{{ cart.count > 1 ? 's' : '' }})</span></h1>

            <div v-if="!cart.count" class="card p-10 text-center">
                <Icon name="cart" :size="40" class="mx-auto text-navy-600" />
                <p class="mt-3 font-bold">Votre panier est vide.</p>
                <Link href="/catalogue" class="btn-primary mt-4">Parcourir le catalogue</Link>
            </div>

            <div v-else class="grid gap-6 lg:grid-cols-[1fr_340px]">
                <div class="space-y-4">
                    <div v-for="group in cart.groups" :key="group.shop.id" class="card overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-line bg-navy-50 px-4 py-3">
                            <p class="flex min-w-0 items-center gap-2 font-bold"><Icon name="store" :size="16" class="shrink-0" /> <span class="truncate">{{ group.shop.name }}</span> <span class="shrink-0 text-xs font-normal text-muted">· {{ group.shop.city }}</span></p>
                            <p class="whitespace-nowrap text-xs text-muted">Livraison : <span class="font-semibold text-ink">{{ group.delivery_fee ? fcfa(group.delivery_fee) : 'offerte' }}</span></p>
                        </div>
                        <div v-for="line in group.lines" :key="line.id" class="flex flex-wrap gap-4 border-b border-line p-4 last:border-0">
                            <ProductImage :src="line.product.image_url" :icon="line.product.category_icon" class="h-20 w-20 shrink-0" />
                            <div class="min-w-48 flex-1">
                                <Link :href="`/produits/${line.product.slug}`" class="font-semibold text-ink">{{ line.product.name }}</Link>
                                <p class="text-xs text-muted">{{ fcfa(line.unit_price) }} / {{ line.product.unit }} · min. {{ formatNumber(line.product.min_quantity) }} {{ plural(line.product.unit) }}<span v-if="line.promo_percent" class="ml-1 rounded bg-red-50 px-1 font-bold text-red-700">−{{ line.promo_percent }} %</span></p>
                                <p v-for="e in line.errors" :key="e" class="error">{{ e }}</p>
                                <div class="mt-2 flex items-center gap-3">
                                    <QuantityInput v-model="line.quantity" :min="1" :max="line.product.stock" @commit="updateQuantity(line)" />
                                    <button type="button" class="text-xs font-semibold text-red-600 hover:underline" @click="remove(line)">Retirer</button>
                                </div>
                            </div>
                            <p class="text-right text-base font-extrabold text-navy-900">{{ fcfa(line.line_total) }}</p>
                        </div>
                    </div>
                </div>

                <aside class="card h-fit space-y-3 p-5 lg:sticky lg:top-36">
                    <p class="text-base font-extrabold">Récapitulatif</p>
                    <div class="flex justify-between"><span class="text-muted">Sous-total</span><span class="font-semibold">{{ fcfa(cart.subtotal) }}</span></div>
                    <div class="flex justify-between"><span class="text-muted">Livraison</span><span class="font-semibold">{{ cart.delivery_fee ? fcfa(cart.delivery_fee) : 'Offerte' }}</span></div>
                    <div class="flex justify-between border-t border-line pt-3 text-base"><span class="font-bold">Total</span><span class="font-extrabold text-navy-900">{{ fcfa(cart.total) }}</span></div>
                    <p v-if="cart.groups.length > 1" class="rounded-lg bg-navy-50 p-3 text-xs text-navy-900">Votre panier contient {{ cart.groups.length }} fournisseurs : une commande sera créée pour chacun.</p>
                    <p class="text-xs text-muted">Livraison offerte dès {{ fcfa(freeDeliveryThreshold) }} par fournisseur.</p>
                    <Link v-if="!cart.has_errors" href="/commande" class="btn-gold w-full">Valider la commande</Link>
                    <button v-else type="button" class="btn-gold w-full" disabled>Corrigez les quantités</button>
                </aside>
            </div>
        </div>
    </ShopLayout>
</template>
