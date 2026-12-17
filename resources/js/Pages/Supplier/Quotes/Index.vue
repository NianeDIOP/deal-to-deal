<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ProductImage from '@/Components/ProductImage.vue';
import Pagination from '@/Components/Pagination.vue';
import { fcfa, formatDate, formatNumber, plural } from '@/utils';

defineProps({ requests: Object, tab: String, counts: Object, canQuote: Boolean });
</script>

<template>
    <Head title="Demandes de devis" />
    <DashboardLayout title="Demandes de devis">
        <p v-if="!canQuote" class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Votre boutique doit être validée par DEAL TO DEAL avant d'envoyer des devis.</p>
        <div class="mb-4 flex flex-wrap gap-2">
            <Link href="/fournisseur/demandes-de-devis" class="btn btn-sm" :class="tab === 'a-traiter' ? 'bg-navy-900 text-white hover:text-white' : 'border border-line bg-white text-ink'">À traiter ({{ counts.a_traiter }})</Link>
            <Link href="/fournisseur/demandes-de-devis?onglet=mes-devis" class="btn btn-sm" :class="tab === 'mes-devis' ? 'bg-navy-900 text-white hover:text-white' : 'border border-line bg-white text-ink'">Mes devis ({{ counts.mes_devis }})</Link>
        </div>

        <div class="space-y-3">
            <Link v-for="r in requests.data" :key="r.id" :href="`/fournisseur/demandes-de-devis/${r.id}`" class="card flex flex-wrap items-center gap-4 p-4 text-ink hover:text-ink hover:shadow-md">
                <ProductImage :src="r.product?.image_url" :icon="r.category?.icon" class="h-12 w-12 shrink-0" />
                <div class="min-w-0 flex-1">
                    <p class="font-bold">{{ r.title }}</p>
                    <p class="text-xs text-muted">{{ formatNumber(r.quantity) }} {{ plural(r.unit) }} · {{ r.delivery_city }} · client {{ r.buyer?.code }} · {{ r.quotes_count }} devis reçu{{ r.quotes_count > 1 ? 's' : '' }}</p>
                    <p v-if="r.target_price" class="text-xs text-muted">Budget indiqué : {{ fcfa(r.target_price) }} / {{ r.unit }}</p>
                </div>
                <div v-if="r.my_quote" class="text-right">
                    <p class="font-extrabold text-navy-900">{{ fcfa(r.my_quote.unit_price) }} / {{ r.unit }}</p>
                    <StatusBadge :status="r.my_quote.status" :label="r.my_quote.status_label" />
                </div>
                <div v-else class="text-right">
                    <p class="text-xs text-muted">Répondre avant le {{ formatDate(r.expires_at) }}</p>
                    <span class="btn-gold btn-sm mt-1">Répondre</span>
                </div>
            </Link>
            <p v-if="!requests.data.length" class="card p-10 text-center text-muted">{{ tab === 'mes-devis' ? 'Vous n\'avez pas encore envoyé de devis.' : 'Aucune demande à traiter pour le moment.' }}</p>
        </div>
        <Pagination :links="requests.links" />
    </DashboardLayout>
</template>
