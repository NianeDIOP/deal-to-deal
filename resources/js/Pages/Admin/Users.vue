<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { formatDate } from '@/utils';

const props = defineProps({ users: Object, filters: Object, roles: Array, flaggedCount: Number, canCreate: Boolean, activation: Object });
const me = usePage().props.auth.user;
const q = ref(props.filters.q || '');
const load = (extra = {}) => router.get('/admin/utilisateurs', { role: props.filters.role || undefined, q: q.value || undefined, ...extra }, { preserveState: true });
const toggle = (user) => router.patch(`/admin/utilisateurs/${user.id}`, { is_active: !user.is_active }, { preserveScroll: true });
const newLink = (user) => router.post(`/admin/utilisateurs/${user.id}/lien`, {}, { preserveScroll: true });

// Création d'un compte par le super administrateur
const creating = ref(false);
const form = useForm({
    role: 'fournisseur', name: '', email: '', phone: '', company_name: '', city: 'Dakar',
    shop_name: '', shop_ninea: '', shop_official: false, is_super_admin: false, current_password: '',
});
const create = () => form.post('/admin/utilisateurs', {
    preserveScroll: true,
    onSuccess: () => { form.reset(); creating.value = false; },
    onFinish: () => form.reset('current_password'),
});
const copied = ref(false);
const copy = async (text) => {
    try { await navigator.clipboard.writeText(text); copied.value = true; setTimeout(() => { copied.value = false; }, 2000); } catch { /* copie manuelle */ }
};
</script>

