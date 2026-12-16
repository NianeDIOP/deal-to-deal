<script setup>
import { Link } from '@inertiajs/vue3';
defineProps({ href: { type: String, default: '/' }, light: Boolean });
</script>

<template>
    <Link :href="href" class="flex items-center gap-2 shrink-0" aria-label="DEAL TO DEAL, accueil">
        <span class="grid h-10 w-10 place-items-center rounded-lg bg-white">
            <img src="/images/logo-deal-to-deal.png" alt="" class="h-9 w-9 object-contain" />
        </span>
        <span class="text-lg font-extrabold tracking-tight" :class="light ? 'text-white' : 'text-navy-900'">
            DEAL <span class="rounded bg-gold-500 px-1 text-xs text-navy-950 align-middle">TO</span> DEAL
        </span>
    </Link>
</template>
