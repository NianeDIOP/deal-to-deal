<script setup>
import { Head } from '@inertiajs/vue3';
import ShopLayout from '@/Layouts/ShopLayout.vue';
import ShopCard from '@/Components/ShopCard.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({ shops: Object });
</script>

<template>
    <Head title="Fournisseurs vérifiés" />
    <ShopLayout>
        <div class="mx-auto max-w-[1400px] space-y-4 px-4">
            <div>
                <h1 class="text-xl font-extrabold">Fournisseurs vérifiés</h1>
                <p class="text-sm text-muted">Notre équipe contrôle chaque fournisseur avant sa mise en ligne. Vous commandez et échangez toujours sur DEAL TO DEAL.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3"><ShopCard v-for="s in shops.data" :key="s.id" :shop="s" /></div>
            <Pagination :links="shops.links" />
        </div>
    </ShopLayout>
</template>
