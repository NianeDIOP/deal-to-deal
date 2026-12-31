<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import ProductImage from '@/Components/ProductImage.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import Icon from '@/Components/Icon.vue';
import PhotoViewer from '@/Components/PhotoViewer.vue';
import { fcfa } from '@/utils';

/*
 * Trois cas :
 * - création, sans produit choisi : on cherche d'abord si le produit existe au catalogue,
 *   sinon le fournisseur crée une nouvelle fiche (modérée) avec son offre ;
 * - création sur un produit existant (?produit=ID) : seule l'offre est à remplir ;
 * - modification d'une offre : la fiche n'est modifiable que si ce fournisseur l'a créée
 *   et qu'elle n'est pas encore publiée.
 */
const props = defineProps({ offer: Object, product: Object, search: Object, categories: Array, offerStatuses: Array });
const editing = computed(() => !!props.offer);
const existingProduct = computed(() => !!props.product && !props.product.editable);
const showProductFields = computed(() => !props.product || props.product.editable);

const q = ref(props.search?.q || '');
function searchCatalog() {
    router.get('/fournisseur/produits/create', q.value ? { q: q.value } : {}, { preserveState: true, preserveScroll: true });
}

const form = useForm({
    _method: editing.value ? 'put' : 'post',
    product_id: !editing.value && existingProduct.value ? props.product.id : null,
    name: props.product?.name || props.search?.q || '',
    category_id: props.product?.category_id || '',
    description: props.product?.description || '',
    unit: props.product?.unit || 'pièce',
    photos: [],
    keep: (props.product?.photos || []).map((p) => p.path),
    photos_sent: 1,
    price: props.offer?.price || '',
    min_quantity: props.offer?.min_quantity || 1,
    stock: props.offer?.stock ?? 0,
    delivery_days: props.offer?.delivery_days ?? 2,
    status: props.offer?.status || 'active',
    promo_percent: props.offer?.promo_percent || '',
    promo_ends_at: props.offer?.promo_ends_at || '',
    price_tiers: props.offer?.price_tiers ? props.offer.price_tiers.map((t) => ({ ...t })) : [],
});

const units = ['pièce', 'paire', 'lot', 'carton', 'rouleau', 'ensemble', 'douzaine', 'kg', 'sac'];
const today = new Date().toISOString().slice(0, 10);
const suspended = computed(() => props.offer?.status === 'suspendue');

function submit() {
    // Les fichiers passent en multipart : on envoie donc toujours en POST avec _method.
    const url = editing.value ? `/fournisseur/produits/${props.offer.id}` : '/fournisseur/produits';
    form.transform((data) => {
        const out = { ...data };
        if (!showProductFields.value) ['name', 'category_id', 'description', 'unit', 'photos', 'keep', 'photos_sent'].forEach((k) => delete out[k]);
        if (!out.product_id) delete out.product_id;
        if (suspended.value) delete out.status;
        return out;
    }).post(url, { forceFormData: true });
}
function addTier() {
    const last = form.price_tiers[form.price_tiers.length - 1];
    form.price_tiers.push({ min_quantity: last ? last.min_quantity * 2 : Math.max(2, form.min_quantity * 5), unit_price: '' });
}
// Photos : celles déjà en ligne (gardées) puis les nouvelles, 6 au maximum. La première est la photo principale.
const MAX = 6;
const existing = computed(() => (props.product?.photos || []).filter((p) => form.keep.includes(p.path)));
const previews = ref([]);
const allPhotos = computed(() => [...existing.value.map((p) => p.url), ...previews.value]);
const room = computed(() => MAX - form.keep.length - form.photos.length);
const photoError = ref('');
function addPhotos(e) {
    photoError.value = '';
    const files = [...e.target.files];
    if (files.length > room.value) photoError.value = `Six photos au maximum : ${files.length - room.value} n'ont pas été ajoutées.`;
    files.slice(0, Math.max(0, room.value)).forEach((f) => {
        form.photos.push(f);
        previews.value.push(URL.createObjectURL(f));
    });
    e.target.value = '';
}
function removePhoto(k) {
    if (k < existing.value.length) form.keep = form.keep.filter((p) => p !== existing.value[k].path);
    else {
        const j = k - existing.value.length;
        URL.revokeObjectURL(previews.value[j]);
        form.photos.splice(j, 1);
        previews.value.splice(j, 1);
    }
}
function makeMain(k) {
    // La photo choisie passe en premier.
    if (k < existing.value.length) {
        const path = existing.value[k].path;
        form.keep = [path, ...form.keep.filter((p) => p !== path)];
    } else {
        const j = k - existing.value.length;
        // Nouvelles photos (sans ancienne gardée) : elles sont envoyées dans cet ordre.
        form.photos.unshift(...form.photos.splice(j, 1));
        previews.value.unshift(...previews.value.splice(j, 1));
    }
}
const viewer = ref(null);
const title = computed(() => (editing.value ? 'Modifier mon offre' : existingProduct.value ? 'Vendre ce produit' : 'Ajouter un produit'));
</script>

