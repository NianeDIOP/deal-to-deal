<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import SectionTitle from '@/Components/SectionTitle.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa, formatDate } from '@/utils';

const props = defineProps({ settings: Object, categories: Array, providers: Array, methods: Array, httpsWarning: Boolean, history: Array, notifyUrls: Object, simulator: Boolean });

const emptyKeys = Object.fromEntries(props.providers.map((p) => [p.value, Object.fromEntries(p.keys.map((k) => [k.name, '']))]));
const form = useForm({ ...props.settings, keys: emptyKeys, current_password: '' });
const provider = computed(() => props.providers.find((p) => p.value === form.provider));
const codEnabled = computed(() => form.methods.includes('livraison'));

// Taux par catégorie : un champ vide suit la catégorie parente, puis le taux général.
const filled = (v) => v !== null && v !== '' && v !== undefined;
const pct = (v) => `${String(Math.round(Number(v) * 100) / 100).replace('.', ',')} %`;
const rootRate = (c) => (filled(form.category_commissions[c.id]) ? form.category_commissions[c.id] : form.commission_percent);
const inheritedLabel = (c, parent = null) => (parent ? `${pct(rootRate(parent))} comme ${parent.name}` : `${pct(form.commission_percent)}, taux général`);
const customCount = computed(() => Object.values(form.category_commissions).filter(filled).length);

const save = () => form.transform((data) => ({
    ...data,
    category_commissions: Object.fromEntries(Object.entries(data.category_commissions).map(([id, v]) => [id, filled(v) ? v : null])),
})).put('/admin/parametres/paiement', {
    preserveScroll: true,
    onSuccess: () => form.reset('current_password', 'keys'),
    onFinish: () => form.reset('current_password'),
});
</script>

