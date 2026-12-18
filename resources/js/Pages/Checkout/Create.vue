<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

const props = defineProps({ cart: Object, paymentMethods: Array, defaults: Object, testMode: Boolean, onlinePayment: Boolean });

const form = useForm({
    delivery_name: props.defaults.delivery_name || '',
    delivery_phone: props.defaults.delivery_phone || '',
    delivery_city: props.defaults.delivery_city || '',
    delivery_address: '',
    note: '',
    payment_method: props.paymentMethods.find((m) => m.available)?.value || '',
});

const colors = { wave: 'text-sky-600', orange_money: 'text-orange-600', free_money: 'text-red-600', carte: 'text-navy-900', livraison: 'text-emerald-700' };
</script>

<template>
    <Head title="Validation de la commande" />
    <ShopLayout>
        <form class="mx-auto grid max-w-[1400px] gap-6 px-4 lg:grid-cols-[1fr_360px]" @submit.prevent="form.post('/commande')">
            <div class="space-y-4">
                <Link href="/panier" class="inline-flex items-center gap-1 text-xs font-semibold"><Icon name="back" :size="14" /> Retour au panier</Link>
                <h1 class="text-2xl font-extrabold">Validation de la commande</h1>
                <p v-if="form.errors.cart" class="error text-sm">{{ form.errors.cart }}</p>

                <section class="card space-y-4 p-5">
                    <p class="flex items-center gap-2 text-base font-extrabold"><Icon name="pin" /> Adresse de livraison</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="delivery_name">Destinataire (boutique ou nom)</label>
                            <input id="delivery_name" v-model="form.delivery_name" class="field" required />
                            <p v-if="form.errors.delivery_name" class="error">{{ form.errors.delivery_name }}</p>
                        </div>
                        <div>
                            <label class="label" for="delivery_phone">Téléphone</label>
                            <input id="delivery_phone" v-model="form.delivery_phone" type="tel" class="field" placeholder="77 000 00 00" required />
                            <p v-if="form.errors.delivery_phone" class="error">{{ form.errors.delivery_phone }}</p>
                        </div>
                        <div>
                            <label class="label" for="delivery_city">Ville ou quartier</label>
                            <input id="delivery_city" v-model="form.delivery_city" class="field" placeholder="Pikine" required />
                            <p v-if="form.errors.delivery_city" class="error">{{ form.errors.delivery_city }}</p>
                        </div>
                        <div>
                            <label class="label" for="delivery_address">Adresse précise</label>
                            <input id="delivery_address" v-model="form.delivery_address" class="field" placeholder="Marché, rue, repère" required />
                            <p v-if="form.errors.delivery_address" class="error">{{ form.errors.delivery_address }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="label" for="note">Instructions pour le fournisseur (facultatif)</label>
                        <textarea id="note" v-model="form.note" rows="2" class="field" />
                    </div>
                </section>

                <section class="card space-y-3 p-5">
                    <p class="flex items-center gap-2 text-base font-extrabold"><Icon name="wallet" /> Moyen de paiement</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label v-for="m in paymentMethods" :key="m.value" class="flex cursor-pointer items-center gap-3 rounded-lg border p-3"
                            :class="[form.payment_method === m.value ? 'border-navy-600 bg-navy-50 ring-2 ring-navy-100' : 'border-line', !m.available && 'cursor-not-allowed opacity-50']">
                            <input v-model="form.payment_method" type="radio" :value="m.value" :disabled="!m.available" class="accent-navy-900" />
                            <span class="font-bold" :class="colors[m.value]">{{ m.label }}</span>
                            <span v-if="m.note" class="ml-auto text-right text-[11px] font-semibold text-muted">{{ m.available ? m.note : `Indisponible : ${m.note.toLowerCase()}` }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.payment_method" class="error">{{ form.errors.payment_method }}</p>
                    <p v-if="onlinePayment && form.payment_method !== 'livraison'" class="flex items-start gap-2 text-xs text-muted"><Icon name="shield" :size="14" class="mt-px shrink-0" />Après confirmation, vous passez sur la page de paiement sécurisée. Le fournisseur reçoit la commande dès que le paiement est validé.</p>
                    <p v-if="testMode" class="rounded-lg bg-gold-100 p-3 text-xs text-navy-950">Mode test : aucun argent réel n'est prélevé.</p>
                </section>
            </div>

            <aside class="card h-fit space-y-3 p-5 lg:sticky lg:top-36">
                <p class="text-base font-extrabold">Votre commande</p>
                <div v-for="g in cart.groups" :key="g.shop.id" class="space-y-1 border-b border-line pb-3">
                    <p class="text-xs font-bold text-navy-900">{{ g.shop.name }}</p>
                    <div v-for="l in g.lines" :key="l.id" class="flex justify-between gap-3 text-xs">
                        <span class="text-muted">{{ l.quantity }} × {{ l.product.name }}</span>
                        <span class="shrink-0 font-semibold">{{ fcfa(l.line_total) }}</span>
                    </div>
                    <div class="flex justify-between text-xs"><span class="text-muted">Livraison</span><span>{{ g.delivery_fee ? fcfa(g.delivery_fee) : 'Offerte' }}</span></div>
                </div>
                <div class="flex justify-between text-base"><span class="font-bold">Total à payer</span><span class="font-extrabold text-navy-900">{{ fcfa(cart.total) }}</span></div>
                <button type="submit" class="btn-gold w-full" :disabled="form.processing">{{ onlinePayment && form.payment_method !== 'livraison' ? 'Confirmer et payer' : 'Confirmer la commande' }}</button>
            </aside>
        </form>
    </ShopLayout>
</template>
