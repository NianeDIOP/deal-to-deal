<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import SectionTitle from '@/Components/SectionTitle.vue';
import { formatDate } from '@/utils';

const props = defineProps({ site: Object, rules: Array, mail: Object, google: Object, team: Array, myEmail: String, history: Array, companyFields: Object, socialFields: Object });

// 1. Identité, contact, ouverture et règles
const form = useForm({ ...props.site, rules: { ...props.site.rules }, company: { ...props.site.company }, social: { ...props.site.social }, current_password: '' });
const save = () => form.put('/admin/parametres/site', { preserveScroll: true, onFinish: () => form.reset('current_password') });

// 2. Serveur d'e-mails
const mailForm = useForm({
    custom: props.mail.custom, host: props.mail.host, port: props.mail.port || 587, encryption: props.mail.encryption || 'tls',
    username: props.mail.username, password: '', from_address: props.mail.from_address, from_name: props.mail.from_name, current_password: '',
});
const saveMail = () => mailForm.put('/admin/parametres/site/e-mails', {
    preserveScroll: true,
    onSuccess: () => mailForm.reset('password'),
    onFinish: () => mailForm.reset('current_password'),
});
const trial = useForm({ to: props.myEmail });
const googleForm = useForm({ client_id: props.google.client_id, client_secret: '', clear: false, current_password: '' });
const saveGoogle = (clear = false) => {
    googleForm.clear = clear;
    googleForm.put('/admin/parametres/site/google', { preserveScroll: true, onSuccess: () => googleForm.reset('client_secret', 'current_password') });
};
const copy = (text) => navigator.clipboard?.writeText(text);
const sendTrial = () => trial.post('/admin/parametres/site/e-mails/essai', { preserveScroll: true });
const presets = [
    { label: 'OVHcloud (e-mail Pro ou MX Plan)', host: 'ssl0.ovh.net', port: 465, encryption: 'ssl' },
    { label: 'Brevo', host: 'smtp-relay.brevo.com', port: 587, encryption: 'tls' },
];
const usePreset = (p) => { mailForm.host = p.host; mailForm.port = p.port; mailForm.encryption = p.encryption; mailForm.custom = true; };

// 3. Équipe
const invite = useForm({ name: '', email: '', phone: '', is_super_admin: false, current_password: '' });
const sendInvite = () => invite.post('/admin/parametres/equipe', { preserveScroll: true, onSuccess: () => invite.reset(), onFinish: () => invite.reset('current_password') });
const pending = ref(null);
const memberForm = useForm({ current_password: '' });
const ask = (member, change) => { pending.value = { member, change }; memberForm.reset(); memberForm.clearErrors(); };
const confirmMember = () => memberForm
    .transform((d) => ({ ...d, ...pending.value.change }))
    .patch(`/admin/parametres/equipe/${pending.value.member.id}`, { preserveScroll: true, onSuccess: () => { pending.value = null; }, onFinish: () => memberForm.reset('current_password') });
const describe = (p) => p.change.is_super_admin !== undefined
    ? (p.change.is_super_admin ? `Donner les droits de super administrateur à ${p.member.name}` : `Retirer les droits de super administrateur à ${p.member.name}`)
    : (p.change.is_active ? `Rétablir l'accès de ${p.member.name}` : `Suspendre l'accès de ${p.member.name}`);
</script>

