<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import OrderDetail from '@/Components/OrderDetail.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate } from '@/utils';

const props = defineProps({ order: Object, money: Object, nextStatuses: Array, blockedByDispute: Boolean, notes: Array });

// Changement de statut : toujours avec un motif, envoyé au client et au fournisseur.
const chosen = ref(null);
const statusForm = useForm({ status: '', reason: '' });
function choose(s) {
    chosen.value = s;
    statusForm.status = s.value;
    statusForm.clearErrors();
}
function move() {
    statusForm.patch(`/admin/commandes/${props.order.id}`, { preserveScroll: true, onSuccess: () => { chosen.value = null; statusForm.reset(); } });
}

const cashForm = useForm({ amount: props.order.total, reference: '' });
const collect = () => cashForm.post(`/admin/commandes/${props.order.id}/encaissement`, { preserveScroll: true });

const noteForm = useForm({ body: '' });
const addNote = () => noteForm.post(`/admin/commandes/${props.order.id}/notes`, { preserveScroll: true, onSuccess: () => noteForm.reset() });
</script>

<template>
    <Head :title="`Commande ${order.reference}`" />
    <DashboardLayout title="Détail de la commande">
        <template #actions><Link href="/admin/commandes" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Commandes</Link></template>

        <div class="mb-4 grid gap-4 md:grid-cols-2">
            <div class="card p-4 text-sm">
                <p class="mb-2 flex items-center gap-2 font-extrabold"><Icon name="user" :size="16" /> Client <span class="text-xs font-semibold text-muted">{{ order.buyer.code }}</span></p>
                <p class="font-semibold">{{ order.buyer.company_name || order.buyer.name }}</p>
                <p v-if="order.buyer.company_name" class="text-muted">{{ order.buyer.name }}</p>
                <p>{{ order.buyer.phone }} · {{ order.buyer.email }}</p>
                <p v-if="order.buyer.city" class="text-muted">{{ order.buyer.city }}</p>
            </div>
            <div class="card p-4 text-sm">
                <p class="mb-2 flex items-center gap-2 font-extrabold"><Icon name="store" :size="16" /> Fournisseur</p>
                <p class="font-semibold">{{ order.supplier.name }} <span class="font-normal text-muted">· {{ order.supplier.city }}</span></p>
                <template v-if="order.supplier.owner">
                    <p>{{ order.supplier.owner.name }}</p>
                    <p>{{ order.supplier.owner.phone }} · {{ order.supplier.owner.email }}</p>
                </template>
                <p class="mt-1 text-xs text-muted">Le client et le fournisseur ne voient jamais ces coordonnées l'un de l'autre.</p>
            </div>
        </div>

        <OrderDetail :order="order" party="shop">
            <!-- Où en est l'argent : de l'acheteur à DEAL TO DEAL, puis au fournisseur. -->
            <div class="card space-y-2 p-4 text-sm">
                <p class="flex items-center gap-2 font-extrabold"><Icon name="wallet" :size="16" /> Argent de la vente</p>
                <dl class="grid grid-cols-[1fr_auto] gap-x-3 gap-y-1">
                    <dt class="text-muted">Payé par le client</dt><dd class="text-right">{{ fcfa(money.line.sales) }}</dd>
                    <template v-if="money.line.refund"><dt class="text-muted">Remboursé</dt><dd class="text-right">− {{ fcfa(money.line.refund) }}</dd></template>
                    <dt class="text-muted">Commission ({{ money.commission_percent }} %)</dt><dd class="text-right">− {{ fcfa(money.line.commission) }}</dd>
                    <template v-if="money.line.collected"><dt class="text-muted">Gardé par le fournisseur</dt><dd class="text-right">− {{ fcfa(money.line.collected) }}</dd></template>
                    <dt class="font-bold">Part du fournisseur</dt><dd class="text-right font-bold">{{ fcfa(money.line.net) }}</dd>
                </dl>
                <p v-if="money.online_reference" class="text-xs text-muted">Paiement en ligne {{ money.online_reference }}</p>
                <p v-if="money.payout" class="rounded bg-emerald-50 p-2 text-xs text-emerald-800">Reversé le {{ formatDate(money.payout.paid_at) }} · {{ money.payout.reference }}</p>
                <p v-else-if="money.waiting_reason" class="rounded bg-navy-50 p-2 text-xs">Pas encore reversable : {{ money.waiting_reason }}.</p>
                <p v-else-if="order.status !== 'annulee'" class="rounded bg-emerald-50 p-2 text-xs text-emerald-800">Prêt à reverser : voir <Link href="/admin/reversements" class="font-bold underline">Reversements</Link>.</p>
            </div>

            <!-- Paiement à la livraison : l'argent revient à DEAL TO DEAL avant d'être reversé. -->
            <div v-if="money.cash" class="card space-y-2 p-4 text-sm" :class="money.cash.can_record && 'border-2 border-gold-500'">
                <p class="font-extrabold">Paiement à la livraison</p>
                <p v-if="money.cash.collected_at" class="text-emerald-800">
                    Reçu par DEAL TO DEAL le {{ formatDate(money.cash.collected_at, true) }}<template v-if="money.cash.collected_by"> ({{ money.cash.collected_by }})</template>.
                    <span v-if="money.cash.reference" class="block text-xs text-muted">Réf. {{ money.cash.reference }}</span>
                </p>
                <form v-else-if="money.cash.can_record" class="space-y-2" @submit.prevent="collect">
                    <p class="text-xs text-muted">Enregistrez l'argent dès qu'il est remis à DEAL TO DEAL (par le livreur ou le fournisseur). La vente pourra ensuite être reversée.</p>
                    <div><label class="label" for="cash-amount">Montant reçu (FCFA)</label><input id="cash-amount" v-model.number="cashForm.amount" type="number" min="0" class="field" required /></div>
                    <p v-if="cashForm.errors.amount" class="error">{{ cashForm.errors.amount }}</p>
                    <div><label class="label" for="cash-ref">Référence (reçu, transfert Wave…)</label><input id="cash-ref" v-model="cashForm.reference" type="text" maxlength="100" class="field" /></div>
                    <button class="btn-primary w-full" :disabled="cashForm.processing">Argent reçu par DEAL TO DEAL</button>
                </form>
                <p v-else-if="money.cash.awaiting" class="text-xs text-muted">À encaisser à la livraison : l'enregistrement sera possible dès que la commande sera expédiée.</p>
                <p v-else class="text-xs text-muted">Aucun encaissement attendu.</p>
            </div>

            <!-- Interventions sur le statut. -->
            <div class="card space-y-2 p-4">
                <p class="font-extrabold">Intervenir</p>
                <p v-if="blockedByDispute" class="text-xs text-muted">Réclamation en cours : la décision se prend dans son dossier.</p>
                <p v-else-if="!nextStatuses.length" class="text-xs text-muted">Commande terminée : plus de changement de statut possible.</p>
                <template v-if="!chosen">
                    <button v-for="s in nextStatuses" :key="s.value" type="button" class="w-full" :class="s.value === 'annulee' ? 'btn-danger' : 'btn-outline'" @click="choose(s)">
                        {{ s.value === 'annulee' ? 'Annuler la commande' : `Passer à « ${s.label} »` }}
                    </button>
                </template>
                <form v-else class="space-y-2" @submit.prevent="move">
                    <p class="text-sm font-semibold">{{ chosen.value === 'annulee' ? 'Annuler la commande' : `Passer à « ${chosen.label} »` }}</p>
                    <p v-if="chosen.value === 'annulee'" class="text-xs text-muted">Le stock sera remis en vente.<template v-if="order.payment_status === 'paye'"> La commande est payée : il faudra rembourser le client.</template></p>
                    <div><label class="label" for="reason">Motif, envoyé au client et au fournisseur</label><textarea id="reason" v-model="statusForm.reason" rows="3" class="field" required minlength="5" maxlength="500" /></div>
                    <p v-if="statusForm.errors.reason" class="error">{{ statusForm.errors.reason }}</p>
                    <p v-if="statusForm.errors.status" class="error">{{ statusForm.errors.status }}</p>
                    <div class="flex gap-2">
                        <button type="button" class="btn-outline flex-1" @click="chosen = null">Retour</button>
                        <button class="flex-1" :class="chosen.value === 'annulee' ? 'btn-danger' : 'btn-primary'" :disabled="statusForm.processing">Confirmer</button>
                    </div>
                </form>
            </div>
        </OrderDetail>

        <!-- Historique de l'équipe : interne, jamais montré aux deux parties. -->
        <div class="card mt-4 p-5">
            <p class="mb-1 font-extrabold">Historique et notes de l'équipe</p>
            <p class="mb-3 text-xs text-muted">Visible uniquement par l'administration.</p>
            <form class="mb-4 flex flex-col gap-2 sm:flex-row" @submit.prevent="addNote">
                <textarea v-model="noteForm.body" rows="2" class="field flex-1" maxlength="1000" placeholder="Appel au fournisseur, promesse de livraison, remboursement fait…" required />
                <button class="btn-primary self-end" :disabled="noteForm.processing">Ajouter</button>
            </form>
            <p v-if="noteForm.errors.body" class="error mb-2">{{ noteForm.errors.body }}</p>
            <ul v-if="notes.length" class="space-y-3">
                <li v-for="n in notes" :key="n.id" class="rounded-lg p-3 text-sm" :class="n.kind === 'action' ? 'bg-navy-50' : 'border border-line'">
                    <p class="whitespace-pre-line">{{ n.body }}</p>
                    <p class="mt-1 text-[11px] text-muted">{{ n.kind === 'action' ? 'Intervention' : 'Note' }} · {{ n.author || 'Équipe' }} · {{ formatDate(n.created_at, true) }}</p>
                </li>
            </ul>
            <p v-else class="text-sm text-muted">Aucune intervention pour l'instant.</p>
        </div>
    </DashboardLayout>
</template>
