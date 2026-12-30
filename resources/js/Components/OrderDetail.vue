<script setup>
import { Link } from '@inertiajs/vue3';
import StatusBadge from './StatusBadge.vue';
import ProductImage from './ProductImage.vue';
import Icon from './Icon.vue';
import { fcfa, formatDate, plural } from '@/utils';

defineProps({ order: Object, party: { type: String, default: 'shop' } });
</script>

<template>
    <div class="space-y-4">
        <div class="card flex flex-wrap items-center gap-4 p-5">
            <div class="flex-1">
                <h1 class="text-xl font-extrabold">Commande {{ order.reference }}</h1>
                <p class="text-xs text-muted">Passée le {{ formatDate(order.created_at, true) }}
                    <template v-if="party === 'shop'"> · Fournisseur : {{ order.shop?.name }}</template>
                    <template v-else> · Client {{ order.buyer?.code }}</template>
                </p>
            </div>
            <StatusBadge :status="order.status" :label="order.status_label" />
        </div>

        <div class="card p-5">
            <p class="mb-4 font-extrabold">Suivi</p>
            <p v-if="order.cancelled_at" class="rounded-lg bg-red-50 p-3 text-sm font-semibold text-red-700">Commande annulée le {{ formatDate(order.cancelled_at, true) }}.</p>
            <ol v-else class="grid gap-3 sm:grid-cols-5">
                <li v-for="(step, i) in order.timeline" :key="i" class="flex items-start gap-2">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-xs font-bold" :class="step.at ? 'bg-navy-900 text-white' : 'bg-line text-muted'">
                        <Icon v-if="step.at" name="check" :size="14" /><template v-else>{{ i + 1 }}</template>
                    </span>
                    <span><span class="block text-xs font-bold" :class="step.at ? 'text-ink' : 'text-muted'">{{ step.label }}</span>
                        <span class="text-[11px] text-muted">{{ step.at ? formatDate(step.at, true) : 'À venir' }}</span></span>
                </li>
            </ol>
        </div>

        <div class="grid gap-4 lg:grid-cols-[1fr_300px]">
            <div class="card self-start overflow-hidden">
                <table v-stack class="data-table">
                    <thead><tr><th>Produit</th><th class="text-right">Prix unitaire</th><th class="text-right">Quantité</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        <tr v-for="item in order.items" :key="item.id">
                            <td>
                                <div class="flex items-center gap-3">
                                    <ProductImage :src="item.image_url" :icon="item.icon" class="h-10 w-10 shrink-0" />
                                    <Link v-if="item.product_slug" :href="`/produits/${item.product_slug}`" class="font-semibold text-ink">{{ item.product_name }}</Link>
                                    <span v-else class="font-semibold">{{ item.product_name }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap text-right">{{ fcfa(item.unit_price) }}</td>
                            <td class="whitespace-nowrap text-right">{{ item.quantity }} {{ item.quantity > 1 ? plural(item.unit) : item.unit }}</td>
                            <td class="whitespace-nowrap text-right font-bold">{{ fcfa(item.line_total) }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="space-y-1 border-t border-line p-4 text-sm">
                    <div class="flex justify-between"><span class="text-muted">Sous-total</span><span>{{ fcfa(order.subtotal) }}</span></div>
                    <div class="flex justify-between"><span class="text-muted">Livraison</span><span>{{ order.delivery_fee ? fcfa(order.delivery_fee) : 'Offerte' }}</span></div>
                    <div class="flex justify-between text-base font-extrabold text-navy-900"><span>Total</span><span>{{ fcfa(order.total) }}</span></div>
                </div>
            </div>
            <div class="space-y-4">
                <div class="card p-4 text-sm">
                    <p class="mb-2 font-extrabold">Livraison</p>
                    <template v-if="order.delivery.masked">
                        <p>{{ order.delivery.delivery_city }}</p>
                        <p class="mt-1 text-xs text-muted">Adresse et téléphone masqués : la commande est terminée.</p>
                    </template>
                    <template v-else>
                        <p class="font-semibold">{{ order.delivery.delivery_name }}</p>
                        <p>{{ order.delivery.delivery_address }}, {{ order.delivery.delivery_city }}</p>
                        <p>{{ order.delivery.delivery_phone }}</p>
                        <p v-if="party === 'buyer'" class="mt-1 text-xs text-muted">Pour cette livraison uniquement. Ces coordonnées seront masquées une fois la commande livrée.</p>
                    </template>
                    <p v-if="order.note" class="mt-2 rounded bg-navy-50 p-2 text-xs">{{ order.note }}</p>
                </div>
                <div class="card p-4 text-sm">
                    <p class="mb-2 font-extrabold">Paiement</p>
                    <p>{{ order.payment_method_label }}</p>
                    <StatusBadge :status="order.payment_status" :label="order.payment_status_label" class="mt-1" />
                </div>
                <Link v-if="order.dispute" :href="order.dispute.url" class="card block space-y-1 p-4 text-sm text-ink hover:text-ink" :class="order.dispute.is_open && 'border-amber-300 bg-amber-50'">
                    <span class="flex items-center gap-2 font-extrabold"><Icon name="alert" :size="16" /> Réclamation {{ order.dispute.reference }}</span>
                    <span class="block text-xs">{{ order.dispute.status_label }} · voir le dossier ›</span>
                </Link>
                <Link v-if="order.message_url" :href="order.message_url" class="btn-outline w-full"><Icon name="message" :size="16" /> {{ party === 'buyer' ? 'Écrire au client' : 'Écrire au fournisseur' }}</Link>
                <slot />
            </div>
        </div>
    </div>
</template>