<template>
    <Head title="Paramètres du site" />
    <DashboardLayout title="Paramètres du site">
        <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
            <div class="space-y-6">
                <form class="space-y-6" @submit.prevent="save">
                    <section class="card space-y-4 p-5">
                        <div>
                            <SectionTitle icon="toggle" color="blue">Ouverture du site</SectionTitle>
                            <p class="text-xs text-muted">En pause, le public voit une page d'attente avec vos coordonnées. L'équipe d'administration continue de travailler.</p>
                        </div>
                        <label class="flex items-start gap-2 rounded-lg border p-3" :class="form.maintenance ? 'border-red-600 bg-red-50' : 'border-line'">
                            <input v-model="form.maintenance" type="checkbox" class="mt-0.5 accent-red-700" />
                            <span class="text-sm"><span class="font-semibold">Mettre le site en pause</span><span class="block text-xs text-muted">Utile pendant une grosse mise à jour ou un incident.</span></span>
                        </label>
                        <div v-if="form.maintenance">
                            <label class="label" for="maintenance_message">Message affiché au public</label>
                            <textarea id="maintenance_message" v-model="form.maintenance_message" rows="2" maxlength="500" class="field" placeholder="Le site est en cours de mise à jour. Revenez dans quelques instants."></textarea>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label class="flex items-center gap-2 text-sm"><input v-model="form.signup_buyers" type="checkbox" class="accent-navy-900" /> Inscriptions des acheteurs ouvertes</label>
                            <label class="flex items-center gap-2 text-sm"><input v-model="form.signup_suppliers" type="checkbox" class="accent-navy-900" /> Inscriptions des fournisseurs ouvertes</label>
                        </div>
                    </section>

                    <section class="card space-y-4 p-5">
                        <div>
                            <SectionTitle icon="user" color="violet">Identité et contact</SectionTitle>
                            <p class="text-xs text-muted">Affichés au bas de chaque page et sur la page de pause. Laissez vide ce que vous ne voulez pas montrer.</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="label" for="name">Nom du site</label>
                                <input id="name" v-model="form.name" class="field" maxlength="60" required />
                                <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <label class="label" for="contact_phone">Téléphone</label>
                                <input id="contact_phone" v-model="form.contact_phone" type="tel" class="field" placeholder="33 800 00 00" />
                                <p v-if="form.errors.contact_phone" class="error">{{ form.errors.contact_phone }}</p>
                            </div>
                            <div>
                                <label class="label" for="contact_whatsapp">WhatsApp</label>
                                <input id="contact_whatsapp" v-model="form.contact_whatsapp" type="tel" class="field" placeholder="77 123 45 67" />
                                <p v-if="form.errors.contact_whatsapp" class="error">{{ form.errors.contact_whatsapp }}</p>
                            </div>
                            <div>
                                <label class="label" for="contact_email">E-mail</label>
                                <input id="contact_email" v-model="form.contact_email" type="email" class="field" placeholder="contact@2deal.sn" />
                                <p v-if="form.errors.contact_email" class="error">{{ form.errors.contact_email }}</p>
                            </div>
                            <div>
                                <label class="label" for="hours">Horaires</label>
                                <input id="hours" v-model="form.hours" class="field" maxlength="120" placeholder="Lundi au samedi, 9 h à 19 h" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="label" for="address">Adresse</label>
                                <input id="address" v-model="form.address" class="field" maxlength="160" placeholder="Dakar, Sénégal" />
                            </div>
                        </div>
                    </section>

                    <section class="card space-y-4 p-5">
                        <div>
                            <SectionTitle icon="share" color="sky">Société et réseaux sociaux</SectionTitle>
                            <p class="text-xs text-muted">La société qui exploite le site et ses pages sur les réseaux. Tout s'affiche en bas de chaque page ; un champ vide n'apparaît pas.</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div v-for="(label, key) in companyFields" :key="key">
                                <label class="label" :for="`company_${key}`">{{ label }}</label>
                                <input :id="`company_${key}`" v-model="form.company[key]" class="field" maxlength="80" :placeholder="key === 'legal_name' ? 'DEAL TO DEAL SARL' : ''" />
                                <p v-if="form.errors[`company.${key}`]" class="error">{{ form.errors[`company.${key}`] }}</p>
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div v-for="(label, key) in socialFields" :key="key">
                                <label class="label" :for="`social_${key}`">{{ label }}</label>
                                <input :id="`social_${key}`" v-model="form.social[key]" type="url" class="field" maxlength="255" placeholder="https://" />
                                <p v-if="form.errors[`social.${key}`]" class="error">{{ form.errors[`social.${key}`] }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="card space-y-4 p-5">
                        <div>
                            <SectionTitle icon="sliders" color="slate">Règles de fonctionnement</SectionTitle>
                            <p class="text-xs text-muted">La commission, les frais de livraison et les moyens de paiement se règlent dans « Paramètres de paiement ».</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div v-for="r in rules" :key="r.key">
                                <label class="label" :for="r.key">{{ r.label }}</label>
                                <input :id="r.key" v-model.number="form.rules[r.key]" type="number" :min="r.min" :max="r.max" class="field" required />
                                <p class="text-[11px] text-muted">Entre {{ r.min }} et {{ r.max }} h.</p>
                                <p v-if="form.errors[`rules.${r.key}`]" class="error">{{ form.errors[`rules.${r.key}`] }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="card flex flex-wrap items-end gap-3 p-5">
                        <div class="min-w-[220px] flex-1">
                            <label class="label" for="current_password">Votre mot de passe, pour confirmer</label>
                            <input id="current_password" v-model="form.current_password" type="password" autocomplete="current-password" class="field" required />
                            <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
                        </div>
                        <button class="btn-primary" :disabled="form.processing">Enregistrer</button>
                    </section>
                </form>

                <form class="card space-y-4 p-5" @submit.prevent="saveMail">
                    <div>
                        <SectionTitle icon="send" color="sky">Envoi des e-mails</SectionTitle>
                        <p class="text-xs text-muted">Aujourd'hui : {{ mail.current }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input v-model="mailForm.custom" type="checkbox" class="accent-navy-900" /> Envoyer les e-mails par le serveur réglé ci-dessous</label>
                    <div class="flex flex-wrap gap-2 text-xs">
                        <span class="text-muted">Remplir pour :</span>
                        <button v-for="p in presets" :key="p.label" type="button" class="btn-outline btn-sm" @click="usePreset(p)">{{ p.label }}</button>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            <label class="label" for="host">Serveur SMTP</label>
                            <input id="host" v-model="mailForm.host" class="field" placeholder="ssl0.ovh.net" />
                            <p v-if="mailForm.errors.host" class="error">{{ mailForm.errors.host }}</p>
                        </div>
                        <div>
                            <label class="label" for="port">Port</label>
                            <input id="port" v-model.number="mailForm.port" type="number" class="field" />
                            <p v-if="mailForm.errors.port" class="error">{{ mailForm.errors.port }}</p>
                        </div>
                        <div>
                            <label class="label" for="encryption">Chiffrement</label>
                            <select id="encryption" v-model="mailForm.encryption" class="field"><option value="tls">TLS (port 587)</option><option value="ssl">SSL (port 465)</option></select>
                        </div>
                        <div>
                            <label class="label" for="username">Identifiant</label>
                            <input id="username" v-model="mailForm.username" class="field" autocomplete="off" placeholder="contact@2deal.sn" />
                        </div>
                        <div>
                            <label class="label" for="smtp_password">Mot de passe SMTP</label>
                            <input id="smtp_password" v-model="mailForm.password" type="password" class="field" autocomplete="new-password" :placeholder="mail.password_hint ? `Enregistré (${mail.password_hint})` : ''" />
                            <p class="text-[11px] text-muted">Laissez vide pour garder celui enregistré.</p>
                        </div>
                        <div>
                            <label class="label" for="from_address">Adresse d'expédition</label>
                            <input id="from_address" v-model="mailForm.from_address" type="email" class="field" placeholder="contact@2deal.sn" />
                            <p v-if="mailForm.errors.from_address" class="error">{{ mailForm.errors.from_address }}</p>
                        </div>
                        <div>
                            <label class="label" for="from_name">Nom de l'expéditeur</label>
                            <input id="from_name" v-model="mailForm.from_name" class="field" maxlength="60" placeholder="DEAL TO DEAL" />
                        </div>
                    </div>
                    <div class="flex flex-wrap items-end gap-3 border-t border-line pt-4">
                        <div class="min-w-[220px] flex-1">
                            <label class="label" for="mail_current_password">Votre mot de passe, pour confirmer</label>
                            <input id="mail_current_password" v-model="mailForm.current_password" type="password" autocomplete="current-password" class="field" required />
                            <p v-if="mailForm.errors.current_password" class="error">{{ mailForm.errors.current_password }}</p>
                        </div>
                        <button class="btn-primary" :disabled="mailForm.processing">Enregistrer</button>
                    </div>
                </form>

                <form class="card space-y-4 p-5" @submit.prevent="saveGoogle(false)">
                    <div>
                        <SectionTitle icon="key" color="violet">Connexion avec Google</SectionTitle>
                        <p class="text-xs text-muted">
                            Le bouton « Continuer avec Google » à la connexion et à l'inscription.
                            <b :class="google.ready ? 'text-emerald-700' : 'text-amber-700'">{{ google.ready ? 'Actif.' : (google.feature_on ? 'Inactif : clés à enregistrer.' : 'Coupé dans le centre de contrôle.') }}</b>
                        </p>
                    </div>
                    <ol class="list-decimal space-y-1 rounded-lg bg-navy-50 p-3 pl-7 text-xs text-navy-900">
                        <li>Sur console.cloud.google.com, créez un projet, puis « API et services » → « Écran de consentement OAuth » (type Externe, nom DEAL TO DEAL).</li>
                        <li>« Identifiants » → « Créer des identifiants » → « ID client OAuth » → « Application Web ».</li>
                        <li>
                            Origine JavaScript autorisée : <code class="font-mono">{{ google.origin }}</code>
                            <button type="button" class="ml-1 font-semibold text-navy-600 hover:underline" @click="copy(google.origin)">Copier</button>
                        </li>
                        <li>
                            URI de redirection autorisé : <code class="break-all font-mono">{{ google.redirect }}</code>
                            <button type="button" class="ml-1 font-semibold text-navy-600 hover:underline" @click="copy(google.redirect)">Copier</button>
                        </li>
                        <li>Copiez ici l'ID client et le code secret que Google affiche.</li>
                    </ol>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="google_client_id">ID client</label>
                            <input id="google_client_id" v-model="googleForm.client_id" class="field" autocomplete="off" placeholder="…apps.googleusercontent.com" />
                            <p v-if="googleForm.errors.client_id" class="error">{{ googleForm.errors.client_id }}</p>
                        </div>
                        <div>
                            <label class="label" for="google_client_secret">Code secret</label>
                            <input id="google_client_secret" v-model="googleForm.client_secret" type="password" class="field" autocomplete="new-password" :placeholder="google.secret_hint ? `Enregistré (${google.secret_hint})` : ''" />
                            <p class="text-[11px] text-muted">Laissez vide pour garder celui enregistré.</p>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-end gap-3 border-t border-line pt-4">
                        <div class="min-w-[220px] flex-1">
                            <label class="label" for="google_current_password">Votre mot de passe, pour confirmer</label>
                            <input id="google_current_password" v-model="googleForm.current_password" type="password" autocomplete="current-password" class="field" required />
                            <p v-if="googleForm.errors.current_password" class="error">{{ googleForm.errors.current_password }}</p>
                        </div>
                        <button v-if="google.client_id || google.secret_hint" type="button" class="btn-outline" :disabled="googleForm.processing" @click="saveGoogle(true)">Effacer les clés</button>
                        <button class="btn-primary" :disabled="googleForm.processing">Enregistrer</button>
                    </div>
                </form>

                <form class="card flex flex-wrap items-end gap-3 p-5" @submit.prevent="sendTrial">
                    <div class="min-w-[220px] flex-1">
                        <SectionTitle icon="send" color="emerald">E-mail d'essai</SectionTitle>
                        <p class="mb-2 text-xs text-muted">Part tout de suite, pour vérifier le serveur d'envoi.</p>
                        <label class="label" for="trial_to">Adresse</label>
                        <input id="trial_to" v-model="trial.to" type="email" class="field" required />
                        <p v-if="trial.errors.to" class="error">{{ trial.errors.to }}</p>
                    </div>
                    <button class="btn-outline" :disabled="trial.processing">Envoyer l'essai</button>
                </form>

                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="users" color="violet">Équipe d'administration</SectionTitle>
                        <p class="text-xs text-muted">Un super administrateur règle tout le site. Un administrateur gère les fournisseurs, les commandes, les réclamations et les reversements.</p>
                    </div>
                    <p v-if="memberForm.errors.member" class="error">{{ memberForm.errors.member }}</p>
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead><tr><th>Nom</th><th>Connexion</th><th>Rôle</th><th></th></tr></thead>
                            <tbody>
                                <tr v-for="m in team" :key="m.id" :class="{ 'opacity-60': !m.is_active }">
                                    <td class="font-semibold">{{ m.name }}<span v-if="m.is_me" class="text-xs font-normal text-muted"> (vous)</span></td>
                                    <td class="text-xs">{{ m.email }}<span v-if="m.phone" class="block text-muted">{{ m.phone }}</span></td>
                                    <td class="text-xs">
                                        <span class="rounded-full px-2 py-0.5 font-bold" :class="m.is_super_admin ? 'bg-gold-100 text-navy-900' : 'bg-navy-50 text-navy-700'">{{ m.is_super_admin ? 'Super administrateur' : 'Administrateur' }}</span>
                                        <span v-if="!m.is_active" class="ml-1 rounded-full bg-red-50 px-2 py-0.5 font-bold text-red-700">Suspendu</span>
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        <template v-if="!m.is_me">
                                            <button class="btn-outline btn-sm" @click="ask(m, { is_super_admin: !m.is_super_admin })">{{ m.is_super_admin ? 'Retirer super admin' : 'Rendre super admin' }}</button>
                                            <button class="btn-sm ml-1" :class="m.is_active ? 'btn-danger' : 'btn-outline'" @click="ask(m, { is_active: !m.is_active })">{{ m.is_active ? 'Suspendre' : 'Rétablir' }}</button>
                                        </template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <form v-if="pending" class="flex flex-wrap items-end gap-3 rounded-lg border border-navy-600 bg-navy-50 p-3" @submit.prevent="confirmMember">
                        <div class="min-w-[220px] flex-1">
                            <p class="mb-2 text-sm font-semibold">{{ describe(pending) }} ?</p>
                            <label class="label" for="member_password">Votre mot de passe, pour confirmer</label>
                            <input id="member_password" v-model="memberForm.current_password" type="password" autocomplete="current-password" class="field" required />
                            <p v-if="memberForm.errors.current_password" class="error">{{ memberForm.errors.current_password }}</p>
                        </div>
                        <button class="btn-primary" :disabled="memberForm.processing">Confirmer</button>
                        <button type="button" class="btn-outline" @click="pending = null">Annuler</button>
                    </form>

                    <form class="space-y-3 border-t border-line pt-4" @submit.prevent="sendInvite">
                        <h3 class="text-sm font-extrabold">Ajouter un membre</h3>
                        <p class="text-xs text-muted">Il reçoit un e-mail pour choisir lui-même son mot de passe. Vous ne le connaissez jamais.</p>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="label" for="invite_name">Nom complet</label>
                                <input id="invite_name" v-model="invite.name" class="field" required />
                                <p v-if="invite.errors.name" class="error">{{ invite.errors.name }}</p>
                            </div>
                            <div>
                                <label class="label" for="invite_email">E-mail</label>
                                <input id="invite_email" v-model="invite.email" type="email" class="field" required />
                                <p v-if="invite.errors.email" class="error">{{ invite.errors.email }}</p>
                            </div>
                            <div>
                                <label class="label" for="invite_phone">Téléphone (facultatif)</label>
                                <input id="invite_phone" v-model="invite.phone" type="tel" class="field" placeholder="77 123 45 67" />
                                <p v-if="invite.errors.phone" class="error">{{ invite.errors.phone }}</p>
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-sm"><input v-model="invite.is_super_admin" type="checkbox" class="accent-navy-900" /> Super administrateur (règle tout le site)</label>
                        <div class="flex flex-wrap items-end gap-3">
                            <div class="min-w-[220px] flex-1">
                                <label class="label" for="invite_password">Votre mot de passe, pour confirmer</label>
                                <input id="invite_password" v-model="invite.current_password" type="password" autocomplete="current-password" class="field" required />
                                <p v-if="invite.errors.current_password" class="error">{{ invite.errors.current_password }}</p>
                            </div>
                            <button class="btn-primary" :disabled="invite.processing">Envoyer l'invitation</button>
                        </div>
                    </form>
                </section>
            </div>

            <aside class="card h-fit p-5">
                <SectionTitle icon="clock" color="slate">Historique</SectionTitle>
                <p class="mb-3 text-xs text-muted">Chaque changement est envoyé par e-mail à tous les super administrateurs.</p>
                <p v-if="!history.length" class="text-sm text-muted">Aucun changement pour l'instant.</p>
                <ul class="space-y-3">
                    <li v-for="h in history" :key="h.id" class="text-sm">
                        <p>{{ h.summary }}</p>
                        <p class="text-xs text-muted">{{ h.by }} · {{ formatDate(h.at) }}</p>
                    </li>
                </ul>
            </aside>
        </div>
    </DashboardLayout>
</template>
