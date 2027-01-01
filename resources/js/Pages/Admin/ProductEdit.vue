<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import PhotoManager from '@/Components/PhotoManager.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import { fcfa } from '@/utils';

// L'équipe corrige la fiche (nom, catégorie, description, photos) et les offres de chaque fournisseur (prix, paliers, stock…).
const props = defineProps({ product: Object, offers: Array, categories: Array, offerStatuses: Array });
const units = ['pièce', 'paire', 'lot', 'carton', 'rouleau', 'ensemble', 'douzaine', 'kg', 'sac'];
const today = new Date().toISOString().slice(0, 10);

const sheet = useForm({
    _method: 'put',
    name: props.product.name,
    category_id: props.product.category_id,
    unit: props.product.unit,
    description: props.product.description || '',
    photos: [],
    keep: props.product.photos.map((p) => p.path),
    photos_sent: 1,
});
const photoBox = ref(null);
const setStatus = (status) => router.patch(`/admin/produits/${props.product.id}`, { status }, { preserveScroll: true });
function saveSheet() {
    sheet.post(`/admin/produits/${props.product.id}/fiche`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            sheet.photos = [];
            sheet.keep = props.product.photos.map((p) => p.path);
            photoBox.value?.reset();
        },
    });
}

// Un formulaire par offre.
const offerForms = Object.fromEntries(props.offers.map((o) => [o.id, useForm({
    price: o.price, min_quantity: o.min_quantity, stock: o.stock, delivery_days: o.delivery_days, status: o.status,
    promo_percent: o.promo_percent || '', promo_ends_at: o.promo_ends_at || '',
    price_tiers: o.price_tiers.map((t) => ({ ...t })),
})]));
const open = ref(props.offers.length === 1 ? props.offers[0].id : null);
function saveOffer(o) {
    offerForms[o.id].transform((d) => ({ ...d, promo_percent: d.promo_percent || null, promo_ends_at: d.promo_ends_at || null }))
        .put(`/admin/offres/${o.id}`, { preserveScroll: true });
}
function addTier(f) {
    const last = f.price_tiers[f.price_tiers.length - 1];
    f.price_tiers.push({ min_quantity: last ? last.min_quantity * 2 : Math.max(2, f.min_quantity * 5), unit_price: '' });
}
const tierError = (f, i) => f.errors[`price_tiers.${i}.min_quantity`] || f.errors[`price_tiers.${i}.unit_price`];
</script>

