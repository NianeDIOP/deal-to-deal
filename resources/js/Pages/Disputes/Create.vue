<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PhotoInput from '@/Components/PhotoInput.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

const props = defineProps({ order: Object, reasons: Array, deadlineHours: Number });
// Commande encore en route : le problème le plus probable est qu'elle n'arrive pas.
const form = useForm({ reason: props.order.status === 'expediee' ? 'non_recue' : '', body: '', photos: [] });
const submit = () => form.post(`/mes-commandes/${props.order.id}/reclamation`, { forceFormData: true });
</script>

<template>
    <Head title="Signaler un problème" />
    <DashboardLayout title="Signaler un problème" subtitle="Décrivez le problème : le fournisseur et l'équipe sont prévenus">
        <div class="mx-auto max-w-3xl space-y-4">
            <Link :href="`/mes-commandes/${order.id}`" class="inline-flex items-center gap-1 text-xs font-semibold"><Icon name="back" :size="14" /> Commande {{ order.reference }}</Link>
            <form class="card space-y-6 p-5 sm:p-6" @submit.prevent="submit">
                <div><h1 class="text-xl font-extrabold">Signaler un problème</h1><p class="text-sm text-muted">{{ order.first_item }} · {{ fcfa(order.total) }} · {{ order.shop?.name }}</p></div>
                <fieldset>
                    <legend class="label">1. Que s'est-il passé ?</legend>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <label v-for="r in reasons" :key="r.value" class="flex cursor-pointer flex-col items-center gap-2 rounded-lg border-2 p-4 text-center text-sm font-semibold focus-within:ring-2 focus-within:ring-navy-100" :class="form.reason === r.value ? 'border-navy-600 bg-navy-50' : 'border-line'">
                            <input v-model="form.reason" type="radio" name="reason" :value="r.value" class="sr-only" /><Icon :name="r.icon" :size="28" class="text-navy-800" /> {{ r.label }}
                        </label>
                    </div>
                    <p v-if="form.errors.reason" class="error">{{ form.errors.reason }}</p>
                </fieldset>
                <div>
                    <label class="label" for="body">2. Expliquez en quelques mots</label>
                    <textarea id="body" v-model="form.body" rows="4" maxlength="2000" class="field" placeholder="Ex. : j'ai reçu 48 jeans sur 60, un carton était ouvert." required />
                    <p v-if="form.errors.body" class="error">{{ form.errors.body }}</p>
                </div>
                <div><p class="label">3. Ajoutez des photos (conseillé)</p><PhotoInput v-model="form.photos" :errors="form.errors" /></div>
                <button class="btn-gold w-full sm:w-auto" :disabled="form.processing"><Icon name="send" :size="16" /> Envoyer ma réclamation</button>
                <ol class="space-y-1.5 rounded-lg bg-navy-50 p-4 text-xs"><li>1. Le fournisseur est prévenu et donne sa réponse.</li><li>2. L'équipe DEAL TO DEAL étudie le dossier et tranche sous {{ deadlineHours }} heures.</li><li>3. Vous êtes remboursé si votre réclamation est fondée.</li></ol>
            </form>
        </div>
    </DashboardLayout>
</template>
