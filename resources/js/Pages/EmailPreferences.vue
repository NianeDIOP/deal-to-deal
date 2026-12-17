<script setup>
import { Head, router } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';

const props = defineProps({ enabled: Boolean, supplier: Boolean, url: { type: String, required: true } });
const toggle = () => router.post(props.url, { email_alerts: !props.enabled });
</script>

<template>
    <Head title="Alertes par e-mail" />
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="card w-full max-w-md space-y-4 p-6">
            <Logo />
            <h1 class="text-2xl font-extrabold">Alertes par e-mail</h1>
            <p>Nouveaux messages<template v-if="supplier"> et demandes de devis de votre rayon</template> : <strong>{{ enabled ? 'activées' : 'désactivées' }}</strong>.</p>
            <button class="w-full" :class="enabled ? 'btn-outline' : 'btn-primary'" @click="toggle">{{ enabled ? 'Ne plus recevoir ces alertes' : 'Recevoir à nouveau ces alertes' }}</button>
            <p class="text-xs text-muted">Les e-mails sur vos commandes, vos devis reçus et vos réclamations continuent d'arriver.</p>
        </div>
    </div>
</template>