<template>
    <Head title="Paramètres de paiement" />
    <DashboardLayout title="Paramètres de paiement">
        <form class="grid gap-6 xl:grid-cols-[1fr_340px]" @submit.prevent="save">
            <div class="space-y-6">
                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="wallet" color="emerald">Moyens proposés aux acheteurs</SectionTitle>
                        <p class="text-xs text-muted">Un moyen décoché disparaît de la page de commande et des devis.</p>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label v-for="m in methods" :key="m.value" class="flex cursor-pointer items-center gap-3 rounded-lg border p-3"
                            :class="form.methods.includes(m.value) ? 'border-navy-600 bg-navy-50' : 'border-line'">
                            <input v-model="form.methods" type="checkbox" :value="m.value" class="accent-navy-900" />
                            <span class="font-semibold">{{ m.label }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.methods" class="error">{{ form.errors.methods }}</p>
                    <div v-if="codEnabled" class="max-w-xs">
                        <label class="label" for="cod_max">Paiement à la livraison : plafond par commande (FCFA)</label>
                        <input id="cod_max" v-model.number="form.cod_max" type="number" min="0" step="1000" class="field" />
                        <p class="mt-1 text-xs text-muted">{{ form.cod_max ? `Au-delà de ${fcfa(form.cod_max)}, l'acheteur doit payer en ligne.` : '0 = sans plafond.' }}</p>
                        <p v-if="form.errors.cod_max" class="error">{{ form.errors.cod_max }}</p>
                    </div>
                </section>

                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="server" color="indigo">Agrégateur de paiement</SectionTitle>
                        <p class="text-xs text-muted">Le service qui encaisse Wave, Orange Money, Free Money et la carte. Les clés se trouvent dans votre espace marchand.</p>
                    </div>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <label v-for="p in providers" :key="p.value" class="flex cursor-pointer items-center gap-3 rounded-lg border p-3"
                            :class="form.provider === p.value ? 'border-navy-600 bg-navy-50' : 'border-line'">
                            <input v-model="form.provider" type="radio" :value="p.value" class="accent-navy-900" />
                            <span class="text-sm font-semibold">{{ p.label }}</span>
                        </label>
                    </div>

                    <div v-if="provider?.keys.length" class="grid gap-4 sm:grid-cols-2">
                        <div v-for="k in provider.keys" :key="k.name">
                            <label class="label" :for="`key-${k.name}`">{{ k.label }}</label>
                            <input :id="`key-${k.name}`" v-model="form.keys[provider.value][k.name]" type="password" class="field font-mono" autocomplete="off" spellcheck="false"
                                :placeholder="k.hint ? `Enregistrée (${k.hint})` : 'À saisir'" />
                            <p v-if="form.errors[`keys.${provider.value}.${k.name}`]" class="error">{{ form.errors[`keys.${provider.value}.${k.name}`] }}</p>
                        </div>
                        <p class="text-xs text-muted sm:col-span-2"><Icon name="shield" :size="13" class="mr-1 inline" />Les clés sont chiffrées et jamais réaffichées. Laissez un champ vide pour garder la clé enregistrée.</p>
                        <div class="rounded-lg bg-navy-50 p-3 text-xs sm:col-span-2">
                            <p class="font-semibold">Adresse de notification (IPN), à déclarer dans l'espace marchand si on vous la demande :</p>
                            <p class="mt-1 break-all font-mono">{{ notifyUrls[provider.value] }}</p>
                        </div>
                    </div>
                    <p v-else-if="simulator && form.mode === 'test'" class="rounded-lg bg-gold-100 p-3 text-xs text-navy-950">Essais : sans agrégateur, une page de simulation remplace la page de paiement. Elle n'existe jamais sur le site en ligne.</p>
                    <p v-else class="rounded-lg bg-navy-50 p-3 text-xs">Sans agrégateur, les commandes Wave, Orange Money, Free Money et carte sont enregistrées « en attente de paiement » et réglées à la main.</p>

                    <fieldset class="space-y-2">
                        <legend class="label">Mode</legend>
                        <div class="flex flex-wrap gap-2">
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2" :class="form.mode === 'test' ? 'border-navy-600 bg-navy-50' : 'border-line'">
                                <input v-model="form.mode" type="radio" value="test" class="accent-navy-900" /><span class="text-sm font-semibold">Test : aucun argent réel</span>
                            </label>
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2" :class="form.mode === 'live' ? 'border-red-600 bg-red-50' : 'border-line'">
                                <input v-model="form.mode" type="radio" value="live" class="accent-red-700" /><span class="text-sm font-semibold">Vrais paiements</span>
                            </label>
                        </div>
                        <p v-if="form.errors.mode" class="error">{{ form.errors.mode }}</p>
                        <p v-if="form.mode === 'live'" class="rounded-lg bg-red-50 p-3 text-xs text-red-800">Les acheteurs seront réellement débités. Utilisez les clés « production » de l'agrégateur.<template v-if="httpsWarning"> Le site n'est pas en https : l'agrégateur refusera de prévenir le site des paiements.</template></p>
                    </fieldset>
                </section>

                <section class="card space-y-4 p-5">
                    <SectionTitle icon="percent" color="amber">Frais et commission</SectionTitle>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="label" for="commission">Commission générale (%)</label>
                            <input id="commission" v-model.number="form.commission_percent" type="number" min="0" max="50" step="0.1" class="field" />
                            <p class="mt-1 text-xs text-muted">Sur la marchandise livrée, sauf catégorie avec son propre taux.</p>
                            <p v-if="form.errors.commission_percent" class="error">{{ form.errors.commission_percent }}</p>
                        </div>
                        <div>
                            <label class="label" for="delivery_fee">Frais de livraison (FCFA)</label>
                            <input id="delivery_fee" v-model.number="form.delivery_fee" type="number" min="0" step="100" class="field" />
                            <p class="mt-1 text-xs text-muted">Par commande.</p>
                            <p v-if="form.errors.delivery_fee" class="error">{{ form.errors.delivery_fee }}</p>
                        </div>
                        <div>
                            <label class="label" for="threshold">Livraison offerte dès (FCFA)</label>
                            <input id="threshold" v-model.number="form.free_delivery_threshold" type="number" min="0" step="1000" class="field" />
                            <p class="mt-1 text-xs text-muted">0 = jamais offerte.</p>
                            <p v-if="form.errors.free_delivery_threshold" class="error">{{ form.errors.free_delivery_threshold }}</p>
                        </div>
                    </div>
                    <details class="rounded-lg border border-line" :open="customCount > 0">
                        <summary class="cursor-pointer px-4 py-3 text-sm font-semibold">
                            Commission selon la catégorie
                            <span class="font-normal text-muted">· {{ customCount ? `${customCount} taux particulier${customCount > 1 ? 's' : ''}` : 'toutes au taux général' }}</span>
                        </summary>
                        <div class="space-y-4 border-t border-line p-4">
                            <p class="text-xs text-muted">Laissez vide pour garder le taux hérité : une sous-catégorie suit sa catégorie, une catégorie suit le taux général. Le taux de chaque article est figé quand la commande est passée.</p>
                            <div v-for="c in categories" :key="c.id" class="space-y-2">
                                <div class="flex flex-wrap items-center gap-3">
                                    <label class="min-w-36 flex-1 text-sm font-extrabold" :for="`cat-rate-${c.id}`">{{ c.name }}</label>
                                    <div class="flex items-center gap-2">
                                        <input :id="`cat-rate-${c.id}`" v-model="form.category_commissions[c.id]" type="number" min="0" max="50" step="0.1" class="field w-28" :placeholder="pct(form.commission_percent)" />
                                        <span class="text-sm text-muted">%</span>
                                    </div>
                                    <p class="w-full text-xs text-muted sm:w-48">{{ filled(form.category_commissions[c.id]) ? 'Taux particulier' : inheritedLabel(c) }}</p>
                                </div>
                                <p v-if="form.errors[`category_commissions.${c.id}`]" class="error">{{ form.errors[`category_commissions.${c.id}`] }}</p>
                                <div v-for="child in c.children" :key="child.id" class="flex flex-wrap items-center gap-3 pl-5">
                                    <label class="min-w-36 flex-1 text-sm" :for="`cat-rate-${child.id}`">{{ child.name }}</label>
                                    <div class="flex items-center gap-2">
                                        <input :id="`cat-rate-${child.id}`" v-model="form.category_commissions[child.id]" type="number" min="0" max="50" step="0.1" class="field w-28" :placeholder="pct(rootRate(c))" />
                                        <span class="text-sm text-muted">%</span>
                                    </div>
                                    <p class="w-full text-xs text-muted sm:w-48">{{ filled(form.category_commissions[child.id]) ? 'Taux particulier' : inheritedLabel(child, c) }}</p>
                                    <p v-if="form.errors[`category_commissions.${child.id}`]" class="error w-full">{{ form.errors[`category_commissions.${child.id}`] }}</p>
                                </div>
                            </div>
                            <p v-if="form.errors.category_commissions" class="error">{{ form.errors.category_commissions }}</p>
                        </div>
                    </details>
                    <p class="text-xs text-muted">Les nouveaux montants s'appliquent aux prochaines commandes, pas à celles déjà passées.</p>
                </section>

                <section class="card flex flex-wrap items-end gap-4 border-2 border-gold-500 p-5">
                    <div class="min-w-56 flex-1">
                        <label class="label" for="current_password">Votre mot de passe, pour confirmer</label>
                        <input id="current_password" v-model="form.current_password" type="password" class="field" autocomplete="current-password" required />
                        <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
                    </div>
                    <button class="btn-primary" :disabled="form.processing"><Icon name="check" /> Enregistrer</button>
                </section>
            </div>

            <aside class="card h-fit p-5">
                <SectionTitle icon="clock" color="slate">Historique</SectionTitle>
                <p class="text-xs text-muted">Chaque changement est envoyé par e-mail aux super administrateurs.</p>
                <ol class="mt-3 space-y-3">
                    <li v-for="h in history" :key="h.id" class="border-t border-line pt-3 text-xs">
                        <p class="font-semibold">{{ h.summary }}</p>
                        <p class="text-muted">{{ h.by }} · {{ formatDate(h.at, true) }}</p>
                    </li>
                    <li v-if="!history.length" class="border-t border-line pt-3 text-xs text-muted">Aucun changement pour l'instant : les valeurs par défaut s'appliquent.</li>
                </ol>
            </aside>
        </form>
    </DashboardLayout>
</template>
