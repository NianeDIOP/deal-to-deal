<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import SectionTitle from '@/Components/SectionTitle.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate } from '@/utils';

const props = defineProps({
    settings: Object, keys: Object, configured: Object, templates: Array, month: Array, costs: Object,
    journal: Array, myPhone: String, history: Array,
});

const keyValues = Object.fromEntries(Object.entries(props.keys).map(([channel, list]) => [channel, Object.fromEntries(list.map((k) => [k.name, k.value]))]));
const form = useForm({ ...props.settings, keys: keyValues, current_password: '' });
const save = () => form.put('/admin/parametres/messages', {
    preserveScroll: true,
    onSuccess: () => {
        Object.entries(props.keys).forEach(([channel, list]) => list.filter((k) => k.secret).forEach((k) => { form.keys[channel][k.name] = ''; }));
    },
    onFinish: () => form.reset('current_password'),
});

const trial = useForm({ channel: props.settings.whatsapp ? 'whatsapp' : 'sms', phone: props.myPhone });
const sendTrial = () => trial.post('/admin/parametres/messages/essai', { preserveScroll: true });

const channels = { whatsapp: 'WhatsApp', sms: 'SMS' };
const statuses = { envoye: ['Envoyé', 'bg-emerald-50 text-emerald-700'], echec: ['Échec', 'bg-red-50 text-red-700'], simule: ['Simulé', 'bg-navy-50 text-navy-700'] };
const help = {
    whatsapp: 'Dans Meta for Developers : créez une application « Business », ajoutez le produit WhatsApp, enregistrez le numéro de DEAL TO DEAL, puis créez un utilisateur système avec un jeton permanent. Les modèles ci-dessous doivent être validés par Meta.',
    sms: 'Sur developer.orange.com : créez une application, abonnez-la à « SMS Sénégal », achetez un forfait, puis copiez le Client ID et le Client secret.',
};
</script>

