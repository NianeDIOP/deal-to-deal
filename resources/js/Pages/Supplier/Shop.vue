<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onUnmounted, ref } from 'vue';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import SectionTitle from '@/Components/SectionTitle.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({ shop: Object });

const form = useForm({
    name: props.shop.name,
    description: props.shop.description ?? '',
    city: props.shop.city ?? '',
    area: props.shop.area ?? '',
    address: props.shop.address ?? '',
    phone: props.shop.phone ?? '',
    ninea: props.shop.ninea ?? '',
    rccm: props.shop.rccm ?? '',
    logo: null,
    remove_logo: false,
});

// Aperçu du logo choisi, avant l'envoi.
const preview = ref(null);
function pickLogo(event) {
    const file = event.target.files[0];
    if (!file) return;
    if (preview.value) URL.revokeObjectURL(preview.value);
    form.logo = file;
    form.remove_logo = false;
    preview.value = URL.createObjectURL(file);
    event.target.value = '';
}
function removeLogo() {
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = null;
    form.logo = null;
    form.remove_logo = true;
}
onUnmounted(() => preview.value && URL.revokeObjectURL(preview.value));

const logo = computed(() => preview.value || (form.remove_logo ? null : props.shop.logo_url));
const initials = computed(() => form.name.split(/\s+/).filter((w) => w.length > 2).slice(0, 2).map((w) => w[0]).join('').toUpperCase()
    || form.name.slice(0, 2).toUpperCase());
const place = computed(() => [form.area.trim(), form.city.trim()].filter(Boolean).join(', '));

const save = () => form.post('/fournisseur/boutique', {
    forceFormData: true,
    preserveScroll: true,
    onSuccess: () => {
        if (preview.value) URL.revokeObjectURL(preview.value);
        preview.value = null;
        form.logo = null;
        form.remove_logo = false;
        form.defaults();
    },
});
</script>

