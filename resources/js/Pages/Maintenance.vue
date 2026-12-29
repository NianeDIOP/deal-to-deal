<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';

defineProps({ message: String });
const site = usePage().props.site || {};
</script>

<template>
    <Head title="Site en pause" />
    <div class="flex min-h-screen items-center justify-center bg-navy-50 p-6">
        <div class="card w-full max-w-md space-y-4 p-8 text-center">
            <div class="flex justify-center"><Logo /></div>
            <h1 class="text-2xl font-extrabold">Nous revenons bientôt</h1>
            <p class="whitespace-pre-line text-sm text-muted">{{ message }}</p>
            <p v-if="site.phone || site.whatsapp || site.email" class="text-sm">
                Besoin d'aide ? <span class="font-semibold">{{ [site.whatsapp ? 'WhatsApp ' + site.whatsapp : site.phone, site.email].filter(Boolean).join(' · ') }}</span>
            </p>
            <Link href="/connexion" class="inline-block text-xs text-muted">Espace de l'équipe</Link>
        </div>
    </div>
</template>
