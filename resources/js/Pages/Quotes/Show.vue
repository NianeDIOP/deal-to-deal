<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate, formatNumber, plural } from '@/utils';

const props = defineProps({ request: Object, quotes: Array, paymentMethods: Array, defaults: Object });

const canAccept = computed(() => props.request.status === 'ouverte' || props.request.status === 'expiree');
const sendable = computed(() => props.quotes.filter((q) => q.status === 'envoye' && q.is_valid));
const cheapestId = computed(() => sendable.value[0]?.id);
const fastestId = computed(() => [...sendable.value].sort((a, b) => a.delivery_days - b.delivery_days || a.unit_price - b.unit_price)[0]?.id);
const delay = (d) => (d === 0 ? 'le jour même' : d === 1 ? '24 h' : `${d} jours`);

const chosen = ref(null);
const confirmClose = ref(false);
const panel = ref(null);
const form = useForm({ ...props.defaults, delivery_address: '', payment_method: props.paymentMethods[0]?.value });

async function choose(quote) {
    chosen.value = quote;
    await nextTick();
    panel.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function accept() {
    form.post(`/demandes-de-devis/${props.request.id}/devis/${chosen.value.id}/accepter`, { preserveScroll: true });
}
function closeRequest() {
    router.post(`/demandes-de-devis/${props.request.id}/fermer`, {}, { preserveScroll: true, onFinish: () => (confirmClose.value = false) });
}
</script>

<template>
    <Head :title="`Demande ${request.reference}`" />
    <DashboardLayout :title="`Demande ${request.reference}`" subtitle="Comparez les devis reçus et choisissez le meilleur">
        <div class="mx-auto max-w-[1400px]">
            <nav class="mb-3 text-xs text-muted"><Link href="/demandes-de-devis">Mes demandes de devis</Link> › {{ request.reference }}</nav>
            <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h1 class="text-xl font-extrabold">Comparer les devis <span class="text-sm font-semibold text-muted">({{ quotes.length }})</span></h1>
                        <StatusBadge :status="request.status" :label="request.status_label" />
                    </div>

                    <article v-for="q in quotes" :key="q.id" class="card overflow-hidden border-l-4" :class="q.status === 'accepte' ? 'border-l-emerald-600' : q.id === cheapestId ? 'border-l-gold-500' : 'border-l-line'">
                        <div class="flex flex-wrap items-center gap-3 border-b border-line p-4">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-navy-900 text-sm font-extrabold text-white">{{ q.shop.name.slice(0, 2).toUpperCase() }}</span>
                            <div class="min-w-44 flex-1">
                                <p class="flex flex-wrap items-center gap-2 font-extrabold">{{ q.shop.name }}
                                    <span class="flex items-center gap-1 text-xs font-semibold text-emerald-700"><Icon name="shield" :size="13" /> Vérifié</span>
                                    <span v-if="q.id === cheapestId && sendable.length > 1" class="rounded bg-gold-100 px-1.5 text-[10px] font-bold text-navy-900">Meilleur prix</span>
                                    <span v-if="q.id === fastestId && sendable.length > 1" class="rounded bg-emerald-50 px-1.5 text-[10px] font-bold text-emerald-700">Plus rapide</span>
                                </p>
                                <p class="text-xs text-muted">Devis {{ q.reference }} · valable jusqu'au {{ formatDate(q.valid_until) }}</p>
                            </div>
                            <StatusBadge :status="q.status" :label="q.status === 'envoye' ? 'À vous de décider' : q.status_label" />
                        </div>
                        <div class="grid grid-cols-2 gap-3 p-4 text-sm sm:grid-cols-4">
                            <div><p class="text-xs text-muted">Prix proposé</p><p class="font-extrabold">{{ fcfa(q.unit_price) }} <span class="text-xs font-normal text-muted">/ {{ request.unit }}</span></p></div>
                            <div><p class="text-xs text-muted">Quantité</p><p class="font-bold">{{ formatNumber(q.quantity) }} {{ plural(request.unit) }}</p></div>
                            <div><p class="text-xs text-muted">Livraison</p><p class="font-bold">{{ delay(q.delivery_days) }}</p></div>
                            <div><p class="text-xs text-muted">Total du devis</p><p class="text-lg font-extrabold text-navy-900">{{ fcfa(q.total) }}</p></div>
                        </div>
                        <p v-if="q.message" class="mx-4 mb-4 whitespace-pre-line rounded-lg bg-navy-50 p-3 text-sm">{{ q.message }}</p>
                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-line p-3">
                            <Link :href="`/messages/${q.shop.slug}?demande=${request.id}`" class="btn btn-sm border border-line bg-white text-ink hover:bg-navy-50 hover:text-ink"><Icon name="message" :size="14" /> Négocier</Link>
                            <Link v-if="q.order_id" :href="`/mes-commandes/${q.order_id}`" class="btn-primary btn-sm">Voir la commande</Link>
                            <button v-else-if="q.is_valid && canAccept && q.status === 'envoye'" type="button" class="btn-gold btn-sm" @click="choose(q)"><Icon name="check" :size="14" /> Accepter ce devis</button>
                            <span v-else-if="q.status === 'envoye'" class="text-xs text-muted">Ce devis a expiré.</span>
                        </div>
                    </article>

                    <div v-if="!quotes.length" class="card space-y-2 p-10 text-center">
                        <Icon name="clock" :size="36" class="mx-auto text-navy-600" />
                        <p class="font-bold">{{ request.is_open ? 'En attente des fournisseurs' : 'Aucun devis reçu' }}</p>
                        <p v-if="request.is_open" class="text-sm text-muted">Les fournisseurs peuvent répondre jusqu'au {{ formatDate(request.expires_at) }}.</p>
                    </div>

                    <form v-if="chosen && canAccept" ref="panel" class="card space-y-4 border-2 border-gold-500 p-5" @submit.prevent="accept">
                        <p class="font-extrabold">Commander chez {{ chosen.shop.name }} : {{ fcfa(chosen.total) }}<span class="text-xs font-normal text-muted"> hors livraison</span></p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div><label class="label" for="dn">Nom du destinataire</label><input id="dn" v-model="form.delivery_name" class="field" required /><p v-if="form.errors.delivery_name" class="error">{{ form.errors.delivery_name }}</p></div>
                            <div><label class="label" for="dp">Téléphone</label><input id="dp" v-model="form.delivery_phone" class="field" required /><p v-if="form.errors.delivery_phone" class="error">{{ form.errors.delivery_phone }}</p></div>
                            <div><label class="label" for="dc">Ville</label><input id="dc" v-model="form.delivery_city" class="field" required /><p v-if="form.errors.delivery_city" class="error">{{ form.errors.delivery_city }}</p></div>
                            <div><label class="label" for="da">Adresse</label><input id="da" v-model="form.delivery_address" class="field" placeholder="Marché, rue, cantine…" required /><p v-if="form.errors.delivery_address" class="error">{{ form.errors.delivery_address }}</p></div>
                        </div>
                        <div>
                            <p class="label">Moyen de paiement</p>
                            <div class="flex flex-wrap gap-2">
                                <label v-for="m in paymentMethods" :key="m.value" class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold" :class="form.payment_method === m.value ? 'border-navy-600 bg-navy-50' : 'border-line'">
                                    <input v-model="form.payment_method" type="radio" :value="m.value" class="accent-navy-900" /> {{ m.label }}
                                </label>
                            </div>
                        </div>
                        <p v-if="form.errors.quote" class="error">{{ form.errors.quote }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="btn-gold" :disabled="form.processing">Accepter et commander</button>
                            <button type="button" class="btn-outline" @click="chosen = null">Annuler</button>
                        </div>
                        <p class="text-xs text-muted">Les autres devis seront déclinés. Le paiement en ligne n'est pas encore branché : aucun montant n'est débité.</p>
                    </form>
                </div>

                <aside class="space-y-4">
                    <div class="card space-y-2 p-5 text-sm">
                        <p class="font-extrabold">Demande {{ request.reference }}</p>
                        <p class="font-semibold">{{ request.title }}</p>
                        <dl class="space-y-1.5 text-xs">
                            <div class="flex justify-between gap-3"><dt class="text-muted">Quantité</dt><dd class="text-right font-semibold">{{ formatNumber(request.quantity) }} {{ plural(request.unit) }}</dd></div>
                            <div v-if="request.target_price" class="flex justify-between gap-3"><dt class="text-muted">Budget indiqué</dt><dd class="text-right font-semibold">{{ fcfa(request.target_price) }} / {{ request.unit }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Livraison</dt><dd class="text-right font-semibold">{{ request.delivery_city }}<template v-if="request.needed_by">, avant le {{ formatDate(request.needed_by) }}</template></dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Publiée</dt><dd class="text-right font-semibold">{{ formatDate(request.created_at, true) }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Réponses jusqu'au</dt><dd class="text-right font-semibold">{{ formatDate(request.expires_at) }}</dd></div>
                        </dl>
                        <p v-if="request.details" class="whitespace-pre-line rounded-lg bg-navy-50 p-3 text-xs">{{ request.details }}</p>
                        <Link v-if="request.product" :href="`/produits/${request.product.slug}`" class="block text-xs font-semibold">Voir le produit ›</Link>
                    </div>
                    <p class="flex gap-2 rounded-lg bg-emerald-50 p-3 text-xs text-emerald-800"><Icon name="shield" :size="16" class="shrink-0" /> Commandez toujours sur DEAL TO DEAL. Ne payez jamais un fournisseur en dehors de la plateforme.</p>
                    <div v-if="canAccept" class="text-center">
                        <button v-if="!confirmClose" type="button" class="text-xs font-semibold text-muted underline" @click="confirmClose = true">Fermer cette demande</button>
                        <div v-else class="card space-y-2 p-3 text-xs">
                            <p>Tous les devis reçus seront déclinés.</p>
                            <div class="flex justify-center gap-2"><button type="button" class="btn-danger btn-sm" @click="closeRequest">Oui, fermer</button><button type="button" class="btn-outline btn-sm" @click="confirmClose = false">Non</button></div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </DashboardLayout>
</template>
