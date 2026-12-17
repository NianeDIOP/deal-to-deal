<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import DisputeThread from '@/Components/DisputeThread.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

const props = defineProps({ dispute: Object, decisions: Array });
const form = useForm({ decision: '', refund_amount: '', explanation: '' });
const refund = computed(() => ({ remboursement_partiel: Number(form.refund_amount) || 0, rejet: 0 }[form.decision] ?? props.dispute.amount));
function decide() {
    form.transform((d) => ({ ...d, refund_amount: d.decision === 'remboursement_partiel' ? d.refund_amount : null })).post(`/admin/reclamations/${props.dispute.id}/decision`, { preserveScroll: true });
}
const markRefunded = () => router.post(`/admin/reclamations/${props.dispute.id}/rembourse`, {}, { preserveScroll: true });
</script>

<template>
    <Head :title="`Réclamation ${dispute.reference}`" />
    <DashboardLayout :title="`Réclamation ${dispute.reference}`">
        <template #actions><Link href="/admin/reclamations" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Retour</Link></template>
        <DisputeThread :dispute="dispute" :post-url="`/admin/reclamations/${dispute.id}/messages`" prompt="Écrire aux deux parties (demander une preuve, une précision…)">
            <form v-if="dispute.is_open" class="card space-y-3 border-2 border-navy-600 p-5" @submit.prevent="decide">
                <h3 class="font-extrabold">Décision</h3>
                <label v-for="d in decisions" :key="d.value" class="flex cursor-pointer items-center gap-2 text-sm"><input v-model="form.decision" type="radio" name="decision" :value="d.value" class="accent-navy-900" /> {{ d.label }}</label>
                <p v-if="form.errors.decision" class="error">{{ form.errors.decision }}</p>
                <div v-if="form.decision === 'remboursement_partiel'"><label class="label" for="refund">Montant à rembourser (FCFA)</label><input id="refund" v-model.number="form.refund_amount" type="number" min="1" :max="dispute.amount - 1" class="field" /></div>
                <p v-if="form.errors.refund_amount" class="error">{{ form.errors.refund_amount }}</p>
                <div v-if="form.decision" class="space-y-1 rounded-lg bg-navy-50 p-3 text-xs"><p class="flex justify-between"><span>Acheteur remboursé</span><strong>{{ fcfa(refund) }}</strong></p><p class="flex justify-between"><span>Reste pour le fournisseur</span><strong>{{ fcfa(dispute.amount - refund) }}</strong></p></div>
                <div><label class="label" for="explanation">Explication, lue par les deux parties</label><textarea id="explanation" v-model="form.explanation" rows="3" class="field" required /></div>
                <p v-if="form.errors.explanation" class="error">{{ form.errors.explanation }}</p>
                <button class="btn-primary w-full" :disabled="form.processing || !form.decision">Appliquer la décision</button>
                <p class="text-[11px] text-muted">La décision est définitive.</p>
            </form>
            <div v-else-if="dispute.refund_amount && !dispute.refunded_at" class="card space-y-3 border-2 border-gold-500 p-5 text-sm">
                <h3 class="font-extrabold">Remboursement à faire</h3>
                <p>Envoyez <strong>{{ fcfa(dispute.refund_amount) }}</strong> à {{ dispute.buyer }}. Le paiement en ligne n'étant pas encore branché, le site ne le fait pas à votre place.</p>
                <button type="button" class="btn-gold w-full" @click="markRefunded"><Icon name="check" :size="16" /> C'est fait, noter le remboursement</button>
            </div>
        </DisputeThread>
    </DashboardLayout>
</template>
