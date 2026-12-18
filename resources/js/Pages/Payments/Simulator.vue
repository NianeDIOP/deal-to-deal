<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

const props = defineProps({ payment: Object });
const form = useForm({ result: '' });
const send = (result) => {
    form.result = result;
    form.post(`/paiement/${props.payment.reference}/simulateur`);
};
</script>

<template>
    <Head title="Simulateur de paiement" />
    <ShopLayout>
        <div class="mx-auto max-w-lg space-y-4 px-4">
            <p class="rounded-lg bg-gold-100 p-3 text-xs text-navy-950"><Icon name="alert" :size="14" class="mr-1 inline" />Page d'essai : elle remplace la page de PayDunya ou PayTech tant qu'aucun agrégateur n'est branché. Aucun argent ne circule.</p>
            <section class="card space-y-4 p-6">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">Paiement {{ payment.reference }}</p>
                    <p class="mt-1 text-3xl font-extrabold text-navy-900">{{ fcfa(payment.amount) }}</p>
                </div>
                <ul class="divide-y divide-line border-y border-line text-sm">
                    <li v-for="o in payment.orders" :key="o.reference" class="flex justify-between gap-3 py-2"><span><span class="font-semibold">{{ o.reference }}</span> · {{ o.shop }}</span><span class="shrink-0">{{ fcfa(o.total) }}</span></li>
                </ul>
                <p v-if="payment.status === 'paye'" class="font-semibold text-emerald-700">Ce paiement est déjà réglé.</p>
                <div v-else class="grid gap-2 sm:grid-cols-2">
                    <button type="button" class="btn-gold" :disabled="form.processing" @click="send('paye')"><Icon name="check" /> Simuler un paiement réussi</button>
                    <button type="button" class="btn-outline" :disabled="form.processing" @click="send('annule')">Simuler un abandon</button>
                </div>
            </section>
        </div>
    </ShopLayout>
</template>
