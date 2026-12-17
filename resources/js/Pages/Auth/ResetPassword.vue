<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';

const props = defineProps({ token: { type: String, required: true }, email: { type: String, default: '' } });
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
</script>

<template>
    <Head title="Nouveau mot de passe" />
    <div class="flex min-h-screen items-center justify-center p-4">
        <form class="card w-full max-w-sm space-y-4 p-6" @submit.prevent="form.post('/mot-de-passe/nouveau', { onFinish: () => form.reset('password', 'password_confirmation') })">
            <Logo />
            <h1 class="text-2xl font-extrabold">Nouveau mot de passe</h1>
            <div>
                <label class="label" for="email">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="field" autocomplete="username" required />
                <p v-if="form.errors.email" class="error">{{ form.errors.email }} <Link href="/mot-de-passe/oublie" class="font-semibold underline">Nouveau lien</Link></p>
            </div>
            <div>
                <label class="label" for="password">Mot de passe (8 caractères au moins)</label>
                <input id="password" v-model="form.password" type="password" class="field" autocomplete="new-password" minlength="8" required />
                <p v-if="form.errors.password" class="error">{{ form.errors.password }}</p>
            </div>
            <div>
                <label class="label" for="password_confirmation">Répétez le mot de passe</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="field" autocomplete="new-password" required />
            </div>
            <button class="btn-primary w-full" :disabled="form.processing">Enregistrer</button>
        </form>
    </div>
</template>
