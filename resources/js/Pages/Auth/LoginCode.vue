<script setup>
import { computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({ channels: Array, step: String, sentTo: String, login: String, minutes: Number, devCode: String });

const ask = useForm({ login: props.login || '' });
const check = useForm({ code: '' });

const hint = computed(() => {
    const phone = props.channels.includes('phone');
    const email = props.channels.includes('email');
    if (phone && email) return 'Votre numéro (code par WhatsApp ou SMS) ou votre e-mail (code par e-mail).';
    return phone ? 'Votre numéro : le code arrive par WhatsApp ou SMS.' : 'Votre adresse e-mail : le code arrive par e-mail.';
});
const placeholder = computed(() => (props.channels.includes('phone') ? '77 123 45 67' : 'vous@exemple.sn'));

const resend = () => useForm({ login: props.login }).post('/connexion/code', { preserveScroll: true });
const restart = () => router.post('/connexion/code/recommencer');
</script>

<template>
    <Head title="Connexion par code" />
    <div class="flex min-h-screen items-center justify-center bg-page p-6">
        <div class="card w-full max-w-sm space-y-5 p-6 sm:p-8">
            <Logo />
            <div>
                <h1 class="text-2xl font-extrabold">Connexion par code</h1>
                <p class="text-sm text-muted">Sans mot de passe : un code à 6 chiffres, valable {{ minutes }} minutes.</p>
            </div>
            <p v-if="$page.props.flash?.error" class="rounded-lg bg-red-50 p-3 text-sm text-red-800" role="alert">{{ $page.props.flash.error }}</p>

            <form v-if="step === 'login'" class="space-y-4" @submit.prevent="ask.post('/connexion/code')">
                <div>
                    <label class="label" for="login">{{ channels.includes('phone') && channels.includes('email') ? 'Numéro de téléphone ou e-mail' : channels.includes('phone') ? 'Numéro de téléphone' : 'Adresse e-mail' }}</label>
                    <input id="login" v-model="ask.login" type="text" class="field" autocomplete="username" autocapitalize="none" spellcheck="false" :placeholder="placeholder" required autofocus />
                    <p class="mt-1 text-xs text-muted">{{ hint }}</p>
                    <p v-if="ask.errors.login" class="error">{{ ask.errors.login }}</p>
                </div>
                <button class="btn-primary w-full" :disabled="ask.processing"><Icon name="send" :size="16" /> Recevoir mon code</button>
            </form>

            <form v-else class="space-y-4" @submit.prevent="check.post('/connexion/code/verifier', { onFinish: () => check.reset('code') })">
                <div class="flex gap-3 rounded-lg bg-navy-50 p-3 text-sm text-navy-900">
                    <Icon name="smartphone" :size="18" class="mt-0.5 shrink-0" />
                    <p>Si un compte correspond à <b>{{ sentTo }}</b>, un code vient d'y être envoyé.</p>
                </div>
                <p v-if="devCode" class="rounded-lg border border-dashed border-amber-400 bg-amber-50 p-3 text-xs text-amber-900">Essai en local (rien n'est vraiment envoyé) : le code est <b class="text-sm tracking-widest">{{ devCode }}</b></p>
                <div>
                    <label class="label" for="code">Code reçu</label>
                    <input id="code" v-model="check.code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" class="field text-center text-2xl font-bold tracking-[0.5em]" placeholder="••••••" required autofocus />
                    <p v-if="check.errors.code" class="error">{{ check.errors.code }}</p>
                </div>
                <button class="btn-primary w-full" :disabled="check.processing">Se connecter</button>
                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                    <button type="button" class="font-semibold text-navy-600 hover:underline" @click="resend">Renvoyer un code</button>
                    <button type="button" class="font-semibold text-muted hover:underline" @click="restart">Autre numéro ou e-mail</button>
                </div>
            </form>

            <Link href="/connexion" class="block text-center text-xs font-semibold">Se connecter avec un mot de passe</Link>
        </div>
    </div>
</template>
