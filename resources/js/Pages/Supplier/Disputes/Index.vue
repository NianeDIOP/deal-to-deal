<script setup>
import { Head } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import DisputeList from '@/Components/DisputeList.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({ disputes: Object });
</script>

<template>
    <Head title="Réclamations" />
    <DashboardLayout title="Réclamations">
        <div class="max-w-5xl space-y-4">
            <p class="text-sm text-muted">Répondez vite et joignez vos preuves (bordereau, photos du colis) : la décision en tient compte.</p>
            <DisputeList :disputes="disputes.data" base-url="/fournisseur/reclamations" empty="Aucune réclamation. Bravo !" />
            <Pagination :links="disputes.links" />
        </div>
    </DashboardLayout>
</template>
