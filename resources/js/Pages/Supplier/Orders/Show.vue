<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import OrderDetail from '@/Components/OrderDetail.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

const props = defineProps({ order: Object, nextStatuses: Array });

function move(status) {
    if (status.value === 'annulee' && !confirm('Annuler cette commande ? Le stock sera remis en vente.')) return;
    router.patch(`/fournisseur/commandes/${props.order.id}`, { status: status.value }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Commande ${order.reference}`" />
    <DashboardLayout title="Détail de la commande">
        <template #actions><Link href="/fournisseur/commandes" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Commandes</Link></template>
        <OrderDetail :order="order" party="buyer">
            <p v-if="order.awaiting_payment" class="card border-2 border-gold-500 p-4 text-sm"><span class="font-extrabold">En attente du paiement du client.</span> Vous pourrez la confirmer dès qu'il aura payé : nous vous prévenons par e-mail.</p>
            <p v-if="order.cash_to_remit" class="card border-2 border-gold-500 p-4 text-sm"><span class="font-extrabold">Paiement à la livraison ({{ fcfa(order.total) }}).</span> L'argent encaissé revient à DEAL TO DEAL. Une fois reçu par l'équipe, il vous est reversé, moins la commission.</p>
            <div v-if="nextStatuses.length" class="card space-y-2 p-4">
                <p class="font-extrabold">Mettre à jour</p>
                <button v-for="s in nextStatuses" :key="s.value" type="button" class="w-full" :class="s.value === 'annulee' ? 'btn-danger' : 'btn-primary'" @click="move(s)">
                    {{ s.value === 'annulee' ? 'Annuler la commande' : `Marquer « ${s.label} »` }}
                </button>
            </div>
        </OrderDetail>
    </DashboardLayout>
</template>
