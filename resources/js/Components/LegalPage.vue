<script setup>
import { Head } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({ title: String, updated: String });

function back() {
    if (window.history.length > 1) window.history.back();
    else window.location.href = '/';
}
</script>

<template>
    <Head :title="title" />
    <header class="flex items-center gap-2 px-5 pt-5 pb-2">
        <button type="button" aria-label="Kembali" class="-ml-2.5 flex h-11 w-11 items-center justify-center rounded-xl text-ink" @click="back">
            <Icon name="back" :size="22" :stroke="2.2" />
        </button>
        <h1 class="text-xl font-bold">{{ title }}</h1>
    </header>
    <article class="legal flex flex-col gap-3 px-5 pt-2 pb-12 text-[15px] leading-relaxed text-ink-2">
        <p class="text-xs text-muted">Terakhir diperbarui: {{ updated }}</p>
        <slot />
    </article>
</template>

<style scoped>
.legal :deep(h2) {
    margin-top: 0.75rem;
    font-size: 1rem;
    font-weight: 700;
    color: var(--color-ink);
}
.legal :deep(ul) {
    list-style: disc;
    padding-left: 1.25rem;
}
</style>
