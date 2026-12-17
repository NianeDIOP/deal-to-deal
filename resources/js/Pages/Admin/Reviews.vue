<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Stars from '@/Components/Stars.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate } from '@/utils';

defineProps({ reviews: Object, filter: String });
const tabs = [{ value: null, label: 'Tous' }, { value: 'negatifs', label: '1 et 2 étoiles' }, { value: 'masques', label: 'Masqués' }];
const toggle = (r) => router.patch(`/admin/avis/${r.id}`, { is_hidden: !r.is_hidden }, { preserveScroll: true });
</script>

<template>
    <Head title="Avis" />
    <DashboardLayout title="Avis des acheteurs">
        <div class="max-w-5xl space-y-4">
            <div class="flex flex-wrap gap-2">
                <Link v-for="t in tabs" :key="t.label" :href="t.value ? `/admin/avis?filtre=${t.value}` : '/admin/avis'" class="btn btn-sm" :class="filter === t.value ? 'bg-navy-900 text-white hover:text-white' : 'border border-line bg-white text-ink'">{{ t.label }}</Link>
            </div>
            <p class="text-sm text-muted">Masquez un avis injurieux, hors sujet ou faux. Un avis sévère mais sincère doit rester visible : c'est ce qui donne confiance.</p>
            <article v-for="r in reviews.data" :key="r.id" class="card space-y-2 p-5" :class="r.is_hidden && 'opacity-60'">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="flex flex-wrap items-center gap-3"><Stars :rating="r.rating" :size="17" :show-value="false" /> <strong class="text-sm">{{ r.author }}</strong></p>
                        <p class="mt-1 text-xs text-muted">{{ r.product_name }} · chez {{ r.shop_name }} · {{ r.order_reference }} · {{ formatDate(r.created_at) }}</p>
                    </div>
                    <button type="button" class="btn-sm" :class="r.is_hidden ? 'btn-outline' : 'btn-danger'" @click="toggle(r)">{{ r.is_hidden ? 'Afficher de nouveau' : 'Masquer' }}</button>
                </div>
                <p v-if="r.comment" class="whitespace-pre-line text-sm">{{ r.comment }}</p>
                <p v-if="r.reply" class="rounded-lg bg-navy-50 p-3 text-sm"><strong>Réponse du fournisseur :</strong> {{ r.reply }}</p>
            </article>
            <p v-if="!reviews.data.length" class="card p-10 text-center text-sm text-muted">Aucun avis dans cette liste.</p>
            <Pagination :links="reviews.links" />
        </div>
    </DashboardLayout>
</template>
