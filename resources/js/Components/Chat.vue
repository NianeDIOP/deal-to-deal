<script setup>
import { Link, useForm, usePoll } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import Icon from './Icon.vue';
import ProductImage from './ProductImage.vue';
import StatusBadge from './StatusBadge.vue';
import { fcfa, timeAgo } from '@/utils';

// Messagerie (maquette AO09), commune à l'acheteur et au fournisseur.
const props = defineProps({
    conversations: { type: Array, required: true },
    thread: { type: Object, default: null },
    baseUrl: { type: String, required: true },
    emptyText: { type: String, default: '' },
    ordersTitle: { type: String, default: 'Vos commandes chez ce fournisseur' },
});

// Nouveaux messages : la page se met à jour seule, sans perdre le texte en cours.
usePoll(10000, { only: ['conversations', 'thread', 'unreadMessages'] });

const q = ref('');
const onlyUnread = ref(false);
const unreadCount = computed(() => props.conversations.filter((c) => c.unread).length);
const shown = computed(() => props.conversations.filter((c) => (!onlyUnread.value || c.unread)
    && `${c.party.name} ${c.excerpt}`.toLowerCase().includes(q.value.trim().toLowerCase())));

const initials = (name) => name.split(/[\s-]+/).filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
const tones = ['bg-navy-800', 'bg-emerald-700', 'bg-slate-700', 'bg-amber-800', 'bg-navy-600'];
const tone = (name) => tones[[...name].reduce((sum, c) => sum + c.charCodeAt(0), 0) % tones.length];

const form = useForm({ body: '' });
const list = ref(null);
const toBottom = () => nextTick(() => list.value && (list.value.scrollTop = list.value.scrollHeight));
onMounted(() => {
    toBottom();
    document.fonts?.ready.then(toBottom); // la police change la hauteur du texte en arrivant
});
watch(() => [props.thread?.url, props.thread?.messages.at(-1)?.id], toBottom);

function send() {
    if (!form.body.trim() || form.processing) return;
    const subject = props.thread.subject;
    form.transform((data) => ({ ...data, ...(subject ? { [subject.param]: subject.id } : {}) }))
        .post(props.thread.url, { preserveScroll: true, onSuccess: () => form.reset() });
}

// Entrée envoie sur ordinateur ; sur téléphone, elle va à la ligne comme d'habitude.
function onEnter(event) {
    if (event.shiftKey || event.isComposing || window.matchMedia('(pointer: coarse)').matches) return;
    event.preventDefault();
    send();
}

const dayKey = (iso) => new Date(iso).toDateString();
function dayLabel(iso) {
    const date = new Date(iso);
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);
    if (date.toDateString() === new Date().toDateString()) return "Aujourd'hui";
    if (date.toDateString() === yesterday.toDateString()) return 'Hier';
    return new Intl.DateTimeFormat('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }).format(date);
}
const hour = (iso) => new Intl.DateTimeFormat('fr-FR', { hour: '2-digit', minute: '2-digit' }).format(new Date(iso));
</script>

