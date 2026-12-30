<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Icon from '@/Components/Icon.vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { fcfa, formatDate } from '@/utils';

defineProps({ orders: Object });
</script>

<template>
    <Head title="Mes commandes" />
    <DashboardLayout title="Mes commandes" subtitle="Suivez vos commandes, leur paiement et leur livraison">
        <div class="mx-auto max-w-5xl">
            <div v-if="!orders.data.length" class="card p-10 text-center">
                <p class="font-bold">Vous n'avez pas encore de commande.</p>
                <Link href="/catalogue" class="btn-primary mt-4">Parcourir le catalogue</Link>
            </div>
            <div v-else class="space-y-3">
                <Link v-for="o in orders.data" :key="o.id" :href="`/mes-commandes/${o.id}${o.to_review ? '#avis' : ''}`" class="card flex flex-wrap items-center gap-4 p-4 text-ink hover:text-ink hover:shadow-md">
                    <div class="min-w-48 flex-1">
                        <p class="font-extrabold">{{ o.reference }}</p>
                        <p class="text-xs text-muted">{{ formatDate(o.created_at) }} · {{ o.shop?.name }}</p>
                        <p class="mt-1 line-clamp-1 text-xs">{{ o.first_item }}<span v-if="o.items_count > 1"> et {{ o.items_count - 1 }} autre(s)</span></p>
                    </div>
                    <div class="text-right">
                        <p class="font-extrabold text-navy-900">{{ fcfa(o.total) }}</p>
                        <p class="text-xs text-muted">{{ o.payment_method_label }} · {{ o.payment_status_label }}</p>
                    </div>
                    <span class="flex flex-col items-end gap-1.5"><StatusBadge :status="o.status" :label="o.status_label" /><span v-if="o.to_review" class="btn-gold btn-sm"><Icon name="star" :size="14" /> Noter</span></span>
                </Link>
            </div>
            <Pagination :links="orders.links" />
        </div>
    </DashboardLayout>
</template>
