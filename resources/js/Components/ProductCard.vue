<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { percent, priceLabel, rupiah, shortUrl } from '../lib/format';
import Icon from './Icon.vue';
import ProductThumb from './ProductThumb.vue';

const props = defineProps({
    product: { type: Object, required: true },
    selecting: Boolean,
    selected: Boolean,
    copied: Boolean,
});
defineEmits(['copy', 'favorite', 'toggle-select']);

const p = computed(() => props.product);
const subtitle = computed(() => {
    const parts = [p.value.shop_name || (p.value.status === 'partial' ? shortUrl(p.value.original_url) : null)];
    parts.push(p.value.copy_count ? `disalin ${p.value.copy_count}×` : null);
    return parts.filter(Boolean).join(' · ');
});
</script>

<template>
    <article
        class="flex items-center gap-3 rounded-2xl border bg-white p-3"
        :class="selected ? 'border-accent' : 'border-line'"
    >
        <button
            v-if="selecting"
            type="button"
            :aria-label="`Pilih ${p.display_title}`"
            :aria-pressed="selected"
            class="flex h-11 w-8 flex-none items-center justify-center"
            @click="$emit('toggle-select')"
        >
            <span
                class="flex h-7 w-7 items-center justify-center rounded-lg border-2 text-white"
                :class="selected ? 'border-accent bg-accent' : 'border-[#BDBDB6] bg-white'"
            >
                <Icon name="check" :size="16" :stroke="3" />
            </span>
        </button>

        <Link :href="`/produk/${p.id}`" class="flex-none" tabindex="-1" aria-hidden="true">
            <ProductThumb :src="p.image_url" :seed="p.id" />
        </Link>

        <div class="flex min-w-0 flex-1 flex-col gap-[3px]">
            <Link :href="`/produk/${p.id}`" class="truncate text-sm font-semibold text-ink no-underline">
                {{ p.display_title }}
            </Link>
            <span v-if="subtitle" class="truncate text-xs text-[#6B6B6B]">{{ subtitle }}</span>
            <div v-if="p.status === 'complete'" class="mt-0.5 flex flex-wrap items-center gap-1.5">
                <span class="text-sm font-bold">{{ priceLabel(p) }}</span>
                <span
                    v-if="p.commission_rate !== null"
                    class="rounded-md bg-commission px-1.5 py-[3px] text-[11px] font-semibold text-commission-ink"
                >
                    Komisi {{ percent(p.commission_rate) }}<template v-if="p.commission_estimate"> · ±{{ rupiah(p.commission_estimate) }}</template>
                </span>
            </div>
            <Link
                v-else
                :href="`/produk/${p.id}`"
                class="mt-0.5 self-start rounded-md bg-err px-1.5 py-[3px] text-[11px] font-semibold text-err-ink no-underline"
            >
                Belum lengkap · lengkapi
            </Link>
        </div>

        <div v-if="!selecting" class="flex flex-none flex-col items-center gap-1">
            <button
                type="button"
                class="flex h-9 w-11 items-center justify-center"
                :class="p.is_favorite ? 'text-star' : 'text-[#8A8A8A]'"
                :aria-label="p.is_favorite ? 'Hapus dari favorit' : 'Tambah ke favorit'"
                :aria-pressed="p.is_favorite"
                @click="$emit('favorite')"
            >
                <Icon name="star" :fill="p.is_favorite ? 'currentColor' : 'none'" />
            </button>
            <button
                type="button"
                class="h-11 min-w-16 rounded-xl border-[1.5px] border-accent px-3 text-[13px] font-bold transition-colors"
                :class="copied ? 'bg-accent text-white' : 'bg-white text-accent'"
                @click="$emit('copy')"
            >
                {{ copied ? 'Tersalin' : 'Salin' }}
            </button>
        </div>
    </article>
</template>
