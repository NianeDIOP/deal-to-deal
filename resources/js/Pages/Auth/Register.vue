<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import Logo from '@/Components/Logo.vue';

const props = defineProps({ defaultRole: String });

const form = useForm({
    role: props.defaultRole,
    name: '',
    company_name: '',
    email: '',
    phone: '',
    city: '',
    password: '',
    password_confirmation: '',
    mobile_alerts: true,
});

// Inscriptions ouvertes ou fermées par le super administrateur, profil par profil.
const page = usePage();
const closed = computed(() => page.props.site?.signup?.[form.role] === false);

const fields = [
    { key: 'name', label: 'Nom complet', type: 'text', auto: 'name' },
    { key: 'email', label: 'Adresse e-mail', type: 'email', auto: 'email' },
    { key: 'phone', label: 'Téléphone (pour vous connecter)', type: 'tel', auto: 'tel', placeholder: '77 123 45 67' },
    { key: 'city', label: 'Ville', type: 'text', auto: 'address-level2', placeholder: 'Dakar' },
];
</script>

<template>
    <Head title="Créer un compte" />
    <div class="flex min-h-screen items-center justify-center p-6">
        <form class="card w-full max-w-lg space-y-4 p-6 sm:p-8" @submit.prevent="form.post('/inscription', { onFinish: () => form.reset('password', 'password_confirmation') })">
            <Logo />
            <div>
                <h1 class="text-2xl font-extrabold">Créer un compte</h1>
                <p class="text-sm text-muted">Déjà inscrit ? <Link href="/connexion" class="font-semibold">Se connecter</Link></p>
            </div>

            <div class="grid grid-cols-2 gap-2 rounded-lg bg-navy-50 p-1">
                <button v-for="r in [{ v: 'acheteur', l: 'J\'achète en gros' }, { v: 'fournisseur', l: 'Je vends en gros' }]" :key="r.v" type="button"
                    class="rounded-md py-2 text-sm font-bold" :class="form.role === r.v ? 'bg-navy-900 text-white' : 'text-navy-900'" @click="form.role = r.v">{{ r.l }}</button>
            </div>
            <p v-if="closed" class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm font-semibold text-amber-900">
                {{ form.role === 'fournisseur' ? 'Les inscriptions des fournisseurs sont fermées pour le moment.' : 'Les inscriptions des acheteurs sont fermées pour le moment.' }}
                <span v-if="page.props.site?.phone || page.props.site?.email" class="block font-normal">Contactez-nous : {{ [page.props.site.phone, page.props.site.email].filter(Boolean).join(' · ') }}</span>
            </p>
            <p v-if="form.errors.role" class="error">{{ form.errors.role }}</p>
            <p v-if="form.role === 'fournisseur'" class="text-xs text-muted">Votre boutique sera visible après vérification de votre entreprise par l'équipe DEAL TO DEAL.</p>

            <div>
                <label class="label" for="company_name">{{ form.role === 'fournisseur' ? 'Nom de l\'entreprise' : 'Nom de votre boutique' }}</label>
                <input id="company_name" v-model="form.company_name" class="field" required />
                <p v-if="form.errors.company_name" class="error">{{ form.errors.company_name }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div v-for="f in fields" :key="f.key">
                    <label class="label" :for="f.key">{{ f.label }}</label>
                    <input :id="f.key" v-model="form[f.key]" :type="f.type" :autocomplete="f.auto" :placeholder="f.placeholder" class="field" required />
                    <p v-if="form.errors[f.key]" class="error">{{ form.errors[f.key] }}</p>
                </div>
                <div>
                    <label class="label" for="password">Mot de passe</label>
                    <input id="password" v-model="form.password" type="password" autocomplete="new-password" class="field" required />
                    <p v-if="form.errors.password" class="error">{{ form.errors.password }}</p>
                </div>
                <div>
                    <label class="label" for="password_confirmation">Confirmer le mot de passe</label>
                    <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" class="field" required />
                </div>
            </div>
            <label class="flex items-start gap-2 text-sm">
                <input v-model="form.mobile_alerts" type="checkbox" class="mt-0.5 accent-navy-900" />
                <span>Recevoir le suivi de mes commandes par WhatsApp ou SMS sur ce numéro. <span class="text-muted">Vous pourrez l'arrêter à tout moment.</span></span>
            </label>
            <button class="btn-primary w-full" :disabled="form.processing || closed">Créer mon compte</button>
        </form>
    </div>
</template>
