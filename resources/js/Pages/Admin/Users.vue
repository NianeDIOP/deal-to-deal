<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { formatDate } from '@/utils';

const props = defineProps({ users: Object, filters: Object, roles: Array, flaggedCount: Number });
const me = usePage().props.auth.user;
const q = ref(props.filters.q || '');
const load = (extra = {}) => router.get('/admin/utilisateurs', { role: props.filters.role || undefined, q: q.value || undefined, ...extra }, { preserveState: true });
const toggle = (user) => router.patch(`/admin/utilisateurs/${user.id}`, { is_active: !user.is_active }, { preserveScroll: true });
</script>

<template>
    <Head title="Utilisateurs" />
    <DashboardLayout title="Utilisateurs">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <button type="button" class="btn-sm btn" :class="!filters.role ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ role: undefined })">Tous</button>
            <button v-for="r in roles" :key="r.value" type="button" class="btn-sm btn" :class="filters.role === r.value ? 'bg-navy-900 text-white' : 'border border-line bg-white'" @click="load({ role: r.value })">{{ r.label }}</button>
            <button v-if="flaggedCount" type="button" class="btn-sm btn" :class="filters.signales ? 'bg-red-700 text-white' : 'border border-red-200 bg-white text-red-700'" @click="load({ signales: filters.signales ? undefined : 1 })"><Icon name="alert" :size="14" /> Tentatives de contact ({{ flaggedCount }})</button>
            <form class="ml-auto flex gap-2" @submit.prevent="load()">
                <input v-model="q" type="search" placeholder="Nom, e-mail, boutique" class="field py-1.5" />
                <button class="btn-primary btn-sm"><Icon name="search" :size="14" /></button>
            </form>
        </div>
        <div class="card overflow-x-auto">
            <table v-stack class="data-table">
                <thead><tr><th>Nom</th><th>Boutique / entreprise</th><th>Rôle</th><th>Téléphone</th><th>Ville</th><th>Inscrit le</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="u in users.data" :key="u.id" :class="!u.is_active && 'opacity-50'">
                        <td class="font-semibold"><span>{{ u.name }}<span class="block text-xs font-normal text-muted">{{ u.email }}</span>
                            <span v-if="u.masked_messages_count" class="mt-1 block text-xs font-semibold text-red-700">{{ u.masked_messages_count }} message{{ u.masked_messages_count > 1 ? 's' : '' }} avec coordonnées masquées</span></span></td>
                        <td>{{ u.company_name }}</td>
                        <td>{{ u.role_label }}</td>
                        <td class="whitespace-nowrap">{{ u.phone }}</td>
                        <td>{{ u.city }}</td>
                        <td class="whitespace-nowrap">{{ formatDate(u.created_at) }}</td>
                        <td class="text-right">
                            <button v-if="u.id !== me.id" type="button" class="btn-sm" :class="u.is_active ? 'btn-danger' : 'btn-primary'" @click="toggle(u)">{{ u.is_active ? 'Désactiver' : 'Réactiver' }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="users.links" />
    </DashboardLayout>
</template>
