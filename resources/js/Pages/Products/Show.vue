<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, reactive, watch } from 'vue';
import Field from '../../Components/Field.vue';
import Icon from '../../Components/Icon.vue';
import ProductThumb from '../../Components/ProductThumb.vue';
import { useProductActions } from '../../composables/useProductActions';
import { rupiah, timeAgo } from '../../lib/format';
import { inputClass, textareaClass } from '../../lib/ui';

const props = defineProps({ product: Object });

// Local copy so copy counts / favourite update without a reload.
const p = reactive({ ...props.product });
watch(() => props.product, (next) => Object.assign(p, next));

const form = useForm({
    custom_title: props.product.custom_title ?? '',
    title: props.product.title ?? '',
    shop_name: props.product.shop_name ?? '',
    price: props.product.price ?? '',
    commission_rate: props.product.commission_rate ?? '',
    original_url: props.product.original_url,
    affiliate_link: props.product.affiliate_link ?? '',
    image_url: props.product.image_url ?? '',
    notes: props.product.notes ?? '',
});

const { justCopied, copyLink, copyWithText, share, toggleFavorite } = useProductActions();

const estimate = computed(() => {
    const price = Number(String(form.price).replace(/\D/g, '')) || null;
    const rate = Number(String(form.commission_rate).replace(',', '.').replace(/[^\d.]/g, '')) || null;
    return price && rate ? Math.round((price * rate) / 100) : null;
});

const syncChip = computed(() => {
    if (p.status === 'partial') return { text: 'Belum lengkap · isi nama dan harga', cls: 'bg-err text-err-ink' };
    if (p.source === 'api' && p.last_synced_at)
        return { text: `Otomatis dari Shopee · diperbarui ${timeAgo(p.last_synced_at)}`, cls: 'bg-ok text-ok-ink' };
    return { text: 'Diisi manual', cls: 'bg-wait text-wait-ink' };
});

function save() {
    form.put(`/produk/${p.id}`, {
        preserveScroll: true,
        onSuccess: () => form.defaults(), // current values become the new "saved" state
    });
}

function destroy() {
    if (confirm('Pindahkan produk ini ke sampah? Bisa dipulihkan dalam 30 hari.')) {
        router.delete(`/produk/${p.id}`);
    }
}
</script>

