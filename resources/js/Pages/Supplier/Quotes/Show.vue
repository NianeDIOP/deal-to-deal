<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate, formatNumber, plural } from '@/utils';

const props = defineProps({ request: Object, myQuote: Object, canQuote: Boolean, messageUrl: String });

const form = useForm({
    unit_price: props.myQuote?.unit_price || props.request.target_price || '',
    quantity: props.myQuote?.quantity || props.request.quantity,
    delivery_days: props.myQuote?.delivery_days ?? 2,
    valid_days: 5,
    message: props.myQuote?.message || '',
});
const total = computed(() => (Number(form.unit_price) || 0) * (Number(form.quantity) || 0));
function submit() {
    form.post(`/fournisseur/demandes-de-devis/${props.request.id}/devis`, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Demande ${request.reference}`" />
    <DashboardLayout :title="`Demande ${request.reference}`">
        <template #actions><Link href="/fournisseur/demandes-de-devis" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Retour</Link></template>

        <div class="grid max-w-6xl gap-6 lg:grid-cols-2">
            <section class="card space-y-3 p-5 text-sm">
                <div class="flex items-start justify-between gap-3"><h2 class="text-lg font-extrabold">{{ request.title }}</h2><StatusBadge :status="request.status" :label="request.status_label" /></div>
                <dl class="space-y-2">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Client</dt><dd class="font-semibold">{{ request.buyer?.code }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Quantité</dt><dd class="font-semibold">{{ formatNumber(request.quantity) }} {{ plural(request.unit) }}</dd></div>
                    <div v-if="request.target_price" class="flex justify-between gap-3"><dt class="text-muted">Budget indiqué</dt><dd class="font-semibold">{{ fcfa(request.target_price) }} / {{ request.unit }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Livraison</dt><dd class="text-right font-semibold">{{ request.delivery_city }}<template v-if="request.needed_by">, avant le {{ formatDate(request.needed_by) }}</template></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Répondre avant le</dt><dd class="font-semibold">{{ formatDate(request.expires_at, true) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Devis déjà reçus</dt><dd class="font-semibold">{{ request.quotes_count }}</dd></div>
                </dl>
                <p v-if="request.details" class="whitespace-pre-line rounded-lg bg-navy-50 p-3">{{ request.details }}</p>
                <Link v-if="request.product" :href="`/produits/${request.product.slug}`" class="text-xs font-semibold">Voir le produit concerné ›</Link>
            </section>

            <section class="card h-fit space-y-4 p-5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-lg font-extrabold">{{ myQuote ? 'Mon devis' : 'Envoyer un devis' }}</h2>
                    <StatusBadge v-if="myQuote" :status="myQuote.status" :label="myQuote.status_label" />
                </div>
                <Link v-if="messageUrl" :href="messageUrl" class="btn-outline btn-sm"><Icon name="message" :size="14" /> Écrire au client</Link>
                <form v-if="canQuote" class="space-y-4" @submit.prevent="submit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label class="label" for="up">Prix unitaire (FCFA)</label><input id="up" v-model.number="form.unit_price" type="number" min="1" class="field" required /><p v-if="form.errors.unit_price" class="error">{{ form.errors.unit_price }}</p></div>
                        <div><label class="label" for="qt">Quantité proposée</label><input id="qt" v-model.number="form.quantity" type="number" min="1" class="field" required /><p v-if="form.errors.quantity" class="error">{{ form.errors.quantity }}</p></div>
                        <div><label class="label" for="dd">Délai de livraison (jours)</label><input id="dd" v-model.number="form.delivery_days" type="number" min="0" max="60" class="field" required /><p v-if="form.errors.delivery_days" class="error">{{ form.errors.delivery_days }}</p></div>
                        <div><label class="label" for="vd">Devis valable (jours)</label><input id="vd" v-model.number="form.valid_days" type="number" min="1" max="30" class="field" required /><p v-if="form.errors.valid_days" class="error">{{ form.errors.valid_days }}</p></div>
                    </div>
                    <div>
                        <label class="label" for="ms">Message au commerçant (facultatif)</label>
                        <textarea id="ms" v-model="form.message" rows="3" class="field" placeholder="Marquage compris, échantillon possible…" />
                        <p class="mt-1 text-xs text-muted">N'indiquez ni téléphone ni adresse : les échanges passent par DEAL TO DEAL.</p>
                        <p v-if="form.errors.message" class="error">{{ form.errors.message }}</p>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <p class="text-sm">Total : <span class="text-lg font-extrabold text-navy-900">{{ fcfa(total) }}</span></p>
                        <button type="submit" class="btn-gold" :disabled="form.processing"><Icon name="send" :size="16" /> {{ myQuote ? 'Mettre à jour' : 'Envoyer le devis' }}</button>
                    </div>
                </form>
                <template v-else>
                    <p v-if="myQuote" class="text-sm">{{ fcfa(myQuote.unit_price) }} × {{ formatNumber(myQuote.quantity) }} = <strong>{{ fcfa(myQuote.total) }}</strong></p>
                    <p class="text-sm text-muted">{{ myQuote ? 'Ce devis ne peut plus être modifié.' : 'Vous ne pouvez pas répondre à cette demande.' }}</p>
                    <Link v-if="myQuote?.order_id" :href="`/fournisseur/commandes/${myQuote.order_id}`" class="btn-primary btn-sm">Voir la commande</Link>
                </template>
            </section>
        </div>
    </DashboardLayout>
</template>
