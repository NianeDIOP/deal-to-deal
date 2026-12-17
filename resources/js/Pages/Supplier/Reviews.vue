<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import Stars from '@/Components/Stars.vue';
import RatingSummary from '@/Components/RatingSummary.vue';
import Pagination from '@/Components/Pagination.vue';
import Icon from '@/Components/Icon.vue';
import { formatDate, formatNumber, plural } from '@/utils';

defineProps({ reviews: Object, summary: Object, distribution: Array, filter: String, unansweredCount: Number });

const openId = ref(null);
const form = useForm({ reply: '' });
function open(review) {
    openId.value = review.id;
    form.reset();
    form.clearErrors();
}
function reply(review) {
    form.post(`/fournisseur/avis/${review.id}/reponse`, { preserveScroll: true, onSuccess: () => (openId.value = null) });
}
</script>

<template>
    <Head title="Avis clients" />
    <DashboardLayout title="Avis clients">
        <div class="max-w-5xl space-y-4">
            <div v-if="summary.reviews_count" class="card p-5"><RatingSummary :rating="summary.rating" :count="summary.reviews_count" :distribution="distribution" /></div>

            <div class="flex flex-wrap gap-2">
                <Link href="/fournisseur/avis" class="btn btn-sm" :class="filter === 'tous' ? 'bg-navy-900 text-white hover:text-white' : 'border border-line bg-white text-ink'">Tous</Link>
                <Link href="/fournisseur/avis?filtre=sans-reponse" class="btn btn-sm" :class="filter === 'sans-reponse' ? 'bg-navy-900 text-white hover:text-white' : 'border border-line bg-white text-ink'">Sans réponse ({{ unansweredCount }})</Link>
            </div>

            <article v-for="r in reviews.data" :key="r.id" class="card space-y-2 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="flex flex-wrap items-center gap-3"><Stars :rating="r.rating" :size="17" :show-value="false" /> <strong class="text-sm">Client {{ r.author }}</strong></p>
                    <p class="text-xs text-muted">{{ formatDate(r.created_at) }}</p>
                </div>
                <p class="text-xs text-muted">{{ r.product_name }} · {{ formatNumber(r.quantity) }} {{ plural(r.unit) }}</p>
                <p v-if="r.comment" class="whitespace-pre-line text-sm">{{ r.comment }}</p>
                <p v-else class="text-sm italic text-muted">Note sans commentaire.</p>
                <p v-if="r.reply" class="rounded-lg bg-navy-50 p-3 text-sm"><strong>Votre réponse :</strong> {{ r.reply }}</p>
                <form v-else-if="openId === r.id" class="space-y-2" @submit.prevent="reply(r)">
                    <textarea v-model="form.reply" rows="3" maxlength="1000" class="field" placeholder="Remerciez le client ou expliquez ce que vous avez corrigé." aria-label="Votre réponse" required />
                    <p v-if="form.errors.reply" class="error">{{ form.errors.reply }}</p>
                    <div class="flex flex-wrap items-center gap-2"><button class="btn-gold btn-sm" :disabled="form.processing">Publier la réponse</button><button type="button" class="btn btn-sm text-muted" @click="openId = null">Annuler</button><span class="text-[11px] text-muted">Visible par tous. Une seule réponse, non modifiable.</span></div>
                </form>
                <button v-else type="button" class="btn-outline btn-sm" @click="open(r)"><Icon name="message" :size="14" /> Répondre</button>
            </article>
            <p v-if="!reviews.data.length" class="card p-10 text-center text-sm text-muted">{{ filter === 'sans-reponse' ? 'Vous avez répondu à tous les avis.' : 'Pas encore d\'avis. Vos clients pourront en laisser un après chaque livraison.' }}</p>
            <Pagination :links="reviews.links" />
        </div>
    </DashboardLayout>
</template>
