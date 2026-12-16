<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import OrderDetail from '@/Components/OrderDetail.vue';
import Icon from '@/Components/Icon.vue';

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
            <div v-if="nextStatuses.length" class="card space-y-2 p-4">
                <p class="font-extrabold">Mettre à jour</p>
                <button v-for="s in nextStatuses" :key="s.value" type="button" class="w-full" :class="s.value === 'annulee' ? 'btn-danger' : 'btn-primary'" @click="move(s)">
                    {{ s.value === 'annulee' ? 'Annuler la commande' : `Marquer « ${s.label} »` }}
                </button>
            </div>
        </OrderDetail>
    </DashboardLayout>
</template>
