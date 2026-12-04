<script setup>
import { Head, Link, usePage, useRemember } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import GuestBanner from '../Components/GuestBanner.vue';
import Icon from '../Components/Icon.vue';
import ProductCard from '../Components/ProductCard.vue';
import { useProductActions } from '../composables/useProductActions';
import { toast } from '../composables/useToast';
import { api } from '../lib/api';
import { copyText, shareLink } from '../lib/clipboard';

const props = defineProps({
    initial: Object,
    params: Object,
    total: Number,
    partialCount: Number,
});

const page = usePage();
const isGuest = computed(() => page.props.auth.user?.is_guest);

const tabs = [
    { key: 'semua', label: 'Semua' },
    { key: 'favorit', label: 'Favorit' },
    { key: 'sering', label: 'Sering dipakai' },
    { key: 'terbaru', label: 'Terbaru' },
];
const sorts = [
    { key: 'newest', label: 'Terbaru' },
    { key: 'most_copied', label: 'Paling sering disalin' },
    { key: 'recent_copied', label: 'Baru disalin' },
    { key: 'commission', label: 'Komisi tertinggi' },
    { key: 'price_low', label: 'Harga terendah' },
];

const filters = useRemember(
    { q: props.params.q || '', tab: props.params.tab || 'semua', sort: props.params.sort || 'newest', status: props.params.status || '' },
    'library-filters',
);
const items = ref(props.initial.items);
const hasMore = ref(props.initial.has_more);
const pageNo = ref(props.initial.page);
const loading = ref(false);
let requestId = 0;

async function load({ append = false } = {}) {
    const id = ++requestId;
    loading.value = true;
    try {
        const data = await api('/api/products', {
            query: { ...filters.value, page: append ? pageNo.value + 1 : 1 },
        });
        if (id !== requestId) return; // a newer search won
        items.value = append ? [...items.value, ...data.items] : data.items;
        hasMore.value = data.has_more;
        pageNo.value = data.page;
    } catch {
        if (id === requestId) toast('Gagal memuat. Periksa koneksi.', 'error');
    } finally {
        if (id === requestId) loading.value = false;
    }
}

let debounce;
watch(
    () => filters.value.q,
    () => {
        clearTimeout(debounce);
        debounce = setTimeout(() => load(), 250);
    },
);
watch(
    () => [filters.value.tab, filters.value.sort, filters.value.status],
    () => load(),
);

// Back-navigation restores remembered filters: re-run the query if they differ.
onMounted(() => {
    const f = filters.value;
    if (f.q !== (props.params.q || '') || f.tab !== (props.params.tab || 'semua') || f.sort !== (props.params.sort || 'newest') || f.status !== (props.params.status || '')) {
        load();
    }
});

// Infinite scroll
const sentinel = ref(null);
let observer;
onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            if (entries[0].isIntersecting && hasMore.value && !loading.value) load({ append: true });
        },
        { rootMargin: '400px' },
    );
    if (sentinel.value) observer.observe(sentinel.value);
});
onBeforeUnmount(() => observer?.disconnect());

const { justCopied, copyLink, toggleFavorite } = useProductActions();

// Multi-select
const selecting = ref(false);
const selected = ref(new Set());
function toggleSelecting() {
    selecting.value = !selecting.value;
    selected.value = new Set();
}
function toggleSelected(id) {
    const next = new Set(selected.value);
    next.has(id) ? next.delete(id) : next.add(id);
    selected.value = next;
}
const selectedItems = computed(() => items.value.filter((p) => selected.value.has(p.id)));

async function copySelected() {
    const list = selectedItems.value;
    if (!list.length) return;
    const ok = await copyText(list.map((p) => p.link).join('\n'));
    if (!ok) return toast('Gagal menyalin.', 'error');
    api('/api/products/copied', { method: 'POST', body: { ids: list.map((p) => p.id) } }).catch(() => {});
    list.forEach((p) => (p.copy_count = (p.copy_count || 0) + 1));
    toast(`${list.length} link disalin, satu per baris`);
    toggleSelecting();
}
async function shareSelected() {
    const list = selectedItems.value;
    if (!list.length) return;
    const text = list.map((p) => `${p.display_title}\n${p.link}`).join('\n\n');
    const result = await shareLink({ title: 'Link pilihan', text });
    if (result === 'unsupported') {
        await copyText(text);
        toast('Berbagi tidak didukung; teks disalin');
    }
    if (result !== 'cancelled') {
        api('/api/products/copied', { method: 'POST', body: { ids: list.map((p) => p.id) } }).catch(() => {});
        toggleSelecting();
    }
}

const searchInput = ref(null);
function clearSearch() {
    filters.value.q = '';
    nextTick(() => searchInput.value?.focus());
}
const emptyText = computed(() => {
    if (props.total === 0) return null;
    if (filters.value.q) return `Tidak ada produk yang cocok dengan "${filters.value.q}".`;
    if (filters.value.tab === 'favorit') return 'Belum ada favorit. Ketuk bintang di produk untuk menandainya.';
    if (filters.value.tab === 'sering') return 'Belum ada link yang pernah disalin.';
    return 'Tidak ada produk yang cocok.';
});
</script>

