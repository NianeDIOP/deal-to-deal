<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';

const form = useForm({ login: '' });
</script>

<template>
    <Head title="Mot de passe oublié" />
    <div class="flex min-h-screen items-center justify-center p-4">
        <form class="card w-full max-w-sm space-y-4 p-6" @submit.prevent="form.post('/mot-de-passe/oublie')">
            <Logo />
            <div>
                <h1 class="text-2xl font-extrabold">Mot de passe oublié</h1>
                <p class="text-sm text-muted">Indiquez votre numéro de téléphone ou votre e-mail : nous envoyons un lien à l'adresse e-mail de votre compte pour en choisir un nouveau.</p>
            </div>
            <p v-if="$page.props.flash?.success" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ $page.props.flash.success }}</p>
            <div>
                <label class="label" for="login">Numéro de téléphone ou e-mail</label>
                <input id="login" v-model="form.login" type="text" class="field" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="77 123 45 67" required autofocus />
                <p v-if="form.errors.login" class="error">{{ form.errors.login }}</p>
            </div>
            <button class="btn-primary w-full" :disabled="form.processing">Recevoir le lien</button>
            <Link href="/connexion" class="block text-center text-xs font-semibold">Retour à la connexion</Link>
        </form>
    </div>
</template>
