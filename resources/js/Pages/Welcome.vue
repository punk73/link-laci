<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import Icon from '../Components/Icon.vue';
import { restoreFromStorage } from '../lib/device';

const page = usePage();
const user = computed(() => page.props.auth.user);
const googleEnabled = computed(() => page.props.features.google);
const restoring = ref(false);
const starting = ref(false);

onMounted(async () => {
    // Cookie gone but this phone still remembers its token: go straight back in.
    if (!user.value) {
        restoring.value = true;
        if (await restoreFromStorage()) {
            router.visit('/', { replace: true });
            return;
        }
        restoring.value = false;
    }
});

function tryAsGuest() {
    starting.value = true;
    router.post('/tamu', {}, { onFinish: () => (starting.value = false) });
}

const features = [
    { icon: 'clipboard', title: 'Tempel banyak link sekaligus', body: 'Langsung dari pesan WhatsApp atau catatan.' },
    { icon: 'bag', title: 'Info produk terisi otomatis', body: 'Nama, foto, harga, dan komisi.' },
    { icon: 'search', title: 'Cari, favoritkan, salin', body: 'Link yang dicari ketemu dalam hitungan detik.' },
];
</script>

<template>
    <Head title="Masuk" />
    <main class="flex min-h-dvh flex-col px-7 pt-16 pb-safe">
        <div class="flex h-16 w-16 items-center justify-center rounded-[18px] bg-accent text-white">
            <Icon name="link" :size="32" />
        </div>
        <h1 class="mt-7 text-[32px] font-bold tracking-tight">LinkLaci</h1>
        <p class="mt-2.5 text-[17px] leading-snug text-ink-2">
            Semua link afiliasi Shopee-mu, siap disalin dalam satu ketukan.
        </p>

        <ul class="mt-9 flex flex-col gap-[18px]">
            <li v-for="f in features" :key="f.title" class="flex items-start gap-3.5">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-accent-soft text-accent">
                    <Icon :name="f.icon" />
                </span>
                <div>
                    <strong class="text-[15px]">{{ f.title }}</strong>
                    <p class="mt-0.5 text-[13px] text-muted">{{ f.body }}</p>
                </div>
            </li>
        </ul>

        <div class="mt-auto flex flex-col gap-3.5 pt-10">
            <p v-if="restoring" class="text-center text-sm text-muted" role="status">Memulihkan data di HP ini…</p>
            <template v-else>
                <a
                    v-if="googleEnabled"
                    href="/auth/google"
                    class="flex h-14 items-center justify-center gap-3 rounded-[14px] border border-[#C9C9C3] bg-white text-base font-semibold text-ink no-underline"
                >
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 48 48">
                        <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z" />
                        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z" />
                        <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z" />
                        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z" />
                    </svg>
                    Masuk dengan Google
                </a>
                <Link
                    v-if="user"
                    href="/"
                    class="flex h-12 items-center justify-center rounded-[14px] text-[15px] font-semibold text-accent no-underline"
                >
                    Kembali ke pustaka
                </Link>
                <button
                    v-else
                    type="button"
                    :disabled="starting"
                    class="flex items-center justify-center rounded-[14px] text-[15px] font-semibold disabled:opacity-60"
                    :class="googleEnabled ? 'h-12 text-accent' : 'h-14 bg-accent text-white hover:bg-accent-dark'"
                    @click="tryAsGuest"
                >
                    {{ starting ? 'Menyiapkan…' : 'Coba dulu tanpa login' }}
                </button>
                <p class="text-center text-xs leading-normal text-muted">
                    Dengan melanjutkan, kamu menyetujui
                    <Link href="/syarat" class="text-accent underline">Syarat Layanan</Link> dan
                    <Link href="/privasi" class="text-accent underline">Kebijakan Privasi</Link>.
                </p>
            </template>
        </div>
    </main>
</template>