<template>
    <Head title="Pustaka link" />
    <header class="flex items-center justify-between px-5 pt-6 pb-2">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">LinkLaci</h1>
            <p class="mt-0.5 text-[13px] text-muted">{{ total }} link tersimpan</p>
        </div>
        <Link
            href="/pengaturan"
            aria-label="Pengaturan"
            class="flex h-11 w-11 items-center justify-center rounded-xl border border-line-2 bg-white text-[#333]"
        >
            <Icon name="settings" />
        </Link>
    </header>

    <GuestBanner v-if="isGuest" :total="total" />

    <div class="px-5 pt-2">
        <label for="cari" class="sr-only">Cari produk</label>
        <div class="flex h-12 items-center gap-2.5 rounded-[14px] border border-line-2 bg-white px-3.5 focus-within:border-accent">
            <Icon name="search" :size="18" class="text-[#6B6B6B]" />
            <input
                id="cari"
                ref="searchInput"
                v-model="filters.q"
                type="search"
                enterkeyhint="search"
                autocomplete="off"
                placeholder="Cari nama, toko, tag, catatan…"
                class="min-w-0 flex-1 bg-transparent text-[15px] text-ink outline-none placeholder:text-[#8A8A84] [&::-webkit-search-cancel-button]:hidden"
            />
            <button v-if="filters.q" type="button" aria-label="Hapus pencarian" class="-mr-2 flex h-11 w-9 items-center justify-center text-[#6B6B6B]" @click="clearSearch">
                <Icon name="close" :size="16" />
            </button>
        </div>
    </div>

    <nav class="flex gap-2 overflow-x-auto px-5 pt-3" aria-label="Tab pustaka">
        <button
            v-for="t in tabs"
            :key="t.key"
            type="button"
            :aria-pressed="filters.tab === t.key"
            class="h-11 flex-none rounded-full border px-3.5 text-[13px] font-semibold"
            :class="filters.tab === t.key ? 'border-accent bg-accent text-white' : 'border-line-2 bg-white text-[#333]'"
            @click="filters.tab = t.key"
        >
            {{ t.label }}
        </button>
    </nav>

    <div class="flex items-center gap-2 px-5 pt-2.5 pb-2">
        <label class="relative flex h-11 items-center rounded-[10px] border border-line-2 bg-white pr-7 pl-2.5 text-xs text-[#333]">
            <span class="sr-only">Urutkan</span>
            <span aria-hidden="true">Urutkan:&nbsp;</span>
            <select
                v-model="filters.sort"
                :disabled="filters.tab === 'sering' || filters.tab === 'terbaru'"
                class="appearance-none bg-transparent font-semibold outline-none disabled:opacity-50"
            >
                <option v-for="s in sorts" :key="s.key" :value="s.key">{{ s.label }}</option>
            </select>
            <Icon name="chevron" :size="14" class="pointer-events-none absolute right-2" />
        </label>
        <button
            v-if="partialCount > 0 || filters.status"
            type="button"
            :aria-pressed="filters.status === 'partial'"
            class="h-11 rounded-[10px] border px-2.5 text-xs font-semibold"
            :class="filters.status === 'partial' ? 'border-err-ink bg-err text-err-ink' : 'border-line-2 bg-white text-[#333]'"
            @click="filters.status = filters.status ? '' : 'partial'"
        >
            Belum lengkap ({{ partialCount }})
        </button>
        <button
            v-if="items.length"
            type="button"
            class="ml-auto h-11 rounded-[10px] border border-accent bg-white px-3 text-xs font-semibold text-accent"
            @click="toggleSelecting"
        >
            {{ selecting ? 'Batal' : 'Pilih' }}
        </button>
    </div>

    <main class="flex flex-1 flex-col gap-2.5 px-5 pt-1 pb-32" :aria-busy="loading">
        <div v-if="total === 0" class="mt-10 flex flex-col items-center gap-3 px-6 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-accent-soft text-accent">
                <Icon name="link" :size="28" />
            </span>
            <h2 class="text-base font-bold">Belum ada link</h2>
            <p class="text-sm text-muted">Tempel link afiliasi Shopee pertamamu. Nama, harga, dan komisi bisa dilengkapi nanti.</p>
        </div>
        <p v-else-if="!items.length && !loading" class="my-10 text-center text-sm text-[#6B6B6B]">{{ emptyText }}</p>

        <ProductCard
            v-for="p in items"
            :key="p.id"
            :product="p"
            :selecting="selecting"
            :selected="selected.has(p.id)"
            :copied="justCopied === p.id"
            @copy="copyLink(p)"
            @favorite="toggleFavorite(p)"
            @toggle-select="toggleSelected(p.id)"
        />
        <div ref="sentinel" class="h-1" aria-hidden="true"></div>
        <p v-if="loading && items.length" class="text-center text-xs text-muted">Memuat…</p>
    </main>

    <div class="pointer-events-none fixed inset-x-0 bottom-0 z-40 mx-auto max-w-[480px]">
        <Link
            v-if="!selecting"
            href="/tambah"
            class="pointer-events-auto absolute right-5 bottom-6 flex h-14 items-center gap-2 rounded-full bg-accent px-[22px] text-[15px] font-bold text-white no-underline shadow-[0_6px_18px_rgba(0,0,0,0.18)] hover:bg-accent-dark"
        >
            <Icon name="plus" :stroke="2.5" />
            Tempel link
        </Link>
        <div v-else class="pointer-events-auto flex items-center gap-2.5 border-t border-line-2 bg-white px-5 pt-3.5 pb-safe">
            <span class="flex-1 text-sm font-semibold">{{ selected.size }} dipilih</span>
            <button
                type="button"
                :disabled="!selected.size"
                class="h-11 rounded-xl border border-line-2 bg-white px-3.5 text-[13px] font-semibold text-[#333] disabled:opacity-50"
                @click="shareSelected"
            >
                Bagikan
            </button>
            <button
                type="button"
                :disabled="!selected.size"
                class="h-11 rounded-xl bg-accent px-4 text-[13px] font-bold text-white disabled:opacity-50"
                @click="copySelected"
            >
                Salin semua
            </button>
        </div>
    </div>
</template>
