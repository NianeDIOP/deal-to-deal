<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from './Icon.vue';
import PhotoInput from './PhotoInput.vue';
import StatusBadge from './StatusBadge.vue';
import { fcfa, formatDate, formatNumber, plural } from '@/utils';

// Dossier de réclamation, commun aux trois espaces.
const props = defineProps({
    dispute: { type: Object, required: true },
    postUrl: { type: String, required: true },
    orderUrl: { type: String, default: null },
    prompt: { type: String, default: 'Votre message' },
});

const roles = {
    acheteur: { label: 'Acheteur', tone: 'bg-gray-100 text-gray-700' },
    fournisseur: { label: 'Fournisseur', tone: 'bg-amber-50 text-amber-800' },
    admin: { label: 'Médiation', tone: 'bg-blue-50 text-blue-800' },
};
const hoursLeft = computed(() => Math.round((new Date(props.dispute.deadline_at) - Date.now()) / 3600000));

const form = useForm({ body: '', photos: [] });
function send() {
    form.post(props.postUrl, { preserveScroll: true, forceFormData: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="min-w-0 space-y-4">
            <section class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><h2 class="text-lg font-extrabold">{{ dispute.reason_label }}</h2><p class="text-xs text-muted">{{ dispute.reference }} · ouverte le {{ formatDate(dispute.created_at, true) }}</p></div>
                    <div class="flex flex-wrap gap-2"><StatusBadge :status="dispute.status" :label="dispute.status_label" /><span v-if="dispute.is_open" class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="dispute.is_late ? 'bg-red-50 text-red-700' : 'bg-gray-100 text-gray-700'">{{ dispute.is_late ? `dépassé de ${formatNumber(-hoursLeft)} h` : `décision sous ${hoursLeft} h` }}</span></div>
                </div>
                <div v-if="dispute.decision" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                    <p class="flex items-center gap-2 font-extrabold"><Icon name="check" /> {{ dispute.decision_label }}</p>
                    <p v-if="dispute.refund_amount" class="mt-1">{{ fcfa(dispute.refund_amount) }} {{ dispute.refunded_at ? `remboursés le ${formatDate(dispute.refunded_at)}` : 'à rembourser à l\'acheteur' }}.</p>
                </div>
            </section>

            <section class="card space-y-3 p-5">
                <h3 class="font-extrabold">Échanges</h3>
                <article v-for="m in dispute.messages" :key="m.id" class="rounded-lg border border-line p-3.5" :class="m.role === 'admin' && 'border-blue-100 bg-navy-50'">
                    <p class="flex flex-wrap items-center gap-2 text-sm"><strong>{{ m.mine ? 'Vous' : m.author }}</strong><span class="rounded px-1.5 text-[11px] font-bold" :class="roles[m.role].tone">{{ roles[m.role].label }}</span><span class="ml-auto text-xs text-muted">{{ formatDate(m.at, true) }}</span></p>
                    <p class="mt-1.5 whitespace-pre-line text-sm [overflow-wrap:anywhere]">{{ m.body }}</p>
                    <div v-if="m.photos.length" class="mt-2 flex flex-wrap gap-2"><a v-for="(src, i) in m.photos" :key="src" :href="src" target="_blank" rel="noopener"><img :src="src" :alt="`Photo ${i + 1} jointe par ${m.author}`" class="h-24 w-24 rounded-lg border border-line object-cover" loading="lazy" /></a></div>
                </article>

                <form v-if="dispute.is_open" class="space-y-3 border-t border-line pt-4" @submit.prevent="send">
                    <label class="label" for="dispute-body">{{ prompt }}</label>
                    <textarea id="dispute-body" v-model="form.body" rows="3" maxlength="2000" class="field" required />
                    <p v-if="form.errors.body" class="error">{{ form.errors.body }}</p>
                    <PhotoInput v-model="form.photos" :errors="form.errors" />
                    <button class="btn-primary" :disabled="form.processing"><Icon name="send" :size="16" /> Envoyer</button>
                </form>
            </section>
        </div>

        <aside class="space-y-4">
            <section class="card space-y-2 p-5 text-sm">
                <h3 class="font-extrabold">La commande</h3>
                <p v-for="i in dispute.items" :key="i.id" class="flex justify-between gap-3 border-b border-line pb-2 text-xs"><span>{{ i.product_name }}<span class="block text-muted">{{ formatNumber(i.quantity) }} {{ plural(i.unit) }} × {{ fcfa(i.unit_price) }}</span></span><strong class="whitespace-nowrap">{{ fcfa(i.line_total) }}</strong></p>
                <p class="flex justify-between gap-3 font-extrabold"><span>Total, livraison comprise</span><span class="whitespace-nowrap">{{ fcfa(dispute.amount) }}</span></p>
                <dl class="space-y-1 text-xs">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Commande</dt><dd class="font-semibold"><Link v-if="orderUrl" :href="orderUrl">{{ dispute.order.reference }}</Link><template v-else>{{ dispute.order.reference }}</template></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Acheteur</dt><dd class="text-right font-semibold">{{ dispute.buyer }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Fournisseur</dt><dd class="text-right font-semibold">{{ dispute.shop }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Paiement</dt><dd class="text-right font-semibold">{{ dispute.order.payment_method_label }} · {{ dispute.order.payment_status_label }}</dd></div>
                </dl>
            </section>
            <slot />
        </aside>
    </div>
</template>
