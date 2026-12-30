<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import OrderDetail from '@/Components/OrderDetail.vue';
import Icon from '@/Components/Icon.vue';
import ProductImage from '@/Components/ProductImage.vue';
import ReviewForm from '@/Components/ReviewForm.vue';
import { fcfa } from '@/utils';

const props = defineProps({ order: Object });

const paying = ref(false);
function pay() {
    paying.value = true;
    router.post(`/mes-commandes/${props.order.id}/payer`, {}, { preserveScroll: true, onFinish: () => (paying.value = false) });
}

const asking = ref(false);
const sending = ref(false);
function confirmReception() {
    sending.value = true;
    router.post(`/mes-commandes/${props.order.id}/recue`, {}, { preserveScroll: true, onFinish: () => (sending.value = false) });
}
</script>

<template>
    <Head :title="`Commande ${order.reference}`" />
    <DashboardLayout :title="`Commande ${order.reference}`" subtitle="Détail, paiement et suivi de livraison">
        <div class="mx-auto max-w-5xl space-y-4">
            <Link href="/mes-commandes" class="inline-flex items-center gap-1 text-xs font-semibold"><Icon name="back" :size="14" /> Mes commandes</Link>
            <section v-if="order.awaiting_payment" class="card flex flex-wrap items-center gap-4 border-2 border-gold-500 p-5">
                <Icon name="wallet" :size="32" class="shrink-0 text-navy-800" />
                <div class="min-w-48 flex-1"><p class="font-extrabold">Commande en attente de paiement</p><p class="text-sm text-muted">Le fournisseur la prépare dès que le paiement est reçu. Sans paiement sous {{ order.pay_within_hours }} h, elle est annulée.</p></div>
                <button type="button" class="btn-gold" :disabled="paying" @click="pay"><Icon name="wallet" /> Payer {{ fcfa(order.total) }}</button>
            </section>
            <section v-if="order.can_confirm_reception" class="card flex flex-wrap items-center gap-4 border-2 border-gold-500 p-5">
                <Icon name="truck" :size="32" class="shrink-0 text-navy-800" />
                <div class="min-w-48 flex-1"><p class="font-extrabold">{{ order.status === 'livree' ? 'Votre commande est arrivée ?' : 'Votre commande est en route' }}</p><p class="text-sm text-muted">{{ asking ? 'Avez-vous bien reçu et vérifié tous les articles ?' : (order.status === 'livree' ? 'Le fournisseur indique l\'avoir livrée. Vérifiez-la puis confirmez : sans réponse de votre part, elle sera confirmée 48 h après la livraison.' : 'Quand elle arrive, vérifiez-la puis confirmez.') }}</p></div>
                <button v-if="!asking" type="button" class="btn-gold" @click="asking = true"><Icon name="check" /> J'ai reçu ma commande</button>
                <div v-else class="flex gap-2"><button type="button" class="btn-gold" :disabled="sending" @click="confirmReception">Oui, tout est là</button><button type="button" class="btn-outline" @click="asking = false">Pas encore</button></div>
                <Link v-if="order.can_dispute" :href="`/mes-commandes/${order.id}/reclamation`" class="btn-danger"><Icon name="alert" /> Il y a un problème</Link>
            </section>
            <p v-else-if="order.can_dispute" class="text-right text-xs"><Link :href="`/mes-commandes/${order.id}/reclamation`" class="font-semibold text-red-700"><Icon name="alert" :size="13" class="mr-1 inline" />Signaler un problème sur cette commande</Link></p>

            <section v-if="order.status === 'livree'" id="avis" class="card scroll-mt-40 p-5">
                <h2 class="font-extrabold">{{ order.to_review ? 'Votre avis' : 'Vos avis' }}</h2>
                <p class="text-sm text-muted">Notez ce que vous avez reçu : vous aidez les autres commerçants à bien choisir.</p>
                <div v-for="item in order.items" :key="item.id" class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row">
                    <div class="flex items-center gap-3 sm:w-64 sm:shrink-0 sm:items-start"><ProductImage :src="item.image_url" :icon="item.icon" class="h-14 w-14 shrink-0" /><p class="text-sm font-semibold">{{ item.product_name }}</p></div>
                    <ReviewForm class="flex-1" :order-id="order.id" :item="item" />
                </div>
            </section>

            <OrderDetail :order="order" />
        </div>
    </DashboardLayout>
</template>
