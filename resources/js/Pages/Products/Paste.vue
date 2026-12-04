<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';
import Icon from '../../Components/Icon.vue';
import PasteRow from '../../Components/PasteRow.vue';
import { toast } from '../../composables/useToast';
import { api } from '../../lib/api';
import { textareaClass } from '../../lib/ui';

const props = defineProps({ prefill: String, maxLinks: Number });

const text = ref(props.prefill || '');
const rows = ref([]);
const summary = ref(null); // { found, merged, truncated }
const detecting = ref(false);
const saving = ref(false);
const errors = ref({});
const textarea = ref(null);

function newRow(r, previous) {
    // Keep what the user already chose/typed when the same link is detected again.
    if (previous) return { ...previous, existing: r.existing };
    return {
        ...r,
        action: r.existing ? (r.existing.trashed ? 'update' : 'skip') : 'save',
        open: false,
        fields: { custom_title: '', price: '', commission_rate: '', notes: '' },
    };
}

async function detect() {
    if (!text.value.trim()) {
        rows.value = [];
        summary.value = null;
        return;
    }
    detecting.value = true;
    errors.value = {};
    try {
        const data = await api('/api/links/preview', { method: 'POST', body: { text: text.value } });
        const byKey = Object.fromEntries(rows.value.map((r) => [r.key, r]));
        rows.value = data.rows.map((r) => newRow(r, byKey[r.key]));
        summary.value = { found: data.found, merged: data.merged, truncated: data.truncated };
        if (!data.rows.length) toast('Tidak ada link Shopee di teks ini', 'error');
    } catch (e) {
        toast(e.status === 422 ? 'Teks terlalu panjang' : 'Gagal mendeteksi link. Periksa koneksi.', 'error');
    } finally {
        detecting.value = false;
    }
}

// Pasting straight into the box detects right away.
function onPaste() {
    nextTick(detect);
}

async function pasteFromClipboard() {
    try {
        const clip = await navigator.clipboard.readText();
        if (!clip.trim()) return toast('Clipboard kosong', 'error');
        text.value = text.value.trim() ? `${text.value.trim()}\n${clip}` : clip;
        await detect();
    } catch {
        toast('Izinkan akses clipboard, atau tekan lama di kotak lalu pilih Tempel.', 'error', 3500);
        textarea.value?.focus();
    }
}

function removeRow(key) {
    rows.value = rows.value.filter((r) => r.key !== key);
}

const toSave = computed(() => rows.value.filter((r) => r.action !== 'skip'));
const dupCount = computed(() => rows.value.filter((r) => r.existing && !r.existing.trashed).length);

const summaryText = computed(() => {
    if (!summary.value) return '';
    const bits = [];
    if (summary.value.merged) bits.push(`${summary.value.merged} link ganda digabung`);
    if (dupCount.value) bits.push(`${dupCount.value} sudah tersimpan`);
    return bits.join(' · ');
});

function save() {
    if (!toSave.value.length || saving.value) return;
    saving.value = true;
    errors.value = {};
    const items = rows.value.map((r) => ({
        url: r.url,
        action: r.action,
        fields: Object.fromEntries(Object.entries(r.fields).filter(([, v]) => String(v).trim() !== '')),
    }));
    router.post(
        '/tambah',
        { items },
        {
            preserveState: true, // keep the rows if validation fails
            preserveScroll: true,
            onError: (e) => {
                errors.value = e;
                // Open rows with problems so the message is visible.
                rows.value.forEach((r, i) => {
                    if (Object.keys(e).some((k) => k.startsWith(`items.${i}.`))) r.open = true;
                });
                toast(e.items || 'Periksa isian yang ditandai merah', 'error');
            },
            onFinish: () => (saving.value = false),
        },
    );
}

onMounted(() => {
    if (text.value) detect();
    else textarea.value?.focus();
});
</script>

<template>
    <Head title="Tambah link" />
    <header class="flex items-center gap-2 px-5 pt-5 pb-2">
        <Link href="/" aria-label="Kembali" class="-ml-2.5 flex h-11 w-11 items-center justify-center rounded-xl text-ink">
            <Icon name="back" :size="22" :stroke="2.2" />
        </Link>
        <div>
            <h1 class="text-xl font-bold tracking-tight">Tambah link</h1>
            <p class="mt-0.5 text-xs text-muted">Tempel satu atau banyak link sekaligus</p>
        </div>
    </header>

    <main class="flex flex-1 flex-col gap-3 px-5 pt-2 pb-36">
        <label for="tempel" class="text-[13px] font-semibold text-[#333]">Tempel link di sini (boleh banyak sekaligus)</label>
        <textarea
            id="tempel"
            ref="textarea"
            v-model="text"
            rows="5"
            maxlength="20000"
            placeholder="Contoh: pesan WhatsApp berisi beberapa link s.shopee.co.id/…"
            :class="[textareaClass, 'min-h-28 text-[13px]']"
            @paste="onPaste"
        ></textarea>
        <div class="flex gap-2">
            <button
                type="button"
                class="flex h-11 flex-1 items-center justify-center gap-1.5 rounded-xl border border-field bg-white text-[13px] font-semibold text-[#333]"
                @click="pasteFromClipboard"
            >
                <Icon name="clipboard" :size="16" />
                Tempel dari clipboard
            </button>
            <button
                type="button"
                :disabled="detecting || !text.trim()"
                class="h-11 flex-1 rounded-xl bg-ink text-[13px] font-bold text-white disabled:opacity-50"
                @click="detect"
            >
                {{ detecting ? 'Mendeteksi…' : 'Deteksi link' }}
            </button>
        </div>

        <template v-if="summary">
            <div class="mt-1 flex flex-wrap items-baseline justify-between gap-x-3" role="status">
                <h2 class="text-[15px] font-bold">{{ rows.length }} link terdeteksi</h2>
                <span v-if="summaryText" class="text-xs text-muted">{{ summaryText }}</span>
            </div>
            <p v-if="summary.truncated" class="rounded-lg bg-wait px-2.5 py-2 text-xs text-wait-ink">
                Hanya {{ maxLinks }} link pertama yang diambil. Simpan dulu, lalu tempel sisanya.
            </p>
            <PasteRow
                v-for="(r, i) in rows"
                :key="r.key"
                :row="r"
                :index="i"
                :errors="errors"
                @remove="removeRow(r.key)"
            />
        </template>
    </main>

    <div
        v-if="rows.length"
        class="fixed inset-x-0 bottom-0 z-40 mx-auto flex max-w-[480px] flex-col gap-1.5 border-t border-line-2 bg-white px-5 pt-3 pb-safe"
    >
        <button
            type="button"
            :disabled="!toSave.length || saving"
            class="h-[52px] rounded-[14px] bg-accent text-[15px] font-bold text-white hover:bg-accent-dark disabled:opacity-50"
            @click="save"
        >
            {{ saving ? 'Menyimpan…' : toSave.length ? `Simpan ${toSave.length} link` : 'Semua dilewati' }}
        </button>
        <span class="text-center text-[11px] text-muted">Data yang belum lengkap tetap tersimpan dan bisa dilengkapi nanti</span>
    </div>
</template>
