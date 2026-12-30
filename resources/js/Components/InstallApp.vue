<script setup>
import { computed, ref } from 'vue';
import Icon from './Icon.vue';
import { installApp, pwa } from '@/pwa';

// Installation de l'application DEAL TO DEAL.
// variant="button" : petit bouton de l'en-tête. variant="banner" : bandeau du téléphone, façon boutique d'applications.
const props = defineProps({ variant: { type: String, default: 'button' } });

const iosHelp = ref(false);
const dismissed = ref(typeof localStorage !== 'undefined' && localStorage.getItem('d2d-install-banner') === 'ferme');
const showBanner = computed(() => props.variant === 'banner' && pwa.available && !dismissed.value);

async function install() {
    if (pwa.deferred) await installApp();
    else if (pwa.ios) iosHelp.value = true;
}
function dismiss() {
    dismissed.value = true;
    try { localStorage.setItem('d2d-install-banner', 'ferme'); } catch (e) { /* navigation privée */ }
}
</script>

<template>
    <button v-if="variant === 'button' && pwa.available" type="button" class="flex items-center gap-2 text-white hover:text-gold-500" aria-label="Installer l'application" @click="install">
        <span class="relative grid h-8 w-8 place-items-center rounded-lg bg-white/10 ring-1 ring-white/20"><Icon name="smartphone" :size="18" /><span class="absolute -right-1 -top-1 grid h-4 w-4 place-items-center rounded-full bg-gold-500 text-navy-950"><Icon name="download" :size="10" /></span></span>
        <span class="hidden text-xs leading-tight 2xl:block"><span class="block text-white/70">Installer</span><span class="font-bold">l'application</span></span>
    </button>

    <Transition enter-from-class="-translate-y-full opacity-0" enter-active-class="transition duration-500" leave-to-class="-translate-y-full opacity-0" leave-active-class="transition duration-300">
        <div v-if="showBanner" class="flex items-center gap-3 border-b border-line bg-white px-3 py-2 md:hidden">
            <button type="button" class="grid h-7 w-7 shrink-0 place-items-center text-muted" aria-label="Fermer" @click="dismiss"><Icon name="x" :size="16" /></button>
            <img src="/images/app/icone-192.png" alt="" class="h-11 w-11 shrink-0 rounded-xl shadow-sm ring-1 ring-line" />
            <div class="min-w-0 flex-1 leading-tight">
                <p class="truncate text-[13px] font-extrabold text-ink">DEAL TO DEAL</p>
                <p class="truncate text-[11px] text-muted">Grossistes du Sénégal · gratuit</p>
                <p class="text-[10px] text-amber-600">★★★★★</p>
            </div>
            <button type="button" class="btn-primary btn-sm shrink-0 rounded-full px-4" @click="install">Installer</button>
        </div>
    </Transition>

    <Teleport to="body">
        <div v-if="iosHelp" class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-3 sm:items-center" @click.self="iosHelp = false">
            <div class="w-full max-w-sm rounded-2xl bg-white p-5 text-ink shadow-xl">
                <div class="flex items-center gap-3"><img src="/images/app/icone-192.png" alt="" class="h-12 w-12 rounded-xl ring-1 ring-line" /><p class="font-extrabold">Installer DEAL TO DEAL sur votre iPhone</p></div>
                <ol class="mt-4 space-y-3 text-sm">
                    <li class="flex items-center gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-navy-50 font-bold text-navy-900">1</span> <span>Touchez <Icon name="share" :size="16" class="inline text-navy-600" /> <strong>Partager</strong> en bas de Safari.</span></li>
                    <li class="flex items-center gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-navy-50 font-bold text-navy-900">2</span> <span>Choisissez <strong>Sur l'écran d'accueil</strong>.</span></li>
                    <li class="flex items-center gap-3"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-navy-50 font-bold text-navy-900">3</span> <span>Touchez <strong>Ajouter</strong> : l'icône DEAL TO DEAL apparaît avec vos applications.</span></li>
                </ol>
                <button type="button" class="btn-primary mt-5 w-full" @click="iosHelp = false">J'ai compris</button>
            </div>
        </div>
    </Teleport>
</template>
