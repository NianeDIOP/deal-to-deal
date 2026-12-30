<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import DashboardLayout from '@/Layouts/DashboardLayout.vue';
import SectionTitle from '@/Components/SectionTitle.vue';
import Icon from '@/Components/Icon.vue';

const props = defineProps({ seo: Object, defaults: Object, checks: Array, links: Object });

const form = useForm({ ...props.seo, current_password: '' });
const save = () => form.put('/admin/referencement', { preserveScroll: true, onFinish: () => form.reset('current_password') });
const host = props.links.site.replace(/^https?:\/\//, '').replace(/\/$/, '');
</script>

<template>
    <Head title="Référencement (SEO)" />
    <DashboardLayout title="Référencement (SEO)">
        <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
            <form class="space-y-6" @submit.prevent="save">
                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="globe" color="teal">Moteurs de recherche</SectionTitle>
                        <p class="text-xs text-muted">Coupez l'indexation pendant les essais : Google ne gardera aucune page. Ouvrez-la au lancement.</p>
                    </div>
                    <label class="flex items-start gap-2 rounded-lg border p-3" :class="form.indexing ? 'border-line' : 'border-amber-300 bg-amber-50'">
                        <input v-model="form.indexing" type="checkbox" class="mt-0.5 accent-navy-900" />
                        <span class="text-sm"><b>Autoriser Google, Bing et les autres moteurs à indexer le site</b><br /><span class="text-xs text-muted">Les espaces privés (administration, fournisseur, panier, commandes, messages) ne sont jamais indexés.</span></span>
                    </label>
                </section>

                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="search" color="blue">Texte affiché dans Google</SectionTitle>
                        <p class="text-xs text-muted">Pour l'accueil et les pages sans texte propre. Chaque produit utilise déjà son nom et sa description.</p>
                    </div>
                    <div>
                        <label class="label" for="title">Titre <span class="font-normal text-muted">({{ (form.title || '').length }}/70)</span></label>
                        <input id="title" v-model="form.title" class="field" maxlength="70" :placeholder="defaults.title" />
                        <p v-if="form.errors.title" class="error">{{ form.errors.title }}</p>
                    </div>
                    <div>
                        <label class="label" for="description">Description <span class="font-normal text-muted">({{ (form.description || '').length }}/160)</span></label>
                        <textarea id="description" v-model="form.description" rows="3" class="field" maxlength="160" :placeholder="defaults.description"></textarea>
                        <p v-if="form.errors.description" class="error">{{ form.errors.description }}</p>
                    </div>
                    <div class="rounded-lg border border-line p-3">
                        <p class="text-[11px] font-bold uppercase text-muted">Aperçu dans Google</p>
                        <p class="mt-1 text-xs text-emerald-800">{{ host }}</p>
                        <p class="text-base text-[#1a0dab]">{{ form.title || defaults.title }}</p>
                        <p class="text-xs text-ink/80">{{ form.description || defaults.description }}</p>
                    </div>
                </section>

                <section class="card space-y-4 p-5">
                    <div>
                        <SectionTitle icon="shield" color="emerald">Vérification du site</SectionTitle>
                        <p class="text-xs text-muted">Dans Google Search Console, ajoutez <b>{{ links.site }}</b>, choisissez « Balise HTML » et collez ici seulement le code (la valeur de <code>content</code>). Même chose pour Bing.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="label" for="google">Code Google Search Console</label>
                            <input id="google" v-model="form.google" class="field" maxlength="100" placeholder="abc123…" />
                            <p v-if="form.errors.google" class="error">{{ form.errors.google }}</p>
                        </div>
                        <div>
                            <label class="label" for="bing">Code Bing (msvalidate.01)</label>
                            <input id="bing" v-model="form.bing" class="field" maxlength="100" />
                            <p v-if="form.errors.bing" class="error">{{ form.errors.bing }}</p>
                        </div>
                    </div>
                    <p class="text-xs text-muted">Une fois vérifié, envoyez à Google le plan du site : <a :href="links.sitemap" target="_blank" class="font-bold">{{ links.sitemap }}</a></p>
                </section>

                <section class="card flex flex-wrap items-end gap-3 p-5">
                    <div class="min-w-[220px] flex-1">
                        <label class="label" for="current_password">Votre mot de passe, pour confirmer</label>
                        <input id="current_password" v-model="form.current_password" type="password" autocomplete="current-password" class="field" required />
                        <p v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</p>
                    </div>
                    <button class="btn-primary" :disabled="form.processing">Enregistrer</button>
                </section>
            </form>

            <aside class="space-y-4">
                <section class="card p-4">
                    <SectionTitle icon="check" color="emerald" class="mb-3">Vérifications</SectionTitle>
                    <ul class="space-y-3">
                        <li v-for="c in checks" :key="c.label" class="flex items-start gap-2 text-sm">
                            <Icon :name="c.ok ? 'check' : 'alert'" :size="16" :class="c.ok ? 'text-emerald-700' : 'text-amber-700'" class="mt-0.5 shrink-0" />
                            <span><b>{{ c.label }}</b><br /><span class="text-xs text-muted">{{ c.help }}</span></span>
                        </li>
                    </ul>
                </section>
                <section class="card space-y-2 p-4 text-sm">
                    <SectionTitle icon="list" color="slate">Fichiers lus par Google</SectionTitle>
                    <a :href="links.sitemap" target="_blank" class="flex items-center gap-2 font-bold"><Icon name="list" :size="15" /> Plan du site (sitemap.xml)</a>
                    <a :href="links.robots" target="_blank" class="flex items-center gap-2 font-bold"><Icon name="shield" :size="15" /> Règles des robots (robots.txt)</a>
                    <a href="/admin/statistiques" class="flex items-center gap-2 font-bold"><Icon name="eye" :size="15" /> Vitesse et analyse du site</a>
                </section>
            </aside>
        </div>
    </DashboardLayout>
</template>
