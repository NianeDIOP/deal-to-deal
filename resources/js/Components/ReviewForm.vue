<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Stars from './Stars.vue';

// Noter un article livré. De grandes étoiles et un mot simple : le texte est facultatif.
const props = defineProps({ orderId: { type: Number, required: true }, item: { type: Object, required: true } });

const words = ['Mauvais', 'Décevant', 'Correct', 'Bien', 'Excellent'];
const form = useForm({ item_id: props.item.id, rating: props.item.review?.rating || 0, comment: props.item.review?.comment || '' });
const hover = ref(0);
const shown = computed(() => hover.value || form.rating);
const editing = ref(!props.item.review);

function submit() {
    form.post(`/mes-commandes/${props.orderId}/avis`, { preserveScroll: true, onSuccess: () => (editing.value = false) });
}
</script>

<template>
    <div v-if="!editing && item.review" class="text-sm">
        <div class="flex flex-wrap items-center gap-3">
            <Stars :rating="item.review.rating" :size="18" :show-value="false" />
            <button v-if="!item.review.reply" type="button" class="text-xs font-semibold text-navy-600" @click="editing = true">Modifier mon avis</button>
        </div>
        <p v-if="item.review.comment" class="mt-1 whitespace-pre-line">{{ item.review.comment }}</p>
        <p v-if="item.review.reply" class="mt-2 rounded-lg bg-navy-50 p-3 text-xs"><strong>Réponse du fournisseur :</strong> {{ item.review.reply }}</p>
    </div>
    <form v-else class="space-y-3" @submit.prevent="submit">
        <fieldset>
            <legend class="sr-only">Note pour {{ item.product_name }}</legend>
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex" @mouseleave="hover = 0">
                    <label v-for="(word, i) in words" :key="word" class="cursor-pointer p-1" :title="word" @mouseenter="hover = i + 1">
                        <input v-model="form.rating" type="radio" :value="i + 1" class="peer sr-only" :aria-label="`${i + 1} sur 5 : ${word}`" />
                        <svg width="34" height="34" viewBox="0 0 24 24" class="rounded peer-focus-visible:ring-2 peer-focus-visible:ring-navy-600" :class="i < shown ? 'text-gold-500' : 'text-line'" fill="currentColor" aria-hidden="true"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2 2 9.3l6.9-1z" /></svg>
                    </label>
                </div>
                <span class="text-sm font-bold" aria-live="polite">{{ shown ? words[shown - 1] : 'Touchez une étoile' }}</span>
            </div>
        </fieldset>
        <p v-if="form.errors.rating" class="error">{{ form.errors.rating }}</p>
        <div v-if="form.rating" class="space-y-2">
            <textarea v-model="form.comment" rows="2" maxlength="1000" class="field" placeholder="Qualité, délai, emballage… (facultatif)" :aria-label="`Commentaire sur ${item.product_name}`" />
            <p v-if="form.errors.comment" class="error">{{ form.errors.comment }}</p>
            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="btn-gold btn-sm" :disabled="form.processing">Publier mon avis</button>
                <span class="text-[11px] text-muted">Votre nom n'est pas affiché.</span>
            </div>
        </div>
    </form>
</template>