<template>
    <Head :title="title" />
    <DashboardLayout :title="title">
        <template #actions><Link href="/fournisseur/produits" class="btn-outline btn-sm"><Icon name="back" :size="14" /> Retour</Link></template>

        <!-- Étape 1 de la création : le produit existe-t-il déjà ? -->
        <section v-if="search && !product" class="card mb-6 max-w-6xl space-y-3 p-5">
            <p class="font-extrabold">Ce produit est-il déjà au catalogue ?</p>
            <p class="text-sm text-muted">Si oui, proposez simplement votre offre dessus : elle est en vente tout de suite, sans nouvelle validation.</p>
            <form class="flex max-w-xl gap-2" @submit.prevent="searchCatalog">
                <input v-model="q" type="search" class="field" placeholder="Ex. : t-shirt coton, batterie externe…" />
                <button class="btn-primary"><Icon name="search" :size="16" /> Chercher</button>
            </form>
            <ul v-if="search.matches.length" class="divide-y divide-line rounded-lg border border-line">
                <li v-for="m in search.matches" :key="m.id" class="flex items-center gap-3 p-3">
                    <ProductImage :src="m.image_url" :icon="m.category?.icon" class="h-10 w-10 shrink-0" />
                    <span class="flex-1"><span class="block font-semibold">{{ m.name }}</span>
                        <span class="text-xs text-muted">{{ m.category?.name }} · {{ m.offers_count }} {{ m.offers_count > 1 ? 'offres' : 'offre' }} en vente</span></span>
                    <Link :href="`/fournisseur/produits/create?produit=${m.id}`" class="btn-gold btn-sm">Vendre ce produit</Link>
                </li>
            </ul>
            <p v-else-if="search.q" class="text-sm text-muted">Aucun produit trouvé pour « {{ search.q }} » : créez la fiche ci-dessous.</p>
        </section>

        <form class="grid max-w-6xl gap-6 lg:grid-cols-[1fr_320px]" @submit.prevent="submit">
            <div class="space-y-6">
                <!-- Fiche existante, en lecture seule -->
                <section v-if="existingProduct" class="card flex gap-4 p-5">
                    <ProductImage :src="product.image_url" :icon="product.category?.icon" class="h-20 w-20 shrink-0" />
                    <div class="flex-1">
                        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Produit du catalogue</p>
                        <p class="font-extrabold">{{ product.name }}</p>
                        <p class="text-xs text-muted">{{ product.category?.name }} · vendu à la {{ product.unit }}</p>
                        <p class="mt-2 text-xs text-muted">La fiche est commune à tous les fournisseurs. Pour la corriger, écrivez à l'équipe DEAL TO DEAL.</p>
                    </div>
                    <StatusBadge v-if="product.status" class="self-start" :status="product.status" :label="product.status_label" />
                </section>

                <!-- Nouvelle fiche, ou fiche non publiée créée par ce fournisseur -->
                <section v-if="showProductFields" class="card space-y-4 p-5">
                    <p class="font-extrabold">{{ product ? 'Fiche produit' : 'Nouvelle fiche produit' }}</p>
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
                        <p class="mt-1 text-xs text-muted">N'indiquez ni numéro de téléphone, ni adresse : les échanges passent par DEAL TO DEAL.</p>
                        <p v-if="form.errors.description" class="error">{{ form.errors.description }}</p>
                    </div>
                </section>

                <section class="card space-y-4 p-5">
                    <p class="font-extrabold">Mon offre : prix, stock et délai</p>
                    <div class="grid gap-4 sm:grid-cols-4">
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
                        <div>
                            <label class="label" for="delivery_days">Délai de livraison (jours)</label>
                            <input id="delivery_days" v-model.number="form.delivery_days" type="number" min="0" max="60" class="field" required />
                            <p v-if="form.errors.delivery_days" class="error">{{ form.errors.delivery_days }}</p>
                        </div>
                    </div>

                    <div class="rounded-lg bg-red-50/60 p-4">
                        <p class="label">Promotion (facultatif)</p>
                        <p class="mb-2 text-xs text-muted">La remise s'applique à tous vos prix, paliers compris. Votre offre apparaît alors dans « Offres du jour ».</p>
                        <div class="flex flex-wrap items-end gap-4">
                            <div>
                                <label class="label" for="promo_percent">Remise (%)</label>
                                <input id="promo_percent" v-model.number="form.promo_percent" type="number" min="5" max="70" class="field w-28" placeholder="15" />
                            </div>
                            <div>
                                <label class="label" for="promo_ends_at">Jusqu'au</label>
                                <input id="promo_ends_at" v-model="form.promo_ends_at" type="date" :min="today" class="field w-44" />
                            </div>
                            <p v-if="form.price && form.promo_percent" class="pb-2.5 text-sm">Prix affiché : <strong class="text-red-700">{{ fcfa(form.price * (100 - form.promo_percent) / 100) }}</strong></p>
                            <button v-if="form.promo_percent || form.promo_ends_at" type="button" class="pb-2.5 text-xs font-semibold text-muted underline" @click="form.promo_percent = ''; form.promo_ends_at = ''">Retirer</button>
                        </div>
                        <p v-if="form.errors.promo_percent || form.errors.promo_ends_at" class="error">{{ form.errors.promo_percent || form.errors.promo_ends_at }}</p>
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
                <section v-if="showProductFields" class="card space-y-3 p-5">
                    <div class="flex items-center justify-between">
                        <p class="font-extrabold">Photos</p>
                        <span class="text-xs font-semibold text-muted">{{ allPhotos.length }} / 6</span>
                    </div>
                    <div v-if="allPhotos.length" class="grid grid-cols-3 gap-2">
                        <div v-for="(url, k) in allPhotos" :key="url" class="group relative aspect-square overflow-hidden rounded-lg border border-line bg-[#F7F8FA]">
                            <button type="button" class="h-full w-full" :aria-label="`Voir la photo ${k + 1} en grand`" @click="viewer = k">
                                <img :src="url" alt="" class="h-full w-full object-cover" />
                            </button>
                            <span v-if="k === 0" class="absolute left-1 top-1 rounded bg-navy-900 px-1.5 py-0.5 text-[10px] font-bold text-white">Principale</span>
                            <button v-else type="button" class="absolute left-1 top-1 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold text-ink" title="Mettre en photo principale"
                                v-show="k < existing.length || existing.length === 0" @click="makeMain(k)">★</button>
                            <button type="button" class="absolute right-1 top-1 rounded-full bg-white/90 p-1 text-red-600 hover:bg-white" :aria-label="`Retirer la photo ${k + 1}`" @click="removePhoto(k)">
                                <Icon name="x" :size="12" />
                            </button>
                        </div>
                    </div>
                    <ProductImage v-else :icon="product?.category?.icon" class="aspect-square w-full" />
                    <label v-if="room > 0" class="btn-outline btn-sm w-full cursor-pointer justify-center">
                        <Icon name="camera" :size="14" /> {{ allPhotos.length ? 'Ajouter des photos' : 'Choisir des photos' }}
                        <input type="file" accept="image/*" multiple class="sr-only" @change="addPhotos" />
                    </label>
                    <p v-if="photoError" class="error">{{ photoError }}</p>
                    <p v-for="(msg, key) in form.errors" v-show="key === 'photos' || key.startsWith('photos.')" :key="key" class="error">{{ msg }}</p>
                    <p class="text-xs text-muted">Jusqu'à 6 photos, JPG ou PNG, 4 Mo chacune. La première est la photo principale : touchez ★ pour en choisir une autre. Montrez le produit sous plusieurs angles.</p>
                    <PhotoViewer v-if="viewer !== null" :photos="allPhotos" :start="viewer" :title="form.name" @close="viewer = null" />
                </section>
                <section class="card space-y-3 p-5">
                    <div v-if="editing">
                        <label class="label" for="status">Mon offre</label>
                        <p v-if="suspended" class="rounded-lg bg-red-50 p-2 text-xs font-semibold text-red-700">Suspendue par DEAL TO DEAL : contactez l'équipe.</p>
                        <select v-else id="status" v-model="form.status" class="field">
                            <option v-for="s in offerStatuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                        </select>
                        <p v-if="form.errors.status" class="error">{{ form.errors.status }}</p>
                    </div>
                    <p class="text-xs text-muted">
                        <template v-if="editing">Vos prix et votre stock changent tout de suite pour les acheteurs.</template>
                        <template v-else-if="existingProduct">Votre offre sera en vente dès l'enregistrement.</template>
                        <template v-else>La fiche sera vérifiée par l'équipe DEAL TO DEAL avant d'apparaître dans le catalogue.</template>
                    </p>
                    <button type="submit" class="btn-primary w-full" :disabled="form.processing">
                        {{ editing ? 'Enregistrer' : existingProduct ? 'Mettre en vente' : 'Envoyer en validation' }}
                    </button>
                    <progress v-if="form.progress" :value="form.progress.percentage" max="100" class="w-full" />
                </section>
            </aside>
        </form>
    </DashboardLayout>
</template>