<template>
    <Head title="Utilisateurs" />
    <DashboardLayout title="Utilisateurs">
        <section v-if="activation" class="card mb-4 space-y-2 border-emerald-300 bg-emerald-50 p-4">
            <p class="flex items-center gap-2 font-extrabold text-emerald-900"><Icon name="key" :size="16" /> Lien pour {{ activation.name }}</p>
            <p class="text-sm">Envoyez ce lien à la personne, par WhatsApp par exemple. Elle y choisit son mot de passe, puis se connecte avec <b>{{ activation.login }}</b>. Le lien est valable {{ activation.minutes }} minutes ; passé ce délai, créez-en un nouveau avec le bouton « Lien » de la liste.</p>
            <div class="flex flex-wrap gap-2">
                <input :value="activation.url" readonly class="field min-w-0 flex-1 bg-white font-mono text-xs" @focus="$event.target.select()" />
                <button type="button" class="btn-primary btn-sm" @click="copy(activation.url)"><Icon name="copy" :size="14" /> {{ copied ? 'Copié' : 'Copier' }}</button>
            </div>
        </section>

        <div class="mb-4 flex flex-wrap items-center gap-2">
            <button type="button" class="btn-sm btn" :class="!filters.role ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ role: undefined })">Tous</button>
            <button v-for="r in roles" :key="r.value" type="button" class="btn-sm btn" :class="filters.role === r.value ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ role: r.value })">{{ r.label }}</button>
            <button v-if="flaggedCount" type="button" class="btn-sm btn" :class="filters.signales ? 'bg-red-700 text-white' : 'border border-red-200 bg-white text-red-700'" @click="load({ signales: filters.signales ? undefined : 1 })"><Icon name="alert" :size="14" /> Tentatives de contact ({{ flaggedCount }})</button>
            <form class="ml-auto flex gap-2" @submit.prevent="load()">
                <input v-model="q" type="search" placeholder="Nom, e-mail, téléphone, boutique" class="field py-1.5" />
                <button class="btn-primary btn-sm" aria-label="Rechercher"><Icon name="search" :size="14" /></button>
            </form>
            <button v-if="canCreate" type="button" class="btn-gold btn-sm" @click="creating = !creating"><Icon name="plus" :size="14" /> Créer un compte</button>
        </div>

        <form v-if="creating" class="card mb-4 space-y-4 p-5" autocomplete="off" @submit.prevent="create">
            <div>
                <h2 class="text-base font-extrabold">Nouveau compte</h2>
                <p class="text-xs text-muted">Vous ne choisissez pas le mot de passe : le site vous donne un lien à envoyer à la personne, qui choisit le sien. Chaque compte a sa propre adresse e-mail et son propre numéro.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <label v-for="r in roles" :key="r.value" class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm font-bold" :class="form.role === r.value ? 'border-navy-600 bg-navy-50' : 'border-line'">
                    <input v-model="form.role" type="radio" :value="r.value" class="accent-navy-900" /> {{ r.label }}
                </label>
            </div>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div><label class="label" for="u_name">Nom complet</label><input id="u_name" v-model="form.name" autocomplete="off" class="field" required /><p v-if="form.errors.name" class="error">{{ form.errors.name }}</p></div>
                <div><label class="label" for="u_email">E-mail</label><input id="u_email" v-model="form.email" autocomplete="off" type="email" class="field" required /><p v-if="form.errors.email" class="error">{{ form.errors.email }}</p></div>
                <div><label class="label" for="u_phone">Téléphone (sert à se connecter)</label><input id="u_phone" v-model="form.phone" autocomplete="off" type="tel" class="field" placeholder="77 123 45 67" required /><p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p></div>
                <div><label class="label" for="u_company">Entreprise</label><input id="u_company" v-model="form.company_name" autocomplete="off" class="field" :placeholder="form.role === 'admin' ? 'DEAL TO DEAL' : ''" /></div>
                <div><label class="label" for="u_city">Ville</label><input id="u_city" v-model="form.city" class="field" required /><p v-if="form.errors.city" class="error">{{ form.errors.city }}</p></div>
            </div>
            <div v-if="form.role === 'fournisseur'" class="grid gap-4 rounded-lg bg-[#F7F8FA] p-4 sm:grid-cols-2 lg:grid-cols-3">
                <div><label class="label" for="u_shop">Nom de la boutique</label><input id="u_shop" v-model="form.shop_name" autocomplete="off" class="field" placeholder="DEAL TO DEAL Officiel" /><p v-if="form.errors.shop_name" class="error">{{ form.errors.shop_name }}</p></div>
                <div><label class="label" for="u_ninea">NINEA (facultatif)</label><input id="u_ninea" v-model="form.shop_ninea" autocomplete="off" class="field" /></div>
                <label class="flex items-start gap-2 self-end text-sm"><input v-model="form.shop_official" type="checkbox" class="mt-0.5 accent-navy-900" /><span><b>Boutique officielle DEAL TO DEAL</b><br /><span class="text-xs text-muted">Badge « Officiel », première de la liste des fournisseurs.</span></span></label>
                <p class="text-xs text-muted sm:col-span-3">La boutique est validée d'office. Le fournisseur complète ensuite sa présentation, son logo et ses produits depuis son espace.</p>
            </div>
            <label v-if="form.role === 'admin'" class="flex items-center gap-2 text-sm"><input v-model="form.is_super_admin" type="checkbox" class="accent-navy-900" /> Super administrateur (règle tout le site)</label>
            <div class="flex flex-wrap items-end gap-3 border-t border-line pt-4">
                <div class="min-w-[220px] flex-1">
                    <label class="label" for="u_password">Votre mot de passe, pour confirmer</label>
                    <input id="u_password" v-model="form.current_password" type="password" autocomplete="current-password" class="field" required />
                    <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
                </div>
                <button type="button" class="btn-outline" @click="creating = false">Annuler</button>
                <button class="btn-primary" :disabled="form.processing">Créer le compte</button>
            </div>
        </form>

        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Nom</th><th>Boutique / entreprise</th><th>Rôle</th><th>Téléphone</th><th>Ville</th><th>Inscrit le</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="u in users.data" :key="u.id" :class="!u.is_active && 'opacity-50'">
                        <td class="font-semibold"><span>{{ u.name }}<span class="block text-xs font-normal text-muted">{{ u.email }}</span>
                            <span v-if="u.masked_messages_count" class="mt-1 block text-xs font-semibold text-red-700">{{ u.masked_messages_count }} message{{ u.masked_messages_count > 1 ? 's' : '' }} avec coordonnées masquées</span></span></td>
                        <td>
                            <span>{{ u.shop?.name || u.company_name }}
                                <span v-if="u.shop?.is_official" class="ml-1 rounded bg-gold-500 px-1.5 py-0.5 text-[10px] font-extrabold uppercase text-navy-950">Officiel</span>
                                <span v-if="u.shop" class="block text-xs text-muted">Boutique {{ u.shop.status.toLowerCase() }}</span>
                            </span>
                        </td>
                        <td class="whitespace-nowrap">{{ u.role_label }}<span v-if="u.is_super_admin" class="block text-xs font-bold text-navy-700">Super administrateur</span></td>
                        <td class="whitespace-nowrap">{{ u.phone }}</td>
                        <td>{{ u.city }}</td>
                        <td class="whitespace-nowrap">{{ formatDate(u.created_at) }}</td>
                        <td class="whitespace-nowrap text-right">
                            <button v-if="canCreate && u.id !== me.id" type="button" class="btn-outline btn-sm mr-1" title="Nouveau lien pour choisir le mot de passe" @click="newLink(u)"><Icon name="key" :size="14" /> Lien</button>
                            <button v-if="u.id !== me.id && (!u.is_super_admin || me.is_super_admin)" type="button" class="btn-sm" :class="u.is_active ? 'btn-danger' : 'btn-primary'" @click="toggle(u)">{{ u.is_active ? 'Désactiver' : 'Réactiver' }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="users.links" />
    </DashboardLayout>
</template>
