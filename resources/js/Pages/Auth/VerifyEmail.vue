<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';
import Icon from '@/Components/Icon.vue';

defineProps({ email: String });
const form = useForm({});
</script>

<template>
    <Head title="Confirmez votre adresse e-mail" />
    <div class="flex min-h-screen items-center justify-center bg-page p-6">
        <div class="card w-full max-w-md space-y-5 p-6 text-center sm:p-8">
            <div class="flex justify-center"><Logo /></div>
            <span class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-navy-50 text-navy-600"><Icon name="send" :size="26" /></span>
            <div>
                <h1 class="text-xl font-extrabold">Confirmez votre adresse e-mail</h1>
                <p class="mt-2 text-sm text-muted">Nous avons envoyé un lien à <b class="text-ink">{{ email }}</b>. Ouvrez-le pour accéder à votre espace. Pensez à regarder dans les indésirables.</p>
            </div>
            <p v-if="$page.props.flash?.success" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ $page.props.flash.success }}</p>
            <button class="btn-primary w-full" :disabled="form.processing" @click="form.post('/email/a-confirmer')">Renvoyer le lien</button>
            <button class="text-xs font-semibold text-muted hover:underline" @click="router.post('/deconnexion')">Se déconnecter</button>
        </div>
    </div>
</template>
