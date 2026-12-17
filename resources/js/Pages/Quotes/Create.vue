<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ProductImage from '@/Components/ProductImage.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

const props = defineProps({ product: Object, defaults: Object, categories: Array, units: Array, fee: Number, openDays: Number });

const form = useForm({
    title: props.defaults.title || '',
    details: '',
    category_id: props.product?.category_id || '',
    product_id: props.product?.id || null,
    quantity: props.defaults.quantity || '',
    unit: props.units.includes(props.defaults.unit) ? props.defaults.unit : 'pièce',
    target_price: '',
    delivery_city: props.defaults.delivery_city || '',
    needed_by: '',
});
const today = new Date().toISOString().slice(0, 10);

function submit() {
    form.transform((data) => ({
        ...data,
        category_id: data.category_id || null,
        target_price: data.target_price || null,
        needed_by: data.needed_by || null,
    })).post('/demandes-de-devis');
}
</script>

<template>
    <Head title="Demander un devis" />
    <ShopLayout>
        <div class="mx-auto max-w-5xl px-4">
            <nav class="mb-3 text-xs text-muted"><Link href="/demandes-de-devis">Mes demandes de devis</Link> › Nouvelle demande</nav>
            <div class="grid gap-6 lg:grid-cols-[1fr_300px]">
                <form class="card space-y-5 p-5 sm:p-6" @submit.prevent="submit">
                    <div>
                        <h1 class="text-xl font-extrabold">Demander un devis</h1>
                        <p class="text-sm text-muted">Décrivez ce que vous cherchez. Les fournisseurs vérifiés vous répondent avec leur prix et leur délai.</p>
                    </div>

                    <div v-if="product" class="flex items-center gap-3 rounded-lg bg-navy-50 p-3">
                        <ProductImage :src="product.image_url" :icon="product.icon" class="h-12 w-12 shrink-0" />
                        <div class="min-w-0 flex-1"><p class="text-xs text-muted">À propos de</p><Link :href="`/produits/${product.slug}`" class="block truncate text-sm font-bold">{{ product.name }}</Link></div>
                    </div>

                    <div>
                        <label class="label" for="title">Que cherchez-vous ?</label>
                        <input id="title" v-model="form.title" class="field" placeholder="Ex. : 200 polos bleu marine taille XL" required />
                        <p v-if="form.errors.title" class="error">{{ form.errors.title }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="label" for="quantity">Quantité</label>
                            <input id="quantity" v-model.number="form.quantity" type="number" min="1" class="field" required />
                            <p v-if="form.errors.quantity" class="error">{{ form.errors.quantity }}</p>
                        </div>
                        <div>
                            <label class="label" for="unit">Unité</label>
                            <select id="unit" v-model="form.unit" class="field"><option v-for="u in units" :key="u" :value="u">{{ u }}</option></select>
                        </div>
                        <div>
                            <label class="label" for="target_price">Budget par unité (facultatif)</label>
                            <input id="target_price" v-model.number="form.target_price" type="number" min="1" class="field" placeholder="FCFA" />
                            <p v-if="form.errors.target_price" class="error">{{ form.errors.target_price }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="label" for="details">Détails (facultatif)</label>
                        <textarea id="details" v-model="form.details" rows="4" class="field" placeholder="Tailles, couleurs, logo, emballage…" />
                        <p class="mt-1 text-xs text-muted">N'indiquez pas votre téléphone : les échanges passent par DEAL TO DEAL.</p>
                        <p v-if="form.errors.details" class="error">{{ form.errors.details }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div v-if="!product">
                            <label class="label" for="category_id">Catégorie (facultatif)</label>
                            <select id="category_id" v-model="form.category_id" class="field">
                                <option value="">Je ne sais pas</option>
                                <optgroup v-for="c in categories" :key="c.id" :label="c.name">
                                    <option :value="c.id">{{ c.name }} (général)</option>
                                    <option v-for="child in c.children" :key="child.id" :value="child.id">{{ child.name }}</option>
                                </optgroup>
                            </select>
                        </div>
                        <div>
                            <label class="label" for="delivery_city">Ville de livraison</label>
                            <input id="delivery_city" v-model="form.delivery_city" class="field" required />
                            <p v-if="form.errors.delivery_city" class="error">{{ form.errors.delivery_city }}</p>
                        </div>
                        <div>
                            <label class="label" for="needed_by">Pour quand ? (facultatif)</label>
                            <input id="needed_by" v-model="form.needed_by" type="date" :min="today" class="field" />
                            <p v-if="form.errors.needed_by" class="error">{{ form.errors.needed_by }}</p>
                        </div>
                    </div>
                    <button type="submit" class="btn-gold w-full sm:w-auto" :disabled="form.processing"><Icon name="send" :size="16" /> Envoyer aux fournisseurs</button>
                </form>

                <aside class="space-y-4">
                    <div class="card p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Prix du service</p>
                        <p class="mt-1 text-2xl font-extrabold text-navy-900">{{ fee ? fcfa(fee) : 'Gratuit' }}</p>
                    </div>
                    <ol class="card space-y-3 p-5 text-sm">
                        <li v-for="(step, i) in ['Vous publiez votre besoin.', `Les fournisseurs vérifiés ont ${openDays} jours pour répondre.`, 'Vous comparez les prix et les délais.', 'Vous acceptez le meilleur devis : la commande est créée.']" :key="i" class="flex gap-3">
                            <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-navy-900 text-xs font-bold text-white">{{ i + 1 }}</span>{{ step }}
                        </li>
                    </ol>
                    <p class="flex gap-2 rounded-lg bg-emerald-50 p-3 text-xs text-emerald-800"><Icon name="shield" :size="16" class="shrink-0" /> Votre besoin et votre ville sont visibles sur le site. Votre nom et votre téléphone ne le sont jamais.</p>
                </aside>
            </div>
        </div>
    </ShopLayout>
</template>
