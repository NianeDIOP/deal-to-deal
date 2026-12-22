<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate } from '@/utils';

const props = defineProps({
    account: Object, methods: Array, ready: Object, waiting: Object,
    received_total: Number, history: Object, commission_rates: Array, dispute_window_hours: Number,
});

const editing = ref(!props.account);
const form = useForm({
    payout_method: props.account?.method || 'wave',
    payout_number: props.account?.number || '',
    payout_name: props.account?.name || '',
    current_password: '',
});
const save = () => form.put('/fournisseur/reversements/compte', {
    preserveScroll: true,
    onSuccess: () => { editing.value = false; },
    onFinish: () => form.reset('current_password'),
});
const openPayout = ref(null);
const sameRate = computed(() => props.commission_rates.length > 0 && props.commission_rates.every((r) => !r.children.length && r.percent === props.commission_rates[0].percent));
const share = (o) => (o.cash_on_delivery ? `− ${fcfa(o.commission + o.refund)} à régler` : fcfa(o.net));
</script>

<template>
    <Head title="Mes reversements" />
    <DashboardLayout title="Mes reversements">
        <div class="mb-6 grid gap-4 sm:grid-cols-3">
            <div class="card p-5">
                <p class="text-xs font-semibold text-muted">{{ ready.totals.net >= 0 ? 'Prêt pour le prochain reversement' : 'Commissions à régler' }}</p>
                <p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(Math.abs(ready.totals.net)) }}</p>
                <p class="text-xs text-muted">{{ ready.totals.orders_count }} vente{{ ready.totals.orders_count > 1 ? 's' : '' }} reçue{{ ready.totals.orders_count > 1 ? 's' : '' }} par vos clients</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold text-muted">En attente</p>
                <p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(Math.max(0, waiting.totals.net)) }}</p>
                <p class="text-xs text-muted">Commandes en cours ou dans le délai de réclamation</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-semibold text-muted">Déjà reçu</p>
                <p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(received_total) }}</p>
            </div>
        </div>

        <details class="mb-6 rounded-lg border border-line bg-navy-50 px-4 py-3 text-sm text-navy-900">
            <summary class="cursor-pointer font-bold">Comment vous êtes payé</summary>
            <ul class="mt-1 list-disc space-y-1 pl-5">
                <li>Le client paie en ligne : DEAL TO DEAL garde l'argent jusqu'à ce qu'il ait reçu sa commande, puis {{ dispute_window_hours }} h sans réclamation.</li>
                <li>Chaque semaine, l'équipe vous envoie le total de ces ventes, moins la commission sur la marchandise (la livraison vous revient en entier).
                    <template v-if="sameRate"> Commission : {{ commission_rates[0].percent }}.</template>
                    <template v-else> La commission dépend de la catégorie du produit, au taux en vigueur le jour de la commande :
                        <span v-for="(r, i) in commission_rates" :key="r.name"><span class="font-semibold">{{ r.name }} {{ r.percent }}</span><template v-if="r.children.length"> (sauf {{ r.children.map((c) => `${c.name} ${c.percent}`).join(', ') }})</template>{{ i < commission_rates.length - 1 ? ' · ' : '.' }}</span>
                    </template>
                </li>
                <li>Paiement à la livraison : l'argent encaissé revient à DEAL TO DEAL. Dès que l'équipe l'a reçu, la vente vous est reversée comme un paiement en ligne.</li>
                <li>En cas de réclamation, l'argent de la commande reste bloqué jusqu'à la décision.</li>
            </ul>
        </details>

        <section class="card mb-6 p-5">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-base font-extrabold">Compte de reversement</h2>
                <button v-if="account && !editing" type="button" class="btn-sm btn ml-auto border border-line bg-white" @click="editing = true"><Icon name="edit" :size="14" /> Modifier</button>
            </div>
            <p v-if="account && !editing" class="mt-2 text-sm">
                {{ account.method_label }} <span class="font-bold">{{ account.number }}</span> · {{ account.name }}
                <span v-if="account.recently_changed" class="block text-xs text-muted">Modifié le {{ formatDate(account.updated_at, true) }} : l'équipe peut vous appeler pour confirmer avant le prochain envoi.</span>
            </p>
            <p v-if="!account" class="mt-2 rounded-md bg-amber-50 p-2 text-sm font-semibold text-amber-800 ring-1 ring-amber-200">
                <Icon name="alert" :size="14" /> Indiquez où recevoir votre argent : sans compte, l'équipe ne peut pas vous verser vos ventes.
            </p>
            <form v-if="editing" class="mt-4 grid gap-3 sm:grid-cols-2" @submit.prevent="save">
                <div class="sm:col-span-2">
                    <span class="label">Moyen</span>
                    <div class="flex flex-wrap gap-2">
                        <label v-for="m in methods" :key="m.value" class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2"
                            :class="form.payout_method === m.value ? 'border-navy-600 bg-navy-50' : 'border-line'">
                            <input v-model="form.payout_method" type="radio" :value="m.value" class="accent-navy-900" />
                            <span class="font-semibold">{{ m.label }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.payout_method" class="error">{{ form.errors.payout_method }}</p>
                </div>
                <div>
                    <label class="label" for="payout_number">Numéro</label>
                    <input id="payout_number" v-model="form.payout_number" type="tel" inputmode="tel" class="field" placeholder="77 123 45 67" required />
                    <p v-if="form.errors.payout_number" class="error">{{ form.errors.payout_number }}</p>
                </div>
                <div>
                    <label class="label" for="payout_name">Nom du titulaire du compte</label>
                    <input id="payout_name" v-model="form.payout_name" class="field" maxlength="120" required />
                    <p v-if="form.errors.payout_name" class="error">{{ form.errors.payout_name }}</p>
                </div>
                <div>
                    <label class="label" for="current_password">Votre mot de passe, pour confirmer</label>
                    <input id="current_password" v-model="form.current_password" type="password" class="field" autocomplete="current-password" required />
                    <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
                </div>
                <div class="flex items-end gap-2">
                    <button class="btn-primary" :disabled="form.processing"><Icon name="check" /> Enregistrer</button>
                    <button v-if="account" type="button" class="btn border border-line bg-white" @click="editing = false">Annuler</button>
                </div>
                <p class="text-xs text-muted sm:col-span-2">Un e-mail vous prévient à chaque changement de compte.</p>
            </form>
        </section>

        <h2 class="mb-3 text-base font-extrabold">Prêt pour le prochain reversement</h2>
        <div class="card mb-6 overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Commande</th><th>Reçue le</th><th>Paiement</th><th class="text-right">Total</th><th class="text-right">Commission</th><th class="text-right">Votre part</th></tr></thead>
                <tbody>
                    <tr v-for="o in ready.orders" :key="o.id">
                        <td class="font-bold"><Link :href="`/fournisseur/commandes/${o.id}`">{{ o.reference }}</Link></td>
                        <td class="whitespace-nowrap">{{ formatDate(o.received_at) }}</td>
                        <td>{{ o.payment_method_label }}</td>
                        <td class="text-right">{{ fcfa(o.sales) }}<span v-if="o.refund" class="block text-xs text-muted">remboursé − {{ fcfa(o.refund) }}</span></td>
                        <td class="text-right">− {{ fcfa(o.commission) }}</td>
                        <td class="whitespace-nowrap text-right font-bold">{{ share(o) }}</td>
                    </tr>
                    <tr v-if="!ready.orders.length"><td colspan="6" class="py-8 text-center text-muted">Aucune vente prête pour l'instant.</td></tr>
                </tbody>
            </table>
        </div>

        <h2 class="mb-3 text-base font-extrabold">En attente</h2>
        <div class="card mb-6 overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Commande</th><th>Statut</th><th>Pourquoi c'est en attente</th><th class="text-right">Total</th><th class="text-right">Votre part</th></tr></thead>
                <tbody>
                    <tr v-for="o in waiting.orders" :key="o.id">
                        <td class="font-bold"><Link :href="`/fournisseur/commandes/${o.id}`">{{ o.reference }}</Link></td>
                        <td><StatusBadge :status="o.status" :label="o.status_label" /></td>
                        <td class="text-sm">{{ o.reason }}</td>
                        <td class="text-right">{{ fcfa(o.sales) }}</td>
                        <td class="whitespace-nowrap text-right font-bold">{{ share(o) }}</td>
                    </tr>
                    <tr v-if="!waiting.orders.length"><td colspan="5" class="py-8 text-center text-muted">Aucune vente en attente.</td></tr>
                </tbody>
            </table>
        </div>

        <h2 class="mb-3 text-base font-extrabold">Reversements reçus</h2>
        <div class="space-y-3">
            <section v-for="p in history.data" :key="p.id" class="card p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex-1">
                        <p class="font-bold">{{ p.reference }} · {{ formatDate(p.paid_at) }}</p>
                        <p class="text-xs text-muted">
                            {{ p.orders_count }} vente{{ p.orders_count > 1 ? 's' : '' }} · commission {{ fcfa(p.commission) }}
                            <template v-if="p.method_label"> · {{ p.method_label }} {{ p.account_number }}</template>
                            <template v-if="p.transaction_reference"> · transaction {{ p.transaction_reference }}</template>
                        </p>
                    </div>
                    <p class="text-right text-lg font-extrabold text-navy-900">{{ fcfa(Math.abs(p.amount)) }}<span class="block text-xs font-normal text-muted">{{ p.amount < 0 ? 'commissions réglées' : p.amount > 0 ? 'reçu' : 'soldé' }}</span></p>
                    <button type="button" class="btn-sm btn border border-line bg-white" @click="openPayout = openPayout === p.id ? null : p.id">{{ openPayout === p.id ? 'Masquer' : 'Détail' }}</button>
                </div>
                <div v-if="openPayout === p.id" class="mt-3 overflow-x-auto">
                    <table v-stack class="data-table">
                        <thead><tr><th>Commande</th><th>Paiement</th><th class="text-right">Total</th><th class="text-right">Commission</th><th class="text-right">Votre part</th></tr></thead>
                        <tbody>
                            <tr v-for="o in p.orders" :key="o.id">
                                <td class="font-bold">{{ o.reference }}</td>
                                <td>{{ o.payment_method_label }}</td>
                                <td class="text-right">{{ fcfa(o.sales) }}<span v-if="o.refund" class="block text-xs text-muted">remboursé − {{ fcfa(o.refund) }}</span></td>
                                <td class="text-right">− {{ fcfa(o.commission) }}</td>
                                <td class="whitespace-nowrap text-right font-bold">{{ share(o) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <div v-if="!history.data.length" class="card p-8 text-center text-muted">Aucun reversement pour l'instant.</div>
        </div>
        <Pagination :links="history.links" />
    </DashboardLayout>
</template>
