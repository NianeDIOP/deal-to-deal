<script setup>
import { Head, router } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';

const props = defineProps({ enabled: Boolean, mobile: Boolean, hasPhone: Boolean, supplier: Boolean, url: { type: String, required: true } });
const toggle = () => router.post(props.url, { email_alerts: !props.enabled }, { preserveScroll: true });
const toggleMobile = () => router.post(props.url, { mobile_alerts: !props.mobile }, { preserveScroll: true });
</script>

<template>
    <Head title="Mes alertes" />
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="card w-full max-w-md space-y-4 p-6">
            <Logo />
            <h1 class="text-2xl font-extrabold">Alertes par e-mail</h1>
            <p>Nouveaux messages<template v-if="supplier"> et demandes de devis de votre rayon</template> : <strong>{{ enabled ? 'activées' : 'désactivées' }}</strong>.</p>
            <button class="w-full" :class="enabled ? 'btn-outline' : 'btn-primary'" @click="toggle">{{ enabled ? 'Ne plus recevoir ces alertes' : 'Recevoir à nouveau ces alertes' }}</button>
            <p class="text-xs text-muted">Les e-mails sur vos commandes, vos devis reçus et vos réclamations continuent d'arriver.</p>
            <template v-if="hasPhone">
                <h2 class="border-t border-line pt-4 text-lg font-extrabold">WhatsApp et SMS</h2>
                <p>Suivi des commandes, devis, messages et réclamations sur votre téléphone : <strong>{{ mobile ? 'activé' : 'désactivé' }}</strong>.</p>
                <button class="w-full" :class="mobile ? 'btn-outline' : 'btn-primary'" @click="toggleMobile">{{ mobile ? 'Ne plus rien recevoir sur mon téléphone' : 'Recevoir à nouveau sur mon téléphone' }}</button>
                <p class="text-xs text-muted">Seul le lien « Mot de passe oublié », quand vous le demandez, part toujours.</p>
            </template>
        </div>
    </div>
</template>