<template>
    <div class="grid gap-4 lg:h-[680px] lg:grid-cols-[300px_minmax(0,1fr)]" :class="thread && 'xl:grid-cols-[300px_minmax(0,1fr)_280px]'">
        <!-- Conversations -->
        <aside class="card min-h-0 flex-col overflow-hidden" :class="thread ? 'hidden lg:flex' : 'flex'">
            <div class="space-y-3 border-b border-line p-4">
                <h2 class="text-lg font-extrabold">Messages</h2>
                <input v-model="q" type="search" class="field py-2" placeholder="Rechercher une conversation" aria-label="Rechercher une conversation" />
                <div class="grid grid-cols-2 rounded-lg bg-page p-1 text-xs font-semibold">
                    <button type="button" class="rounded-md py-1.5" :class="!onlyUnread && 'bg-white shadow-sm'" @click="onlyUnread = false">Tous</button>
                    <button type="button" class="rounded-md py-1.5" :class="onlyUnread && 'bg-white shadow-sm'" @click="onlyUnread = true">Non lus ({{ unreadCount }})</button>
                </div>
            </div>
            <ul class="min-h-0 flex-1 overflow-y-auto">
                <li v-for="c in shown" :key="c.id">
                    <Link :href="c.url" class="flex items-center gap-3 border-b border-line px-4 py-3 text-ink hover:bg-navy-50 hover:text-ink" :class="c.url === thread?.url ? 'border-l-4 border-l-navy-600 bg-navy-50' : ''">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg text-xs font-extrabold text-white" :class="tone(c.party.name)">{{ initials(c.party.name) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-2"><span class="truncate text-sm font-bold">{{ c.party.name }}</span><span class="shrink-0 text-[11px] text-muted">{{ timeAgo(c.at) }}</span></span>
                            <span class="flex items-center justify-between gap-2"><span class="truncate text-xs" :class="c.unread ? 'font-semibold text-ink' : 'text-muted'"><template v-if="c.mine">Vous : </template>{{ c.excerpt }}</span>
                                <span v-if="c.unread" class="grid h-5 min-w-5 shrink-0 place-items-center rounded-full bg-navy-600 px-1 text-[11px] font-extrabold text-white">{{ c.unread }}</span></span>
                        </span>
                    </Link>
                </li>
                <li v-if="!shown.length" class="p-6 text-center text-sm text-muted">{{ conversations.length ? 'Aucune conversation trouvée.' : emptyText }}</li>
            </ul>
        </aside>

        <!-- Fil de messages -->
        <section v-if="thread" class="card flex h-[70dvh] min-h-96 flex-col overflow-hidden lg:h-auto lg:min-h-0">
            <header class="flex items-center gap-3 border-b border-line p-3">
                <Link :href="baseUrl" class="text-ink lg:hidden" aria-label="Retour aux conversations"><Icon name="back" /></Link>
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg text-xs font-extrabold text-white" :class="tone(thread.party.name)">{{ initials(thread.party.name) }}</span>
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-x-2 font-extrabold leading-tight">{{ thread.party.name }}
                        <span v-if="thread.party.verified" class="flex items-center gap-1 rounded bg-emerald-50 px-1.5 text-[11px] font-bold text-emerald-700"><Icon name="shield" :size="12" /> Vérifié</span></p>
                    <p class="text-xs text-muted">{{ thread.party.detail }}</p>
                </div>
                <Link v-if="thread.party.href" :href="thread.party.href" class="btn btn-sm shrink-0 border border-line bg-white text-ink hover:bg-navy-50 hover:text-ink"><Icon name="store" :size="14" /> Boutique</Link>
            </header>

            <div ref="list" class="min-h-0 flex-1 space-y-3 overflow-y-auto bg-[#FAFBFC] p-4" role="log" aria-label="Messages">
                <p v-if="!thread.messages.length" class="mx-auto max-w-sm py-10 text-center text-sm text-muted">Écrivez votre premier message : disponibilité, tailles, délai, personnalisation…</p>
                <template v-for="(m, i) in thread.messages" :key="m.id">
                    <p v-if="i === 0 || dayKey(m.at) !== dayKey(thread.messages[i - 1].at)" class="text-center"><span class="rounded-full bg-line/70 px-3 py-1 text-[11px] font-semibold text-muted">{{ dayLabel(m.at) }}</span></p>
                    <div class="flex flex-col" :class="m.mine ? 'items-end' : 'items-start'">
                        <div class="max-w-[85%] rounded-xl px-3.5 py-2.5 text-sm sm:max-w-[70%]" :class="m.mine ? 'bg-navy-900 text-white' : 'border border-line bg-white'">
                            <Link v-if="m.subject" :href="m.subject.href" class="mb-2 block border-l-2 pl-2 text-xs font-semibold" :class="m.mine ? 'border-gold-500 text-white/80 hover:text-white' : 'border-navy-600'">{{ m.subject.label }}</Link>
                            <p class="whitespace-pre-line [overflow-wrap:anywhere]">{{ m.body }}</p>
                        </div>
                        <p class="mt-1 text-[11px] text-muted">{{ hour(m.at) }}<template v-if="m.mine"> · {{ m.read ? 'Lu' : 'Envoyé' }}</template></p>
                    </div>
                </template>
            </div>

            <form v-if="thread.can_write" class="border-t border-line p-3" @submit.prevent="send">
                <div v-if="thread.subject" class="mb-2 flex items-center gap-2 rounded-lg bg-navy-50 p-2 text-xs">
                    <ProductImage v-if="thread.subject.icon || thread.subject.image_url" :src="thread.subject.image_url" :icon="thread.subject.icon" class="h-8 w-8 shrink-0" />
                    <span class="min-w-0 flex-1 truncate"><span class="text-muted">À propos de : </span><strong>{{ thread.subject.label }}</strong></span>
                    <Link :href="thread.url" class="shrink-0 text-muted" aria-label="Retirer le sujet" preserve-scroll preserve-state><Icon name="x" :size="14" /></Link>
                </div>
                <div class="flex items-end gap-2">
                    <textarea v-model="form.body" rows="2" maxlength="2000" class="field flex-1 resize-none" placeholder="Votre message…" aria-label="Votre message" @keydown.enter="onEnter" />
                    <button type="submit" class="btn-gold h-11 shrink-0" :disabled="form.processing || !form.body.trim()" aria-label="Envoyer"><Icon name="send" /><span class="hidden sm:inline">Envoyer</span></button>
                </div>
                <p v-if="form.errors.body" class="error">{{ form.errors.body }}</p>
                <p class="mt-1.5 text-[11px] text-muted">Les numéros, e-mails et liens sont masqués automatiquement.</p>
            </form>
            <p v-else class="border-t border-line p-4 text-center text-sm text-muted">Cette boutique n'est pas active : vous pouvez relire la conversation, mais pas y répondre.</p>
        </section>
        <section v-else class="card hidden place-items-center p-10 text-center text-muted lg:grid">
            <div><Icon name="message" :size="40" class="mx-auto mb-3 text-navy-600" /><p class="text-sm">Choisissez une conversation pour la lire.</p></div>
        </section>

        <!-- À côté : commandes en commun et rappel -->
        <aside v-if="thread" class="space-y-4 lg:col-span-2 xl:col-span-1">
            <div v-if="thread.orders.length" class="card p-4">
                <p class="mb-2 font-extrabold">{{ ordersTitle }}</p>
                <Link v-for="o in thread.orders" :key="o.id" :href="o.href" class="flex items-center justify-between gap-2 border-t border-line py-2 text-xs text-ink first-of-type:border-0">
                    <span><span class="block font-bold">{{ o.reference }}</span><span class="text-muted">{{ fcfa(o.total) }}</span></span><StatusBadge :status="o.status" :label="o.status_label" />
                </Link>
            </div>
            <slot name="aside" />
        </aside>
    </div>
</template>
