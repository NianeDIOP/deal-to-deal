<script setup>
import { Head } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import DisputeList from '@/Components/DisputeList.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({ disputes: Object });
</script>

<template>
    <Head title="Mes réclamations" />
    <ShopLayout>
        <div class="mx-auto max-w-5xl space-y-4 px-4">
            <h1 class="text-2xl font-extrabold">Mes réclamations</h1>
            <DisputeList :disputes="disputes.data" base-url="/reclamations" empty="Aucune réclamation. Si un problème arrive, ouvrez la commande et choisissez « Il y a un problème »." />
            <Pagination :links="disputes.links" />
        </div>
    </ShopLayout>
</template>
