<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { fcfa, formatDate } from '@/utils';

defineProps({ orders: Object });
</script>

<template>
    <Head title="Mes commandes" />
    <ShopLayout>
        <div class="mx-auto max-w-5xl px-4">
            <h1 class="mb-4 text-2xl font-extrabold">Mes commandes</h1>
            <div v-if="!orders.data.length" class="card p-10 text-center">
                <p class="font-bold">Vous n'avez pas encore de commande.</p>
                <Link href="/catalogue" class="btn-primary mt-4">Parcourir le catalogue</Link>
            </div>
            <div v-else class="space-y-3">
                <Link v-for="o in orders.data" :key="o.id" :href="`/mes-commandes/${o.id}`" class="card flex flex-wrap items-center gap-4 p-4 text-ink hover:text-ink hover:shadow-md">
                    <div class="min-w-48 flex-1">
                        <p class="font-extrabold">{{ o.reference }}</p>
                        <p class="text-xs text-muted">{{ formatDate(o.created_at) }} · {{ o.shop?.name }}</p>
                        <p class="mt-1 line-clamp-1 text-xs">{{ o.first_item }}<span v-if="o.items_count > 1"> et {{ o.items_count - 1 }} autre(s)</span></p>
                    </div>
                    <div class="text-right">
                        <p class="font-extrabold text-navy-900">{{ fcfa(o.total) }}</p>
                        <p class="text-xs text-muted">{{ o.payment_method_label }} · {{ o.payment_status_label }}</p>
                    </div>
                    <StatusBadge :status="o.status" :label="o.status_label" />
                </Link>
            </div>
            <Pagination :links="orders.links" />
        </div>
    </ShopLayout>
</template>
