<script setup>
import { computed } from 'vue';
import { percent, rupiah, shortUrl } from '../lib/format';
import { inputClass } from '../lib/ui';
import Icon from './Icon.vue';
import ProductThumb from './ProductThumb.vue';

const props = defineProps({
    row: { type: Object, required: true },
    index: { type: Number, required: true },
    errors: { type: Object, default: () => ({}) },
});
defineEmits(['remove']);

const r = computed(() => props.row);

const dateFmt = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

const chip = computed(() => {
    if (r.value.existing?.trashed) return { text: 'Ada di sampah', cls: 'bg-wait text-wait-ink' };
    if (r.value.existing) return { text: 'Sudah tersimpan', cls: 'bg-commission text-commission-ink' };
    return { text: 'Siap', cls: 'bg-ok text-ok-ink' };
});

const title = computed(() => r.value.fields.custom_title || r.value.existing?.display_title || shortUrl(r.value.url));

const meta = computed(() => {
    const e = r.value.existing;
    if (e?.trashed) return 'Dihapus, bisa dipulihkan';
    if (e) return `Sudah ada sejak ${dateFmt.format(new Date(e.created_at))}`;
    const f = r.value.fields;
    const bits = [f.price ? rupiah(String(f.price).replace(/\D/g, '')) : null, f.commission_rate ? `Komisi ${percent(Number(String(f.commission_rate).replace(',', '.')))}` : null].filter(Boolean);
    if (bits.length) return bits.join(' · ');
    return r.value.is_short ? 'Link pendek · nama & harga bisa dilengkapi nanti' : 'Nama & harga bisa dilengkapi nanti';
});

const choices = computed(() =>
    r.value.existing?.trashed
        ? [['skip', 'Lewati'], ['update', 'Pulihkan']]
        : [['skip', 'Lewati'], ['update', 'Perbarui']],
);

const err = (field) => props.errors[`items.${props.index}.fields.${field}`];
const hasErrors = computed(() => Object.keys(props.errors).some((k) => k.startsWith(`items.${props.index}.`)));
const id = (field) => `row-${props.index}-${field}`;
</script>

<template>
    <article
        class="flex flex-col gap-2 rounded-[14px] border bg-white p-2.5"
        :class="[hasErrors ? 'border-err-ink' : 'border-line', r.action === 'skip' ? 'opacity-70' : '']"
    >
        <div class="flex items-center gap-2.5">
            <ProductThumb :src="r.existing?.image_url" :seed="index" :size="48" />
            <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
                <span class="truncate text-[13px] font-semibold">{{ title }}</span>
                <span class="truncate text-xs text-muted">{{ meta }}</span>
            </div>
            <button
                type="button"
                aria-label="Buang dari daftar"
                class="flex h-11 w-11 flex-none items-center justify-center text-[#6B6B6B]"
                @click="$emit('remove')"
            >
                <Icon name="close" :size="18" />
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-md px-2 py-1 text-[11px] font-bold" :class="chip.cls">{{ chip.text }}</span>
            <div v-if="r.existing" class="ml-auto flex gap-1.5" role="group" :aria-label="`Tindakan untuk ${title}`">
                <button
                    v-for="[value, label] in choices"
                    :key="value"
                    type="button"
                    :aria-pressed="r.action === value"
                    class="h-11 rounded-[10px] border px-3 text-xs font-semibold"
                    :class="r.action === value ? 'border-accent bg-accent text-white' : 'border-field bg-white text-[#333]'"
                    @click="r.action = value"
                >
                    {{ label }}
                </button>
            </div>
            <button
                v-if="r.action !== 'skip'"
                type="button"
                class="flex h-11 items-center gap-1 px-1 text-xs font-bold text-accent"
                :class="r.existing ? '' : 'ml-auto'"
                :aria-expanded="r.open"
                @click="r.open = !r.open"
            >
                {{ r.open ? 'Tutup' : 'Isi manual' }}
                <Icon name="chevron" :size="14" :class="r.open ? 'rotate-180' : ''" />
            </button>
        </div>

        <div v-if="r.open && r.action !== 'skip'" class="grid grid-cols-2 gap-2 border-t border-line pt-2.5">
            <div class="col-span-2 flex flex-col gap-1">
                <label :for="id('custom_title')" class="text-xs font-semibold text-[#444]">Nama panggilan</label>
                <input :id="id('custom_title')" v-model="r.fields.custom_title" type="text" maxlength="200" :class="inputClass" />
                <span v-if="err('custom_title')" class="text-xs text-err-ink">{{ err('custom_title') }}</span>
            </div>
            <div class="flex flex-col gap-1">
                <label :for="id('price')" class="text-xs font-semibold text-[#444]">Harga</label>
                <input :id="id('price')" v-model="r.fields.price" type="text" inputmode="numeric" placeholder="Rp89.000" :class="inputClass" :aria-invalid="!!err('price')" />
                <span v-if="err('price')" class="text-xs text-err-ink">{{ err('price') }}</span>
            </div>
            <div class="flex flex-col gap-1">
                <label :for="id('commission_rate')" class="text-xs font-semibold text-[#444]">Komisi (%)</label>
                <input :id="id('commission_rate')" v-model="r.fields.commission_rate" type="text" inputmode="decimal" placeholder="8" :class="inputClass" :aria-invalid="!!err('commission_rate')" />
                <span v-if="err('commission_rate')" class="text-xs text-err-ink">{{ err('commission_rate') }}</span>
            </div>
            <div class="col-span-2 flex flex-col gap-1">
                <label :for="id('notes')" class="text-xs font-semibold text-[#444]">Catatan</label>
                <input :id="id('notes')" v-model="r.fields.notes" type="text" :class="inputClass" />
            </div>
        </div>
    </article>
</template>
