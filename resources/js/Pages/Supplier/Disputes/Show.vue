<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import DisputeThread from '@/Components/DisputeThread.vue';
import Icon from '@/Components/Icon.vue';

defineProps({ dispute: Object });
</script>

<template>
    <Head :title="`Réclamation ${dispute.reference}`" />
    <DashboardLayout :title="`Réclamation ${dispute.reference}`">
        <template #actions><Link href="/fournisseur/reclamations" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Retour</Link></template>
        <div class="max-w-6xl">
            <DisputeThread :dispute="dispute" :post-url="`/fournisseur/reclamations/${dispute.id}/messages`" :order-url="`/fournisseur/commandes/${dispute.order.id}`" :prompt="dispute.status === 'attente_fournisseur' ? 'Votre réponse au client et à l\'équipe' : 'Ajouter une précision ou une preuve'">
                <p v-if="dispute.is_open" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">La commande est bloquée jusqu'à la décision de DEAL TO DEAL.</p>
            </DisputeThread>
        </div>
    </DashboardLayout>
</template>