<template>
    <Head :title="`Modifier : ${product.name}`" />
    <DashboardLayout title="Modifier un produit">
        <template #actions><Link href="/admin/produits" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Retour</Link></template>

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <StatusBadge :status="product.status" :label="product.status_label" />
            <span class="text-sm text-muted">Fiche créée par <strong class="text-ink">{{ product.shop || 'DEAL TO DEAL' }}</strong></span>
            <a :href="`/produits/${product.slug}`" target="_blank" class="text-sm font-semibold text-navy-600 hover:underline">Voir la fiche publique ↗</a>
            <div class="ml-auto flex gap-2">
                <button v-if="product.status !== 'publie'" type="button" class="btn-primary btn-sm" @click="setStatus('publie')">Publier</button>
                <button v-if="product.status !== 'refuse'" type="button" class="btn-danger btn-sm" @click="setStatus('refuse')">Refuser</button>
            </div>
        </div>

        <form class="grid max-w-6xl gap-6 lg:grid-cols-[1fr_320px]" @submit.prevent="saveSheet">
            <section class="card space-y-4 p-5">
                <p class="font-extrabold">Fiche produit</p>
                <div>
                    <label class="label" for="name">Nom du produit</label>
                    <input id="name" v-model="sheet.name" class="field" required />
                    <p v-if="sheet.errors.name" class="error">{{ sheet.errors.name }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="category_id">Catégorie</label>
                        <select id="category_id" v-model="sheet.category_id" class="field" required>
                            <optgroup v-for="c in categories" :key="c.id" :label="c.name">
                                <option :value="c.id">{{ c.name }} (général)</option>
                                <option v-for="child in c.children" :key="child.id" :value="child.id">{{ child.name }}</option>
                            </optgroup>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="unit">Unité de vente</label>
                        <select id="unit" v-model="sheet.unit" class="field">
                            <option v-for="u in [...new Set([sheet.unit, ...units])]" :key="u" :value="u">{{ u }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label" for="description">Description</label>
                    <textarea id="description" v-model="sheet.description" rows="6" class="field" />
                    <p v-if="sheet.errors.description" class="error">{{ sheet.errors.description }}</p>
                </div>
                <button class="btn-primary" :disabled="sheet.processing">Enregistrer la fiche</button>
                <p class="text-xs text-muted">La fiche est commune à tous les fournisseurs qui vendent ce produit. La modification est notée dans le journal.</p>
            </section>
            <aside class="card h-fit p-5">
                <PhotoManager ref="photoBox" :form="sheet" :photos="product.photos" :icon="product.category?.icon" :title="sheet.name" />
                <button class="btn-outline btn-sm mt-3 w-full justify-center" :disabled="sheet.processing">Enregistrer les photos</button>
            </aside>
        </form>

        <section class="mt-8 max-w-6xl">
            <p class="mb-1 font-extrabold">Offres des fournisseurs ({{ offers.length }})</p>
            <p class="mb-3 text-sm text-muted">Chaque fournisseur fixe son prix. Si vous le modifiez, il est prévenu par e-mail et la modification est notée dans le journal.</p>
            <p v-if="!offers.length" class="card p-5 text-sm text-muted">Aucune offre sur ce produit.</p>
            <div v-for="o in offers" :key="o.id" class="card mb-3 overflow-hidden">
                <button type="button" class="flex w-full flex-wrap items-center gap-3 p-4 text-left hover:bg-[#FAFBFD]" @click="open = open === o.id ? null : o.id">
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold">{{ o.shop.name }}</span>
                        <span class="text-xs text-muted">{{ fcfa(o.price) }} · min. {{ o.min_quantity }} · stock {{ o.stock }} · {{ o.sold_count }} vendus</span>
                    </span>
                    <StatusBadge :status="o.status" :label="o.status_label" />
                    <span class="text-sm font-semibold text-navy-600">{{ open === o.id ? 'Fermer' : 'Modifier' }}</span>
                </button>
                <form v-if="open === o.id" class="space-y-4 border-t border-line p-4" @submit.prevent="saveOffer(o)">
                    <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
                        <div><label class="label">Prix de base (FCFA)</label><input v-model.number="offerForms[o.id].price" type="number" min="1" class="field" required />
                            <p v-if="offerForms[o.id].errors.price" class="error">{{ offerForms[o.id].errors.price }}</p></div>
                        <div><label class="label">Quantité minimum</label><input v-model.number="offerForms[o.id].min_quantity" type="number" min="1" class="field" required /></div>
                        <div><label class="label">Stock</label><input v-model.number="offerForms[o.id].stock" type="number" min="0" class="field" required /></div>
                        <div><label class="label">Livraison (jours)</label><input v-model.number="offerForms[o.id].delivery_days" type="number" min="0" max="60" class="field" required /></div>
                        <div><label class="label">Statut</label>
                            <select v-model="offerForms[o.id].status" class="field"><option v-for="s in offerStatuses" :key="s.value" :value="s.value">{{ s.label }}</option></select></div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:max-w-xl">
                        <div><label class="label">Promotion (%)</label><input v-model.number="offerForms[o.id].promo_percent" type="number" min="5" max="70" class="field" placeholder="Aucune" />
                            <p v-if="offerForms[o.id].errors.promo_percent" class="error">{{ offerForms[o.id].errors.promo_percent }}</p></div>
                        <div><label class="label">Jusqu'au</label><input v-model="offerForms[o.id].promo_ends_at" type="date" :min="today" class="field" />
                            <p v-if="offerForms[o.id].errors.promo_ends_at" class="error">{{ offerForms[o.id].errors.promo_ends_at }}</p></div>
                    </div>
                    <div>
                        <p class="label">Prix selon la quantité</p>
                        <div v-for="(t, i) in offerForms[o.id].price_tiers" :key="i" class="mb-2">
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span>dès</span><input v-model.number="t.min_quantity" type="number" min="2" class="field w-24" />
                                <span>pièces :</span><input v-model.number="t.unit_price" type="number" min="1" class="field w-32" /><span>FCFA</span>
                                <button type="button" class="text-red-600" aria-label="Retirer le palier" @click="offerForms[o.id].price_tiers.splice(i, 1)"><Icon name="x" :size="14" /></button>
                            </div>
                            <p v-if="tierError(offerForms[o.id], i)" class="error">{{ tierError(offerForms[o.id], i) }}</p>
                        </div>
                        <button v-if="offerForms[o.id].price_tiers.length < 5" type="button" class="btn-outline btn-sm" @click="addTier(offerForms[o.id])"><Icon name="plus" :size="14" /> Ajouter un palier</button>
                    </div>
                    <button class="btn-primary" :disabled="offerForms[o.id].processing">Enregistrer l'offre de {{ o.shop.name }}</button>
                </form>
            </div>
        </section>
    </DashboardLayout>
</template>
