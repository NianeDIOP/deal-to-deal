<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({ product: Object, categories: Array });
const editing = computed(() => !!props.product);

const form = useForm({
    _method: props.product ? 'put' : 'post',
    name: props.product?.name || '',
    category_id: props.product?.category_id || '',
    description: props.product?.description || '',
    unit: props.product?.unit || 'pièce',
    price: props.product?.price || '',
    min_quantity: props.product?.min_quantity || 1,
    stock: props.product?.stock ?? 0,
    image: null,
    price_tiers: props.product?.price_tiers ? props.product.price_tiers.map((t) => ({ ...t })) : [],
});

const units = ['pièce', 'paire', 'lot', 'carton', 'rouleau', 'ensemble', 'douzaine', 'kg', 'sac'];

function submit() {
    // Les fichiers passent en multipart : on envoie donc toujours en POST avec _method.
    const url = editing.value ? `/fournisseur/produits/${props.product.id}` : '/fournisseur/produits';
    form.post(url, { forceFormData: true });
}
function addTier() {
    const last = form.price_tiers[form.price_tiers.length - 1];
    form.price_tiers.push({ min_quantity: last ? last.min_quantity * 2 : Math.max(2, form.min_quantity * 5), unit_price: '' });
}
</script>

<template>
    <Head :title="editing ? 'Modifier le produit' : 'Ajouter un produit'" />
    <DashboardLayout :title="editing ? 'Modifier le produit' : 'Ajouter un produit'">
        <template #actions><Link href="/fournisseur/produits" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Retour</Link></template>

        <form class="grid max-w-6xl gap-6 lg:grid-cols-[1fr_320px]" @submit.prevent="submit">
            <div class="space-y-6">
                <section class="card space-y-4 p-5">
                    <p class="font-extrabold">Informations</p>
                    <div>
                        <label class="label" for="name">Nom du produit</label>
                        <input id="name" v-model="form.name" class="field" placeholder="Ex. : T-shirt coton 180 g, col rond, S à XXL" required />
                        <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="category_id">Catégorie</label>
                            <select id="category_id" v-model="form.category_id" class="field" required>
                                <option value="" disabled>Choisir…</option>
                                <optgroup v-for="c in categories" :key="c.id" :label="c.name">
                                    <option :value="c.id">{{ c.name }} (général)</option>
                                    <option v-for="child in c.children" :key="child.id" :value="child.id">{{ child.name }}</option>
                                </optgroup>
                            </select>
                            <p v-if="form.errors.category_id" class="error">{{ form.errors.category_id }}</p>
                        </div>
                        <div>
                            <label class="label" for="unit">Unité de vente</label>
                            <select id="unit" v-model="form.unit" class="field">
                                <option v-for="u in units" :key="u" :value="u">{{ u }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="label" for="description">Description</label>
                        <textarea id="description" v-model="form.description" rows="5" class="field" placeholder="Matière, tailles, coloris, conditionnement…" />
                        <p v-if="form.errors.description" class="error">{{ form.errors.description }}</p>
                    </div>
                </section>

                <section class="card space-y-4 p-5">
                    <p class="font-extrabold">Prix et stock</p>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="label" for="price">Prix unitaire de base (FCFA)</label>
                            <input id="price" v-model.number="form.price" type="number" min="1" class="field" required />
                            <p v-if="form.errors.price" class="error">{{ form.errors.price }}</p>
                        </div>
                        <div>
                            <label class="label" for="min_quantity">Commande minimum</label>
                            <input id="min_quantity" v-model.number="form.min_quantity" type="number" min="1" class="field" required />
                            <p v-if="form.errors.min_quantity" class="error">{{ form.errors.min_quantity }}</p>
                        </div>
                        <div>
                            <label class="label" for="stock">Stock disponible</label>
                            <input id="stock" v-model.number="form.stock" type="number" min="0" class="field" required />
                            <p v-if="form.errors.stock" class="error">{{ form.errors.stock }}</p>
                        </div>
                    </div>

                    <div>
                        <p class="label">Prix dégressifs (facultatif)</p>
                        <p class="mb-2 text-xs text-muted">Exemple : dès 50 pièces, 1 500 FCFA la pièce.</p>
                        <div v-for="(tier, i) in form.price_tiers" :key="i" class="mb-2 flex flex-wrap items-center gap-2">
                            <span class="text-xs">Dès</span>
                            <input v-model.number="tier.min_quantity" type="number" min="2" class="field w-28" aria-label="Quantité du palier" required />
                            <span class="text-xs">{{ form.unit }}, prix unitaire</span>
                            <input v-model.number="tier.unit_price" type="number" min="1" class="field w-32" aria-label="Prix du palier" required />
                            <span class="text-xs">FCFA</span>
                            <button type="button" class="btn-danger btn-sm" aria-label="Retirer ce palier" @click="form.price_tiers.splice(i, 1)"><Icon name="trash" :size="14" /></button>
                            <p v-if="form.errors[`price_tiers.${i}.min_quantity`] || form.errors[`price_tiers.${i}.unit_price`]" class="error w-full">
                                {{ form.errors[`price_tiers.${i}.min_quantity`] || form.errors[`price_tiers.${i}.unit_price`] }}
                            </p>
                        </div>
                        <button v-if="form.price_tiers.length < 5" type="button" class="btn-outline btn-sm" @click="addTier"><Icon name="plus" :size="14" /> Ajouter un palier</button>
                    </div>
                </section>
            </div>

            <aside class="space-y-4">
                <section class="card space-y-3 p-5">
                    <p class="font-extrabold">Photo</p>
                    <ProductImage :src="product?.image_url" class="aspect-square w-full" />
                    <input type="file" accept="image/*" class="block w-full text-xs" @input="form.image = $event.target.files[0]" />
                    <p v-if="form.errors.image" class="error">{{ form.errors.image }}</p>
                    <p class="text-xs text-muted">JPG ou PNG, 4 Mo au plus.</p>
                </section>
                <section class="card space-y-3 p-5">
                    <div v-if="product" class="flex items-center justify-between text-sm"><span class="text-muted">Statut</span><StatusBadge :status="product.status" :label="product.status_label" /></div>
                    <p class="text-xs text-muted">{{ editing ? 'Les modifications sont visibles tout de suite si le produit est déjà publié.' : 'Le produit sera vérifié par l\'équipe DEAL TO DEAL avant d\'apparaître dans le catalogue.' }}</p>
                    <button type="submit" class="btn-primary w-full" :disabled="form.processing">{{ editing ? 'Enregistrer' : 'Envoyer en validation' }}</button>
                    <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="w-full" />
                </section>
            </aside>
        </form>
    </DashboardLayout>
</template>
