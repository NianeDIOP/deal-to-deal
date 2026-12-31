<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';
import Icon from '@/Components/Icon.vue';
import GoogleButton from '@/Components/GoogleButton.vue';

const form = useForm({ login: '', password: '', remember: true });
</script>

<template>
    <Head title="Connexion" />
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="hidden flex-col justify-between bg-gradient-to-br from-navy-900 to-navy-600 p-12 text-white lg:flex">
            <Logo light />
            <div>
                <h1 class="text-4xl font-extrabold leading-tight">Le marché de gros du Sénégal,<br /><span class="text-gold-500">au bout des doigts.</span></h1>
                <ul class="mt-6 space-y-3 text-white/85">
                    <li class="flex items-center gap-2"><Icon name="shield" class="text-gold-500" /> Fournisseurs vérifiés</li>
                    <li class="flex items-center gap-2"><Icon name="tag" class="text-gold-500" /> Prix dégressifs selon la quantité</li>
                    <li class="flex items-center gap-2"><Icon name="wallet" class="text-gold-500" /> Wave, Orange Money, Free Money et carte</li>
                </ul>
            </div>
            <p class="text-xs text-white/60">© DEAL TO DEAL · Dakar</p>
        </div>

        <div class="flex items-center justify-center p-6">
            <form class="w-full max-w-sm space-y-4" @submit.prevent="form.post('/connexion', { onFinish: () => form.reset('password') })">
                <div class="lg:hidden"><Logo /></div>
                <div>
                    <h2 class="text-2xl font-extrabold">Connexion</h2>
                    <p class="text-sm text-muted">Pas encore de compte ? <Link href="/inscription" class="font-semibold">Créer un compte</Link></p>
                </div>
                <p v-if="$page.props.flash?.success" class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ $page.props.flash.success }}</p>
                <p v-if="$page.props.flash?.error" class="rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $page.props.flash.error }}</p>
                <div v-if="$page.props.authOptions?.google || $page.props.authOptions?.code" class="space-y-2">
                    <GoogleButton v-if="$page.props.authOptions?.google" />
                    <Link v-if="$page.props.authOptions?.code" href="/connexion/code" class="flex w-full items-center justify-center gap-2 rounded-lg border border-line bg-white px-4 py-2.5 text-sm font-semibold text-ink shadow-sm transition hover:border-navy-600 hover:bg-navy-50">
                        <Icon name="smartphone" :size="18" class="text-navy-600" /> Recevoir un code de connexion
                    </Link>
                    <div class="flex items-center gap-3 pt-1 text-xs text-muted"><span class="h-px flex-1 bg-line"></span> ou avec votre mot de passe <span class="h-px flex-1 bg-line"></span></div>
                </div>
                <div>
                    <label class="label" for="login">Numéro de téléphone ou e-mail</label>
                    <input id="login" v-model="form.login" type="text" class="field" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="77 123 45 67" required autofocus />
                    <p v-if="form.errors.login" class="error">{{ form.errors.login }}</p>
                </div>
                <div>
                    <label class="label" for="password">Mot de passe</label>
                    <input id="password" v-model="form.password" type="password" class="field" autocomplete="current-password" required />
                    <p v-if="form.errors.password" class="error">{{ form.errors.password }}</p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <label class="flex items-center gap-2"><input v-model="form.remember" type="checkbox" class="accent-navy-900" /> Rester connecté</label>
                    <Link href="/mot-de-passe/oublie" class="font-semibold">Mot de passe oublié ?</Link>
                </div>
                <button class="btn-primary w-full" :disabled="form.processing">Se connecter</button>
                <Link href="/" class="block text-center text-xs font-semibold">Continuer sans compte</Link>
            </form>
        </div>
    </div>
</template>