<template>
    <Head title="WhatsApp et SMS" />
    <DashboardLayout title="WhatsApp et SMS">
        <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
            <div class="space-y-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div v-for="m in month" :key="m.channel" class="card p-5">
                        <p class="text-xs font-semibold text-muted">{{ m.label }} ce mois-ci</p>
                        <p class="mt-1 text-2xl font-extrabold text-navy-900">{{ m.sent }} envoyé{{ m.sent > 1 ? 's' : '' }}</p>
                        <p class="text-xs text-muted">Coût estimé {{ fcfa(m.cost) }}<template v-if="m.failed"> · <span class="font-semibold text-red-700">{{ m.failed }} échec{{ m.failed > 1 ? 's' : '' }}</span></template><template v-if="m.simulated"> · {{ m.simulated }} simulé{{ m.simulated > 1 ? 's' : '' }}</template></p>
                    </div>
                </div>

                <form class="space-y-6" @submit.prevent="save">
                    <section class="card space-y-4 p-5">
                        <div>
                            <SectionTitle icon="toggle" color="blue">Mode</SectionTitle>
                            <p class="text-xs text-muted">WhatsApp d'abord (environ {{ costs.whatsapp }} FCFA le message). Si WhatsApp est coupé ou échoue, les messages importants partent par SMS (environ {{ costs.sms }} FCFA). Les autres ne partent que par WhatsApp.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2" :class="form.mode === 'test' ? 'border-navy-600 bg-navy-50' : 'border-line'">
                                <input v-model="form.mode" type="radio" value="test" class="accent-navy-900" /><span class="text-sm font-semibold">Test : rien ne part, tout est noté dans le journal</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2" :class="form.mode === 'live' ? 'border-red-600 bg-red-50' : 'border-line'">
                                <input v-model="form.mode" type="radio" value="live" class="accent-red-700" /><span class="text-sm font-semibold">Vrais envois</span>
                            </label>
                        </div>
                        <p v-if="form.errors.mode" class="error">{{ form.errors.mode }}</p>
                    </section>

                    <section v-for="(label, channel) in channels" :key="channel" class="card space-y-4 p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base font-extrabold">{{ label }}<span v-if="channel === 'sms'" class="font-normal text-muted"> · Orange Developer</span><span v-else class="font-normal text-muted"> · API officielle de Meta</span></h2>
                                <p class="text-xs" :class="configured[channel] ? 'text-emerald-700' : 'text-muted'">{{ configured[channel] ? 'Clés enregistrées' : 'Clés à saisir pour les vrais envois' }}</p>
                            </div>
                            <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold">
                                <input v-model="form[channel]" type="checkbox" class="h-4 w-4 accent-navy-900" /> Activé
                            </label>
                        </div>
                        <p class="rounded-lg bg-navy-50 p-3 text-xs">{{ help[channel] }}</p>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div v-for="k in keys[channel]" :key="k.name">
                                <label class="label" :for="`${channel}-${k.name}`">{{ k.label }}</label>
                                <input :id="`${channel}-${k.name}`" v-model="form.keys[channel][k.name]" :type="k.secret ? 'password' : 'text'" class="field font-mono" autocomplete="off" spellcheck="false"
                                    :placeholder="k.secret ? (k.hint ? `Enregistrée (${k.hint})` : 'À saisir') : ''" />
                                <p v-if="form.errors[`keys.${channel}.${k.name}`]" class="error">{{ form.errors[`keys.${channel}.${k.name}`] }}</p>
                            </div>
                            <div v-if="channel === 'sms'">
                                <label class="label" for="sender_name">Nom de l'expéditeur (facultatif)</label>
                                <input id="sender_name" v-model="form.sender_name" class="field" maxlength="11" placeholder="DEALTODEAL" />
                                <p class="mt-1 text-xs text-muted">Affiché à la place du numéro. À faire valider par Orange avant de l'utiliser.</p>
                                <p v-if="form.errors.sender_name" class="error">{{ form.errors.sender_name }}</p>
                            </div>
                        </div>
                        <p class="text-xs text-muted"><Icon name="shield" :size="13" class="mr-1 inline" />Les clés secrètes sont chiffrées et jamais réaffichées. Laissez vide pour garder celle enregistrée.</p>
                    </section>

                    <section class="card flex flex-wrap items-end gap-4 border-2 border-gold-500 p-5">
                        <div class="min-w-56 flex-1">
                            <label class="label" for="current_password">Votre mot de passe, pour confirmer</label>
                            <input id="current_password" v-model="form.current_password" type="password" class="field" autocomplete="current-password" required />
                            <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
                        </div>
                        <button class="btn-primary" :disabled="form.processing"><Icon name="check" /> Enregistrer</button>
                    </section>
                </form>

                <section class="card space-y-3 p-5">
                    <SectionTitle icon="list" color="green">Modèles à créer chez Meta</SectionTitle>
                    <p class="text-xs text-muted">Dans le Gestionnaire WhatsApp : catégorie « Utilitaire », langue « Français », même nom et même texte. Les messages « importants » partent aussi par SMS.</p>
                    <ul class="divide-y divide-line">
                        <li v-for="t in templates" :key="t.name" class="py-2.5 text-sm">
                            <p class="flex flex-wrap items-center gap-2"><span class="font-mono text-xs font-bold">{{ t.name }}</span><span class="text-xs text-muted">{{ t.label }}</span><span v-if="t.important" class="rounded-full bg-gold-100 px-2 text-[11px] font-semibold text-navy-950">aussi par SMS</span></p>
                            <p class="mt-1 text-muted">{{ t.text }}</p>
                        </li>
                    </ul>
                </section>

                <section class="card overflow-hidden">
                    <div class="px-5 py-4">
                        <SectionTitle icon="list" color="slate">Journal des envois</SectionTitle>
                        <p class="text-xs text-muted">Les 40 derniers messages, réels ou simulés.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table v-stack class="data-table">
                            <thead><tr><th>Date</th><th>Canal</th><th>Destinataire</th><th>Message</th><th>État</th></tr></thead>
                            <tbody>
                                <tr v-for="m in journal" :key="m.id">
                                    <td class="whitespace-nowrap text-xs">{{ formatDate(m.at, true) }}</td>
                                    <td>{{ channels[m.channel] }}<span v-if="m.channel === 'sms' && m.segments > 1" class="block text-xs text-muted">{{ m.segments }} SMS</span></td>
                                    <td class="whitespace-nowrap">{{ m.to }}<span v-if="m.user" class="block text-xs text-muted">{{ m.user }}</span></td>
                                    <td class="max-w-md text-xs">{{ m.body }}<span v-if="m.error" class="mt-1 block text-red-700">{{ m.error }}</span></td>
                                    <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="statuses[m.status][1]">{{ statuses[m.status][0] }}</span></td>
                                </tr>
                                <tr v-if="!journal.length"><td colspan="5" class="text-center text-sm text-muted">Aucun message pour l'instant. Activez un canal en mode test pour voir ce qui partirait.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <aside class="space-y-6">
                <form class="card h-fit space-y-3 p-5" @submit.prevent="sendTrial">
                    <SectionTitle icon="send" color="green">Message d'essai</SectionTitle>
                    <p class="text-xs text-muted">Part vraiment, même en mode test. À faire après avoir saisi et enregistré les clés.</p>
                    <div>
                        <label class="label" for="trial-channel">Canal</label>
                        <select id="trial-channel" v-model="trial.channel" class="field">
                            <option value="whatsapp">WhatsApp</option>
                            <option value="sms">SMS</option>
                        </select>
                        <p v-if="trial.errors.channel" class="error">{{ trial.errors.channel }}</p>
                    </div>
                    <div>
                        <label class="label" for="trial-phone">Numéro</label>
                        <input id="trial-phone" v-model="trial.phone" type="tel" class="field" placeholder="77 123 45 67" required />
                        <p v-if="trial.errors.phone" class="error">{{ trial.errors.phone }}</p>
                    </div>
                    <button class="btn-outline w-full" :disabled="trial.processing"><Icon name="send" :size="16" /> Envoyer l'essai</button>
                </form>

                <div class="card h-fit p-5">
                    <SectionTitle icon="clock" color="slate">Historique</SectionTitle>
                    <p class="text-xs text-muted">Chaque changement est envoyé par e-mail aux super administrateurs.</p>
                    <ol class="mt-3 space-y-3">
                        <li v-for="h in history" :key="h.id" class="border-t border-line pt-3 text-xs">
                            <p class="font-semibold">{{ h.summary }}</p>
                            <p class="text-muted">{{ h.by }} · {{ formatDate(h.at, true) }}</p>
                        </li>
                        <li v-if="!history.length" class="border-t border-line pt-3 text-xs text-muted">Aucun changement : les messages sont coupés.</li>
                    </ol>
                </div>
            </aside>
        </div>
    </DashboardLayout>
</template>
