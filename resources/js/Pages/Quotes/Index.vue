<script setup>
import { Head, Link } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import ProductImage from '@/Components/ProductImage.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate, formatNumber, plural } from '@/utils';

defineProps({ requests: Object });
</script>

<template>
    <Head title="Mes demandes de devis" />
    <DashboardLayout title="Mes demandes de devis" subtitle="Comparez les prix proposés par les fournisseurs">
        <div class="mx-auto max-w-5xl space-y-4">
            <div class="flex flex-wrap items-center justify-end gap-3">
                <Link href="/demandes-de-devis/nouvelle" class="btn-gold"><Icon name="plus" :size="16" /> Nouvelle demande</Link>
            </div>
            <Link v-for="r in requests.data" :key="r.id" :href="`/demandes-de-devis/${r.id}`" class="card flex flex-wrap items-center gap-4 p-4 text-ink hover:text-ink hover:shadow-md">
                <ProductImage :src="r.product?.image_url" :icon="r.category?.icon" class="h-14 w-14 shrink-0" />
                <div class="min-w-0 flex-1 basis-48">
                    <p class="line-clamp-2 font-bold">{{ r.title }}</p>
                    <p class="text-xs text-muted">{{ r.reference }} · {{ formatNumber(r.quantity) }} {{ plural(r.unit) }} · {{ r.delivery_city }} · publiée le {{ formatDate(r.created_at) }}</p>
                </div>
                <div class="ml-auto text-right">
                    <p class="font-extrabold text-navy-900">{{ r.quotes_count ? `${r.quotes_count} devis` : 'Aucun devis' }}</p>
                    <p v-if="r.best_price" class="text-xs text-muted">dès {{ fcfa(r.best_price) }} / {{ r.unit }}</p>
                </div>
                <StatusBadge :status="r.status" :label="r.status_label" />
            </Link>
            <div v-if="!requests.data.length" class="card space-y-3 p-10 text-center">
                <Icon name="quote" :size="36" class="mx-auto text-navy-600" />
                <p class="font-bold">Vous n'avez pas encore demandé de devis.</p>
                <p class="text-sm text-muted">Décrivez votre besoin : les fournisseurs vous répondent avec leur prix. C'est gratuit.</p>
                <Link href="/demandes-de-devis/nouvelle" class="btn-gold">Demander un devis</Link>
            </div>
            <Pagination :links="requests.links" />
        </div>
    </DashboardLayout>
</template>
