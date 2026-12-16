<script setup>
import { Head, Link } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import OrderDetail from '@/Components/OrderDetail.vue';
import Icon from '@/Components/Icon.vue';

defineProps({ order: Object });
</script>

<template>
    <Head :title="`Commande ${order.reference}`" />
    <ShopLayout>
        <div class="mx-auto max-w-5xl space-y-4 px-4">
            <Link href="/mes-commandes" class="inline-flex items-center gap-1 text-xs font-semibold"><Icon name="back" :size="14" /> Mes commandes</Link>
            <OrderDetail :order="order" />
        </div>
    </ShopLayout>
</template>