<template>
    <Head title="Ma boutique" />
    <DashboardLayout title="Ma boutique">
        <template #actions>
            <Link v-if="shop.status === 'valide'" :href="`/catalogue?fournisseur=${shop.slug}`" class="btn-outline btn-sm"><Icon name="store" :size="14" /> Voir ma vitrine</Link>
        </template>

        <form class="grid gap-6 xl:grid-cols-[1fr_340px]" @submit.prevent="save">
            <div class="space-y-6">
                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="eye" color="sky">Ce que voient les acheteurs</SectionTitle>
                        <p class="text-xs text-muted">Sur la liste des fournisseurs et sur votre vitrine. Ni téléphone, ni e-mail, ni lien : ils sont masqués, les acheteurs vous écrivent par la messagerie.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <img v-if="logo" :src="logo" alt="Logo de la boutique" class="h-20 w-20 rounded-xl border border-line object-cover" />
                        <span v-else class="grid h-20 w-20 place-items-center rounded-xl bg-navy-800 text-xl font-extrabold text-white">{{ initials }}</span>
                        <div class="space-y-2">
                            <label class="btn-outline btn-sm cursor-pointer">
                                <Icon name="plus" :size="14" /> {{ logo ? 'Changer le logo' : 'Ajouter un logo' }}
                                <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickLogo" />
                            </label>
                            <button v-if="logo" type="button" class="btn-danger btn-sm ml-2" @click="removeLogo"><Icon name="trash" :size="14" /> Retirer</button>
                            <p class="text-xs text-muted">JPG, PNG ou WebP, carré de préférence, 2 Mo au plus.</p>
                            <p v-if="form.errors.logo" class="error">{{ form.errors.logo }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="label" for="name">Nom de la boutique</label>
                        <input id="name" v-model="form.name" class="field" :disabled="shop.identity_locked" required maxlength="120" />
                        <p v-if="shop.identity_locked" class="mt-1 text-xs text-muted"><Icon name="shield" :size="12" class="mr-1 inline" />Vérifié par l'équipe : pour le changer, écrivez-nous.</p>
                        <p v-if="form.errors.name" class="error">{{ form.errors.name }}</p>
                    </div>

                    <div>
                        <label class="label" for="description">Présentation</label>
                        <textarea id="description" v-model="form.description" rows="5" maxlength="1000" class="field"
                            placeholder="Ce que vous vendez, depuis quand, vos points forts : grossiste en wax depuis 2010, livraison dans tout Dakar en 24 h…" />
                        <p class="mt-1 text-right text-xs text-muted">{{ form.description.length }} / 1000</p>
                        <p v-if="form.errors.description" class="error">{{ form.errors.description }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="city">Ville</label>
                            <input id="city" v-model="form.city" class="field" required maxlength="100" />
                            <p v-if="form.errors.city" class="error">{{ form.errors.city }}</p>
                        </div>
                        <div>
                            <label class="label" for="area">Quartier ou marché</label>
                            <input id="area" v-model="form.area" class="field" maxlength="100" placeholder="Marché Sandaga, HLM, Colobane…" />
                            <p v-if="form.errors.area" class="error">{{ form.errors.area }}</p>
                        </div>
                    </div>
                </section>

                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="shield" color="slate">Pour l'équipe DEAL TO DEAL seulement</SectionTitle>
                        <p class="text-xs text-muted">Jamais montré aux acheteurs. Sert à vérifier votre boutique et à vous joindre.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="label" for="address">Adresse du magasin ou du dépôt</label>
                            <input id="address" v-model="form.address" class="field" maxlength="255" />
                            <p v-if="form.errors.address" class="error">{{ form.errors.address }}</p>
                        </div>
                        <div>
                            <label class="label" for="phone">Téléphone de la boutique</label>
                            <input id="phone" v-model="form.phone" type="tel" class="field" maxlength="30" placeholder="77 123 45 67" />
                            <p v-if="form.errors.phone" class="error">{{ form.errors.phone }}</p>
                        </div>
                        <div></div>
                        <div>
                            <label class="label" for="ninea">NINEA</label>
                            <input id="ninea" v-model="form.ninea" class="field" maxlength="50" :disabled="shop.identity_locked" />
                            <p v-if="form.errors.ninea" class="error">{{ form.errors.ninea }}</p>
                        </div>
                        <div>
                            <label class="label" for="rccm">RCCM</label>
                            <input id="rccm" v-model="form.rccm" class="field" maxlength="50" :disabled="shop.identity_locked" />
                            <p v-if="form.errors.rccm" class="error">{{ form.errors.rccm }}</p>
                        </div>
                    </div>
                    <p v-if="!shop.identity_locked" class="rounded-lg bg-navy-50 p-3 text-xs">Le NINEA et le RCCM aident l'équipe à valider votre boutique plus vite. Une fois la boutique validée, ils ne se changent plus qu'en écrivant à l'équipe.</p>
                </section>

                <div class="flex justify-end">
                    <button class="btn-primary" :disabled="form.processing || !form.isDirty"><Icon name="check" /> Enregistrer</button>
                </div>
            </div>

            <aside class="h-fit space-y-2 xl:sticky xl:top-6">
                <p class="text-xs font-semibold text-muted">Aperçu sur la liste des fournisseurs</p>
                <div class="card flex items-center gap-3 p-4">
                    <img v-if="logo" :src="logo" alt="" class="h-12 w-12 shrink-0 rounded-lg object-cover" />
                    <span v-else class="grid h-12 w-12 shrink-0 place-items-center rounded-lg bg-navy-800 font-extrabold text-white">{{ initials }}</span>
                    <div class="min-w-0">
                        <p class="font-extrabold">{{ form.name || 'Nom de la boutique' }}</p>
                        <p v-if="place" class="flex items-center gap-1 text-xs text-muted"><Icon name="pin" :size="12" /> {{ place }}</p>
                        <p class="line-clamp-2 text-xs text-muted">{{ form.description || 'Votre présentation apparaîtra ici.' }}</p>
                    </div>
                </div>
                <p v-if="shop.status !== 'valide'" class="text-xs text-muted">{{ shop.status_label }} : la boutique sera visible dès sa validation.</p>
            </aside>
        </form>
    </DashboardLayout>
</template>