<template>
    <Head :title="p.display_title" />
    <header class="flex items-center gap-2 px-5 pt-5 pb-2">
        <Link href="/" aria-label="Kembali" class="-ml-2.5 flex h-11 w-11 items-center justify-center rounded-xl text-ink">
            <Icon name="back" :size="22" :stroke="2.2" />
        </Link>
        <h1 class="flex-1 text-xl font-bold">Detail produk</h1>
        <button
            type="button"
            aria-label="Hapus produk"
            class="flex h-11 w-11 items-center justify-center rounded-xl border border-line-2 bg-white text-err-ink"
            @click="destroy"
        >
            <Icon name="trash" :size="18" />
        </button>
    </header>

    <form id="edit-form" class="flex flex-1 flex-col gap-3.5 px-5 pt-2 pb-44" novalidate @submit.prevent="save">
        <div class="relative flex h-[170px] items-center justify-center overflow-hidden rounded-2xl bg-accent-soft">
            <img
                v-if="p.image_url"
                :src="p.image_url"
                :alt="p.display_title"
                referrerpolicy="no-referrer"
                class="h-full w-full object-contain"
            />
            <ProductThumb v-else :size="120" :seed="p.id" class="!bg-transparent" />
            <button
                type="button"
                class="absolute top-2.5 right-2.5 flex h-11 w-11 items-center justify-center rounded-full bg-white"
                :class="p.is_favorite ? 'text-star' : 'text-[#8A8A8A]'"
                :aria-label="p.is_favorite ? 'Hapus dari favorit' : 'Tambah ke favorit'"
                :aria-pressed="p.is_favorite"
                @click="toggleFavorite(p)"
            >
                <Icon name="star" :size="22" :fill="p.is_favorite ? 'currentColor' : 'none'" />
            </button>
        </div>

        <div class="flex items-center gap-2">
            <span class="flex-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold" :class="syncChip.cls">{{ syncChip.text }}</span>
            <span v-if="p.copy_count" class="text-xs text-muted">disalin {{ p.copy_count }}×</span>
        </div>

        <Field id="custom_title" label="Nama panggilan (versi kamu)" :error="form.errors.custom_title">
            <input id="custom_title" v-model="form.custom_title" type="text" maxlength="200" :class="inputClass" />
        </Field>

        <Field id="title" label="Nama produk di Shopee" :error="form.errors.title">
            <input id="title" v-model="form.title" type="text" maxlength="500" :class="inputClass" />
        </Field>

        <Field id="shop_name" label="Nama toko" :error="form.errors.shop_name">
            <input id="shop_name" v-model="form.shop_name" type="text" :class="inputClass" />
        </Field>

        <div class="grid grid-cols-2 gap-2.5">
            <Field id="price" label="Harga" :error="form.errors.price">
                <input id="price" v-model="form.price" type="text" inputmode="numeric" placeholder="Rp89.000" :class="inputClass" />
            </Field>
            <Field id="commission_rate" label="Komisi (%)" :error="form.errors.commission_rate">
                <input id="commission_rate" v-model="form.commission_rate" type="text" inputmode="decimal" placeholder="8" :class="inputClass" />
            </Field>
        </div>
        <span v-if="estimate" class="-mt-1 self-start rounded-lg bg-commission px-2.5 py-1.5 text-xs font-semibold text-commission-ink">
            Perkiraan komisi ±{{ rupiah(estimate) }} per terjual
        </span>

        <div class="flex flex-col gap-1.5">
            <span class="text-xs font-semibold text-[#444]">Link untuk dibagikan</span>
            <div class="flex h-11 items-center gap-2 rounded-xl border border-field bg-[#FAFAF8] pr-1 pl-3">
                <span class="flex-1 truncate text-[13px] text-[#333]">{{ p.link }}</span>
                <button
                    type="button"
                    aria-label="Salin link"
                    class="flex h-11 w-11 items-center justify-center rounded-lg text-accent"
                    @click="copyLink(p)"
                >
                    <Icon name="copy" :size="18" />
                </button>
            </div>
        </div>

        <Field id="affiliate_link" label="Link afiliasi (link pendek)" :error="form.errors.affiliate_link" hint="Kosongkan untuk memakai link asli.">
            <input id="affiliate_link" v-model="form.affiliate_link" type="url" inputmode="url" :class="inputClass" />
        </Field>
        <Field id="original_url" label="Link asli" :error="form.errors.original_url">
            <input id="original_url" v-model="form.original_url" type="url" inputmode="url" :class="inputClass" />
        </Field>
        <Field id="image_url" label="Link foto produk" :error="form.errors.image_url">
            <input id="image_url" v-model="form.image_url" type="url" inputmode="url" :class="inputClass" />
        </Field>
        <Field id="notes" label="Catatan" :error="form.errors.notes">
            <textarea id="notes" v-model="form.notes" rows="3" :class="textareaClass"></textarea>
        </Field>

        <button
            type="submit"
            :disabled="form.processing || !form.isDirty"
            class="h-12 rounded-[14px] border border-accent bg-white text-[15px] font-bold text-accent disabled:border-field disabled:text-[#8A8A84]"
        >
            {{ form.processing ? 'Menyimpan…' : form.isDirty ? 'Simpan perubahan' : 'Tersimpan' }}
        </button>
    </form>

    <div class="fixed inset-x-0 bottom-0 z-40 mx-auto flex max-w-[480px] flex-col gap-2 border-t border-line-2 bg-white px-5 pt-3 pb-safe">
        <button
            type="button"
            class="h-[52px] rounded-[14px] bg-accent text-[15px] font-bold text-white hover:bg-accent-dark"
            @click="copyLink(p)"
        >
            {{ justCopied === p.id ? 'Tersalin' : 'Salin link' }}
        </button>
        <div class="grid grid-cols-3 gap-2">
            <button type="button" class="h-11 rounded-xl border border-field bg-white text-xs font-semibold text-[#333]" @click="copyWithText(p)">
                Salin + teks
            </button>
            <button type="button" class="h-11 rounded-xl border border-field bg-white text-xs font-semibold text-[#333]" @click="share(p)">
                Bagikan
            </button>
            <a
                :href="p.link"
                target="_blank"
                rel="noopener noreferrer"
                class="flex h-11 items-center justify-center rounded-xl border border-field bg-white text-xs font-semibold text-[#333] no-underline"
            >
                Buka di Shopee
            </a>
        </div>
    </div>
</template>
