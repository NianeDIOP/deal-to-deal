<script setup>
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import ProductImage from '@/Components/ProductImage.vue';
import Icon from '@/Components/Icon.vue';

defineProps({ categories: Array, commissions: Object });
const superAdmin = usePage().props.auth?.user?.is_super_admin;

const icons = ['tshirt', 'dress', 'fabric', 'shoe', 'sandal', 'phone', 'battery', 'headphones', 'blender', 'box'];
const form = useForm({ name: '', parent_id: '', icon: 'box', position: 0 });

function submit() {
    form.transform((data) => ({ ...data, parent_id: data.parent_id || null })).post('/admin/categories', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}
function rename(category) {
    const name = prompt('Nouveau nom', category.name);
    if (name && name !== category.name) {
        router.patch(`/admin/categories/${category.id}`, { name, parent_id: category.parent_id, icon: category.icon, position: category.position, is_active: category.is_active }, { preserveScroll: true });
    }
}
function toggle(category) {
    router.patch(`/admin/categories/${category.id}`, { name: category.name, parent_id: category.parent_id, icon: category.icon, position: category.position, is_active: !category.is_active }, { preserveScroll: true });
}
function destroy(category) {
    if (confirm(`Supprimer « ${category.name} » ?`)) router.delete(`/admin/categories/${category.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Catégories" />
    <DashboardLayout title="Catégories">
        <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
            <div class="min-w-0 space-y-4">
                <div v-for="c in categories" :key="c.id" class="card overflow-hidden">
                    <div class="flex flex-wrap items-center gap-2 bg-navy-50 px-4 py-3 sm:gap-3">
                        <ProductImage :icon="c.icon" class="h-9 w-9 shrink-0" />
                        <p class="min-w-28 flex-1 font-extrabold" :class="!c.is_active && 'line-through opacity-50'">{{ c.name }} <span class="text-xs font-normal text-muted">· {{ c.products_count }} produits</span></p>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap" :class="c.commission_rate === null ? 'bg-white text-muted' : 'bg-gold-100 text-navy-950'" :title="c.commission_rate === null ? 'Taux général' : 'Taux propre à cette catégorie'">Commission {{ commissions[c.id] }}</span>
                        <button type="button" class="btn-outline btn-sm" @click="rename(c)"><Icon name="edit" :size="14" /></button>
                        <button type="button" class="btn-outline btn-sm" @click="toggle(c)">{{ c.is_active ? 'Masquer' : 'Afficher' }}</button>
                    </div>
                    <ul>
                        <li v-for="child in c.children" :key="child.id" class="flex flex-wrap items-center gap-2 border-t border-line px-4 py-2.5 sm:gap-3 sm:pl-8">
                            <span class="min-w-28 flex-1" :class="!child.is_active && 'line-through opacity-50'">{{ child.name }} <span class="text-xs text-muted">· {{ child.products_count }} produits</span></span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap" :class="child.commission_rate === null ? 'bg-navy-50 text-muted' : 'bg-gold-100 text-navy-950'" :title="child.commission_rate === null ? `Comme ${c.name}` : 'Taux propre à cette sous-catégorie'">{{ commissions[child.id] }}</span>
                            <button type="button" class="btn-outline btn-sm" @click="rename(child)"><Icon name="edit" :size="14" /></button>
                            <button type="button" class="btn-outline btn-sm" @click="toggle(child)">{{ child.is_active ? 'Masquer' : 'Afficher' }}</button>
                            <button type="button" class="btn-danger btn-sm" :disabled="child.products_count > 0" @click="destroy(child)"><Icon name="trash" :size="14" /></button>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="space-y-4">
            <p class="card p-4 text-xs text-muted">
                <span class="font-semibold text-navy-900">Commission par catégorie.</span> En doré, un taux propre à la catégorie ; sinon, celui de la catégorie parente ou le taux général.
                <Link v-if="superAdmin" href="/admin/parametres/paiement" class="mt-1 block font-semibold text-navy-700 underline">Modifier les taux</Link>
                <span v-else class="mt-1 block">Seul le super administrateur peut les modifier.</span>
            </p>
            <form class="card h-fit space-y-3 p-5" @submit.prevent="submit">
                <p class="font-extrabold">Nouvelle catégorie</p>
                <div>
                    <label class="label" for="cat-name">Nom</label>
                    <input id="cat-name" v-model="form.name" class="field" required />
                    <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label class="label" for="cat-parent">Catégorie parente</label>
                    <select id="cat-parent" v-model="form.parent_id" class="field">
                        <option value="">Aucune (catégorie principale)</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div>
                    <p class="label">Illustration</p>
                    <div class="grid grid-cols-5 gap-2">
                        <button v-for="i in icons" :key="i" type="button" class="rounded-lg border p-1" :class="form.icon === i ? 'border-navy-600 ring-2 ring-navy-100' : 'border-line'" :aria-label="i" @click="form.icon = i">
                            <ProductImage :icon="i" class="aspect-square" />
                        </button>
                    </div>
                </div>
                <button class="btn-primary w-full" :disabled="form.processing">Ajouter</button>
            </form>
            </div>
        </div>
    </DashboardLayout>
</template>
