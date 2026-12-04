<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Field from '../../Components/Field.vue';
import Icon from '../../Components/Icon.vue';
import { toast } from '../../composables/useToast';
import { inputClass, textareaClass } from '../../lib/ui';

const form = useForm({
    original_url: '',
    custom_title: '',
    title: '',
    shop_name: '',
    price: '',
    commission_rate: '',
    image_url: '',
    notes: '',
});
const showMore = ref(false);

async function pasteFromClipboard() {
    try {
        const text = await navigator.clipboard.readText();
        const match = text.match(/https?:\/\/[^\s<>"']+/);
        form.original_url = match ? match[0] : text.trim();
        if (!match) toast('Tidak ada link di clipboard', 'error');
    } catch {
        toast('Izinkan akses clipboard, atau tempel manual (tekan lama di kolom).', 'error', 3500);
    }
}

function submit() {
    form.post('/produk', { preserveScroll: true });
}
</script>

<template>
    <Head title="Tambah link" />
    <header class="flex items-center gap-2 px-5 pt-5 pb-2">
        <Link href="/" aria-label="Kembali" class="-ml-2.5 flex h-11 w-11 items-center justify-center rounded-xl text-ink">
            <Icon name="back" :size="22" :stroke="2.2" />
        </Link>
        <div>
            <h1 class="text-xl font-bold tracking-tight">Tambah link</h1>
            <p class="mt-0.5 text-xs text-muted">Simpan link sekarang, lengkapi kapan saja</p>
        </div>
    </header>

    <form id="add-form" class="flex flex-1 flex-col gap-3.5 px-5 pt-2 pb-40" novalidate @submit.prevent="submit">
        <Field id="original_url" label="Link Shopee" :error="form.errors.original_url">
            <input
                id="original_url"
                v-model="form.original_url"
                type="url"
                inputmode="url"
                autocomplete="off"
                placeholder="https://s.shopee.co.id/…"
                :class="inputClass"
                :aria-invalid="!!form.errors.original_url"
                aria-describedby="original_url-error"
                required
            />
        </Field>
        <button
            type="button"
            class="flex h-11 items-center justify-center gap-2 rounded-xl border border-field bg-white text-[13px] font-semibold text-[#333]"
            @click="pasteFromClipboard"
        >
            <Icon name="clipboard" :size="18" />
            Tempel dari clipboard
        </button>

        <Field id="custom_title" label="Nama panggilan (versi kamu)" :error="form.errors.custom_title" hint="Contoh: Serum glowing andalan">
            <input id="custom_title" v-model="form.custom_title" type="text" :class="inputClass" maxlength="200" />
        </Field>

        <div class="grid grid-cols-2 gap-2.5">
            <Field id="price" label="Harga" :error="form.errors.price">
                <input id="price" v-model="form.price" type="text" inputmode="numeric" placeholder="Rp89.000" :class="inputClass" />
            </Field>
            <Field id="commission_rate" label="Komisi (%)" :error="form.errors.commission_rate">
                <input id="commission_rate" v-model="form.commission_rate" type="text" inputmode="decimal" placeholder="8" :class="inputClass" />
            </Field>
        </div>

        <button
            type="button"
            class="flex h-11 items-center gap-1.5 self-start text-[13px] font-semibold text-accent"
            :aria-expanded="showMore"
            @click="showMore = !showMore"
        >
            <Icon name="chevron" :size="16" :class="showMore ? 'rotate-180' : ''" />
            {{ showMore ? 'Sembunyikan detail lain' : 'Isi detail lain (nama di Shopee, toko, foto, catatan)' }}
        </button>

        <template v-if="showMore">
            <Field id="title" label="Nama produk di Shopee" :error="form.errors.title">
                <input id="title" v-model="form.title" type="text" :class="inputClass" maxlength="500" />
            </Field>
            <Field id="shop_name" label="Nama toko" :error="form.errors.shop_name">
                <input id="shop_name" v-model="form.shop_name" type="text" :class="inputClass" />
            </Field>
            <Field id="image_url" label="Link foto produk" :error="form.errors.image_url" hint="Opsional. Foto tidak diunduh, hanya link-nya.">
                <input id="image_url" v-model="form.image_url" type="url" inputmode="url" :class="inputClass" />
            </Field>
            <Field id="notes" label="Catatan" :error="form.errors.notes">
                <textarea id="notes" v-model="form.notes" rows="3" :class="textareaClass"></textarea>
            </Field>
        </template>
    </form>

    <div class="fixed inset-x-0 bottom-0 z-40 mx-auto flex max-w-[480px] flex-col gap-1.5 border-t border-line-2 bg-white px-5 pt-3 pb-safe">
        <button
            type="submit"
            form="add-form"
            :disabled="form.processing"
            class="h-[52px] rounded-[14px] bg-accent text-[15px] font-bold text-white hover:bg-accent-dark disabled:opacity-60"
        >
            {{ form.processing ? 'Menyimpan…' : 'Simpan link' }}
        </button>
        <span class="text-center text-[11px] text-muted">Data yang belum lengkap tetap tersimpan dan bisa dilengkapi nanti</span>
    </div>
</template>
