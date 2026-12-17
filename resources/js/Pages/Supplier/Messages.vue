<script setup>
import { Head } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Chat from '@/Components/Chat.vue';
import Icon from '@/Components/Icon.vue';

defineProps({ conversations: Array, thread: Object });
</script>

<template>
    <Head :title="thread ? `Messages · ${thread.party.name}` : 'Messages'" />
    <DashboardLayout title="Messages">
        <Chat :conversations="conversations" :thread="thread" base-url="/fournisseur/messages" orders-title="Commandes de ce client" empty-text="Aucun message pour le moment. Les commerçants vous écrivent depuis vos produits, vos devis ou leurs commandes.">
            <template #aside>
                <p class="flex gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900"><Icon name="shield" :size="18" class="shrink-0" /> Chaque client a un code. Échanger des coordonnées pour vendre hors de DEAL TO DEAL peut entraîner la suspension du compte.</p>
            </template>
        </Chat>
    </DashboardLayout>
</template>
