<script setup>
import { Head } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import DisputeList from '@/Components/DisputeList.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({ disputes: Object });
</script>

<template>
    <Head title="Mes réclamations" />
    <DashboardLayout title="Mes réclamations" subtitle="Un problème avec une commande ? Suivez son traitement ici">
        <div class="mx-auto max-w-5xl space-y-4">
            <DisputeList :disputes="disputes.data" base-url="/reclamations" empty="Aucune réclamation. Si un problème arrive, ouvrez la commande et choisissez « Il y a un problème »." />
            <Pagination :links="disputes.links" />
        </div>
    </DashboardLayout>
</template>
