<script setup>
import { Head } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import Chat from '@/Components/Chat.vue';
import Icon from '@/Components/Icon.vue';

defineProps({ conversations: Array, thread: Object });
</script>

<template>
    <Head :title="thread ? `Messages · ${thread.party.name}` : 'Messages'" />
    <ShopLayout>
        <div class="mx-auto max-w-[1400px] px-4">
            <Chat :conversations="conversations" :thread="thread" base-url="/messages" empty-text="Aucun message. Ouvrez un produit et choisissez « Poser une question ».">
                <template #aside>
                    <p class="flex gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900"><Icon name="shield" :size="18" class="shrink-0" /> Restez sur DEAL TO DEAL pour commander et payer. Ne payez jamais un fournisseur en dehors de la plateforme.</p>
                </template>
            </Chat>
        </div>
    </ShopLayout>
</template>
