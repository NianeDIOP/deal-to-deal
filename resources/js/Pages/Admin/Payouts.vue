<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate } from '@/utils';

defineProps({ balances: Array, summary: Object, history: Object, methods: Array });

const expanded = ref(null);
const openShop = ref(null);
const form = useForm({ shop_id: null, order_ids: [], amount: 0, transaction_reference: '', note: '' });

const open = (balance) => {
    form.clearErrors();
    form.shop_id = balance.shop.id;
    form.order_ids = balance.orders.map((o) => o.id);
    form.amount = balance.totals.net;
    form.transaction_reference = '';
    form.note = '';
    openShop.value = balance.shop.id;
};
const save = () => form.post('/admin/reversements', {
    preserveScroll: true,
    onSuccess: () => { openShop.value = null; },
});
const actionLabel = (net) => (net > 0 ? `J'ai envoyé ${fcfa(net)}` : net < 0 ? `J'ai reçu ${fcfa(-net)}` : 'Solder ces ventes');
</script>

<template>
    <Head title="Reversements" />
    <DashboardLayout title="Reversements aux fournisseurs">
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card p-5"><p class="text-xs font-semibold text-muted">À verser aux fournisseurs</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(summary.to_pay) }}</p></div>
            <div class="card p-5"><p class="text-xs font-semibold text-muted">À recevoir des fournisseurs</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(summary.to_collect) }}</p><p class="text-xs text-muted">Commissions des paiements à la livraison</p></div>
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Versé ce mois-ci</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(summary.paid_this_month) }}</p></div>
            <div class="card p-5"><p class="text-xs font-semibold text-muted">Commission encaissée ce mois-ci</p><p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fcfa(summary.commission_this_month) }}</p><p class="text-xs text-muted">En attente de reversement : {{ fcfa(summary.commission_pending) }}</p></div>
        </div>

        <details class="mb-4 rounded-lg border border-line bg-navy-50 px-4 py-3 text-sm text-navy-900">
            <summary class="cursor-pointer font-bold">Comment ça marche</summary>
            <p class="mt-1">Une vente apparaît ici quand le client a reçu sa commande, que le délai de réclamation est passé et qu'aucune réclamation n'est ouverte.
                Envoyez l'argent depuis votre compte Wave, Orange Money ou Free Money, puis enregistrez la référence de la transaction : le fournisseur est prévenu par e-mail.
                Le site ne fait aucun envoi lui-même.</p>
        </details>

        <h2 class="mb-3 text-base font-extrabold">Ventes prêtes à solder</h2>
        <div v-if="!balances.length" class="card p-10 text-center text-muted">Rien à verser pour l'instant.</div>
        <div class="space-y-4">
            <section v-for="b in balances" :key="b.shop.id" class="card p-5">
                <div class="flex flex-wrap items-start gap-4">
                    <div class="min-w-48 flex-1">
                        <p class="text-base font-extrabold">{{ b.shop.name }}</p>
                        <p class="text-xs text-muted">{{ b.shop.city }} · {{ b.totals.orders_count }} vente{{ b.totals.orders_count > 1 ? 's' : '' }}</p>
                        <p v-if="b.account" class="mt-2 text-sm"><Icon name="wallet" :size="14" /> {{ b.account.method_label }} <span class="font-bold">{{ b.account.number }}</span> · {{ b.account.name }}</p>
                        <p v-else-if="b.totals.net > 0" class="mt-2 text-sm font-semibold text-red-700"><Icon name="alert" :size="14" /> Aucun compte de reversement : demandez au fournisseur de l'indiquer dans « Mes reversements ».</p>
                        <p v-if="b.account?.recently_changed" class="mt-2 rounded-md bg-amber-50 p-2 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                            <Icon name="alert" :size="14" /> Compte modifié le {{ formatDate(b.account.updated_at, true) }}. Appelez le fournisseur à son numéro habituel pour confirmer avant d'envoyer.
                        </p>
                    </div>
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm">
                        <dt class="text-muted">Ventes</dt><dd class="text-right">{{ fcfa(b.totals.sales) }}</dd>
                        <template v-if="b.totals.refund"><dt class="text-muted">Remboursé aux clients</dt><dd class="text-right">− {{ fcfa(b.totals.refund) }}</dd></template>
                        <dt class="text-muted">Commission</dt><dd class="text-right">− {{ fcfa(b.totals.commission) }}</dd>
                        <template v-if="b.totals.collected"><dt class="text-muted">Encaissé à la livraison</dt><dd class="text-right">− {{ fcfa(b.totals.collected) }}</dd></template>
                        <dt class="font-bold">{{ b.totals.net >= 0 ? 'À verser' : 'Le fournisseur doit' }}</dt>
                        <dd class="text-right text-lg font-extrabold text-navy-900">{{ fcfa(Math.abs(b.totals.net)) }}</dd>
                    </dl>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button" class="btn-sm btn border border-line bg-white" @click="expanded = expanded === b.shop.id ? null : b.shop.id">
                        {{ expanded === b.shop.id ? 'Masquer les ventes' : 'Voir les ventes' }}
                    </button>
                    <button v-if="openShop !== b.shop.id" type="button" class="btn-primary btn-sm" :disabled="b.totals.net > 0 && !b.account" @click="open(b)">
                        <Icon name="check" :size="14" /> {{ b.totals.net > 0 ? 'Enregistrer un versement' : b.totals.net < 0 ? 'Enregistrer le paiement reçu' : 'Solder' }}
                    </button>
                </div>

                <div v-if="expanded === b.shop.id" class="mt-4 overflow-x-auto">
                    <table v-stack class="data-table">
                        <thead><tr><th>Commande</th><th>Reçue le</th><th>Paiement</th><th class="text-right">Total</th><th class="text-right">Remboursé</th><th class="text-right">Commission</th><th class="text-right">Part fournisseur</th></tr></thead>
                        <tbody>
                            <tr v-for="o in b.orders" :key="o.id">
                                <td class="font-bold">{{ o.reference }}</td>
                                <td class="whitespace-nowrap">{{ formatDate(o.received_at) }}</td>
                                <td class="whitespace-nowrap">{{ o.payment_method_label }}</td>
                                <td class="text-right">{{ fcfa(o.sales) }}</td>
                                <td class="text-right">{{ o.refund ? '− ' + fcfa(o.refund) : '—' }}</td>
                                <td class="text-right">− {{ fcfa(o.commission) }} <span class="text-xs text-muted">({{ o.commission_percent }} %)</span></td>
                                <td class="text-right font-bold">{{ o.cash_on_delivery ? 'déjà encaissé' : fcfa(o.net) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <form v-if="openShop === b.shop.id" class="mt-4 space-y-3 rounded-lg border border-navy-600 bg-navy-50 p-4" @submit.prevent="save">
                    <p class="text-sm font-semibold">
                        <template v-if="b.totals.net > 0">Envoyez d'abord <strong>{{ fcfa(b.totals.net) }}</strong> sur {{ b.account.method_label }} {{ b.account.number }} ({{ b.account.name }}), puis enregistrez.</template>
                        <template v-else-if="b.totals.net < 0">Enregistrez quand vous avez reçu <strong>{{ fcfa(-b.totals.net) }}</strong> du fournisseur.</template>
                        <template v-else>Ces ventes ne donnent lieu à aucun envoi d'argent.</template>
                    </p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="label" for="transaction_reference">Référence de la transaction{{ b.totals.net !== 0 ? '' : ' (facultatif)' }}</label>
                            <input id="transaction_reference" v-model="form.transaction_reference" class="field" maxlength="100" :required="b.totals.net !== 0" placeholder="Ex. : identifiant Wave du transfert" />
                            <p v-if="form.errors.transaction_reference" class="error">{{ form.errors.transaction_reference }}</p>
                        </div>
                        <div>
                            <label class="label" for="note">Note interne (facultatif)</label>
                            <input id="note" v-model="form.note" class="field" maxlength="500" />
                        </div>
                    </div>
                    <p v-if="form.errors.amount" class="error">{{ form.errors.amount }}</p>
                    <p v-if="form.errors.order_ids" class="error">{{ form.errors.order_ids }}</p>
                    <div class="flex gap-2">
                        <button class="btn-primary btn-sm" :disabled="form.processing"><Icon name="check" :size="14" /> {{ actionLabel(b.totals.net) }}</button>
                        <button type="button" class="btn-sm btn border border-line bg-white" @click="openShop = null">Annuler</button>
                    </div>
                </form>
            </section>
        </div>

        <h2 class="mb-3 mt-8 text-base font-extrabold">Historique</h2>
        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Référence</th><th>Date</th><th>Fournisseur</th><th class="text-right">Ventes</th><th class="text-right">Commission</th><th class="text-right">Montant</th><th>Compte et transaction</th><th>Par</th></tr></thead>
                <tbody>
                    <tr v-for="p in history.data" :key="p.id">
                        <td class="font-bold">{{ p.reference }}</td>
                        <td class="whitespace-nowrap">{{ formatDate(p.paid_at, true) }}</td>
                        <td>{{ p.shop?.name }}<span class="block text-xs text-muted">{{ p.orders_count }} vente{{ p.orders_count > 1 ? 's' : '' }}</span></td>
                        <td class="text-right">{{ fcfa(p.sales) }}</td>
                        <td class="text-right">{{ fcfa(p.commission) }}</td>
                        <td class="whitespace-nowrap text-right font-bold">{{ fcfa(Math.abs(p.amount)) }}<span class="block text-xs font-normal text-muted">{{ p.direction }}</span></td>
                        <td class="text-sm">
                            <span v-if="p.method_label">{{ p.method_label }} {{ p.account_number }}</span>
                            <span v-if="p.transaction_reference" class="block text-xs text-muted">Transaction {{ p.transaction_reference }}</span>
                            <span v-if="p.note" class="block text-xs text-muted">{{ p.note }}</span>
                        </td>
                        <td class="text-sm">{{ p.recorded_by }}</td>
                    </tr>
                    <tr v-if="!history.data.length"><td colspan="8" class="py-10 text-center text-muted">Aucun reversement enregistré.</td></tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="history.links" />
    </DashboardLayout>
</template>
