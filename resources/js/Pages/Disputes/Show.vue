<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import DisputeThread from '@/Components/DisputeThread.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({ dispute: Object });
const asking = ref(false);
const withdraw = () => router.post(`/reclamations/${props.dispute.id}/retirer`, {}, { preserveScroll: true });
</script>

<template>
    <Head :title="`Réclamation ${dispute.reference}`" />
    <DashboardLayout :title="`Réclamation ${dispute.reference}`" subtitle="Échanges avec le fournisseur et l'équipe DEAL TO DEAL">
        <div class="mx-auto max-w-6xl space-y-4">
            <Link href="/reclamations" class="inline-flex items-center gap-1 text-xs font-semibold"><Icon name="back" :size="14" /> Mes réclamations</Link>
            <DisputeThread :dispute="dispute" :post-url="`/reclamations/${dispute.id}/messages`" :order-url="`/mes-commandes/${dispute.order.id}`" prompt="Ajouter une précision ou une photo">
                <p class="flex gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900"><Icon name="shield" :size="18" class="shrink-0" /> Restez sur DEAL TO DEAL : un arrangement en dehors de la plateforme ne peut pas être protégé.</p>
                <div v-if="dispute.is_open" class="card space-y-2 p-4 text-sm">
                    <template v-if="!asking"><p>Le problème est réglé ?</p><button type="button" class="btn-outline btn-sm" @click="asking = true">Retirer ma réclamation</button></template>
                    <template v-else><p>Votre commande sera marquée comme reçue. Vous ne pourrez plus ouvrir de réclamation dessus.</p><div class="flex gap-2"><button type="button" class="btn-primary btn-sm" @click="withdraw">Oui, c'est réglé</button><button type="button" class="btn-outline btn-sm" @click="asking = false">Non</button></div></template>
                </div>
            </DisputeThread>
        </div>
    </DashboardLayout>
</template>
