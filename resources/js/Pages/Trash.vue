<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import Icon from '../Components/Icon.vue';
import ProductThumb from '../Components/ProductThumb.vue';

defineProps({ items: Array, days: Number });

function daysLeft(deletedAt, days) {
    const ms = new Date(deletedAt).getTime() + days * 86400000 - Date.now();
    return Math.max(0, Math.ceil(ms / 86400000));
}

function restore(p) {
    router.post(`/sampah/${p.id}/pulihkan`, {}, { preserveScroll: true });
}

function destroy(p) {
    if (confirm(`Hapus permanen "${p.display_title}"? Tidak bisa dibatalkan.`)) {
        router.delete(`/sampah/${p.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Sampah" />
    <header class="flex items-center gap-2 px-5 pt-5 pb-2">
        <Link href="/pengaturan" aria-label="Kembali" class="-ml-2.5 flex h-11 w-11 items-center justify-center rounded-xl text-ink">
            <Icon name="back" :size="22" :stroke="2.2" />
        </Link>
        <div>
            <h1 class="text-xl font-bold">Sampah</h1>
            <p class="mt-0.5 text-xs text-muted">Dihapus otomatis setelah {{ days }} hari</p>
        </div>
    </header>

    <main class="flex flex-col gap-2.5 px-5 pt-2 pb-10">
        <p v-if="!items.length" class="my-10 text-center text-sm text-muted">Sampah kosong.</p>
        <article v-for="p in items" :key="p.id" class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3">
            <ProductThumb :src="p.image_url" :seed="p.id" :size="48" />
            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                <span class="truncate text-sm font-semibold">{{ p.display_title }}</span>
                <span class="text-xs text-muted">Terhapus permanen dalam {{ daysLeft(p.deleted_at, days) }} hari</span>
            </div>
            <button
                type="button"
                :aria-label="`Pulihkan ${p.display_title}`"
                class="flex h-11 w-11 items-center justify-center rounded-xl border border-line-2 text-ok-ink"
                @click="restore(p)"
            >
                <Icon name="restore" :size="18" />
            </button>
            <button
                type="button"
                :aria-label="`Hapus permanen ${p.display_title}`"
                class="flex h-11 w-11 items-center justify-center rounded-xl border border-line-2 text-err-ink"
                @click="destroy(p)"
            >
                <Icon name="trash" :size="18" />
            </button>
        </article>
    </main>
</template>
