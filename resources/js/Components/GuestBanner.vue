<script setup>
import { Link } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';
import Icon from './Icon.vue';

// Re-shown 7 days after being closed, and again once the 10th link is saved.
const props = defineProps({ total: { type: Number, default: 0 } });

const KEY = 'linklaci.guestBanner';
const WEEK = 7 * 24 * 3600 * 1000;
const visible = ref(false);

onMounted(() => {
    let state = null;
    try {
        state = JSON.parse(localStorage.getItem(KEY) || 'null');
    } catch {
        state = null;
    }
    visible.value =
        !state || Date.now() - state.at > WEEK || (state.count < 10 && props.total >= 10);
});

function dismiss() {
    visible.value = false;
    try {
        localStorage.setItem(KEY, JSON.stringify({ at: Date.now(), count: props.total }));
    } catch {
        // ignore
    }
}
</script>

<template>
    <div v-if="visible" class="mx-5 my-1 flex items-center gap-2.5 rounded-[14px] bg-accent-soft py-2.5 pr-2 pl-3.5">
        <div class="min-w-0 flex-1">
            <strong class="text-[13px] text-accent-ink">Mode tamu</strong>
            <p class="mt-0.5 text-xs leading-snug text-accent-ink">
                Data tersimpan di HP ini saja. Masuk agar aman &amp; bisa dibuka di HP lain.
            </p>
        </div>
        <Link
            href="/masuk"
            class="flex h-11 flex-none items-center rounded-[10px] bg-accent px-3 text-xs font-bold text-white no-underline hover:bg-accent-dark"
        >
            Masuk
        </Link>
        <button
            type="button"
            aria-label="Tutup pengingat"
            class="flex h-11 w-9 flex-none items-center justify-center text-accent-ink"
            @click="dismiss"
        >
            <Icon name="close" :size="16" />
        </button>
    </div>
</template>
