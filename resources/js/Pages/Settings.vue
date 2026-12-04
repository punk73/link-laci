<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icon from '../Components/Icon.vue';

defineProps({ counts: Object });

const page = usePage();
const user = computed(() => page.props.auth.user);

function logout() {
    if (confirm('Keluar dari akun ini di HP ini?')) router.post('/keluar');
}
</script>

<template>
    <Head title="Pengaturan" />
    <header class="flex items-center gap-2 px-5 pt-5 pb-2">
        <Link href="/" aria-label="Kembali" class="-ml-2.5 flex h-11 w-11 items-center justify-center rounded-xl text-ink">
            <Icon name="back" :size="22" :stroke="2.2" />
        </Link>
        <h1 class="text-xl font-bold">Pengaturan</h1>
    </header>

    <main class="flex flex-col gap-4 px-5 pt-2 pb-10">
        <section class="rounded-2xl border border-line bg-white p-4" aria-labelledby="akun">
            <h2 id="akun" class="text-xs font-semibold tracking-wide text-muted uppercase">Akun</h2>
            <template v-if="user.is_guest">
                <p class="mt-2 text-[15px] font-semibold">Mode tamu</p>
                <p class="mt-1 text-[13px] leading-snug text-muted">
                    {{ counts.products }} link tersimpan di HP ini saja. Kalau data browser dihapus atau HP hilang, link ikut hilang.
                    Masuk dengan Google agar aman dan bisa dibuka di HP lain.
                </p>
                <Link
                    href="/masuk"
                    class="mt-3 flex h-11 items-center justify-center rounded-xl bg-accent text-sm font-bold text-white no-underline hover:bg-accent-dark"
                >
                    Masuk dengan Google
                </Link>
            </template>
            <template v-else>
                <div class="mt-2 flex items-center gap-3">
                    <img v-if="user.avatar_url" :src="user.avatar_url" alt="" referrerpolicy="no-referrer" class="h-10 w-10 rounded-full" />
                    <div class="min-w-0">
                        <p class="truncate text-[15px] font-semibold">{{ user.name }}</p>
                        <p class="truncate text-[13px] text-muted">{{ user.email }}</p>
                    </div>
                </div>
                <button
                    type="button"
                    class="mt-3 flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-line-2 text-sm font-semibold text-[#333]"
                    @click="logout"
                >
                    <Icon name="logout" :size="18" />
                    Keluar
                </button>
            </template>
        </section>

        <section class="rounded-2xl border border-line bg-white" aria-label="Data">
            <Link href="/sampah" class="flex h-14 items-center gap-3 px-4 text-[15px] text-ink no-underline">
                <Icon name="trash" :size="18" class="text-muted" />
                <span class="flex-1">Sampah</span>
                <span class="text-sm text-muted">{{ counts.trash }}</span>
            </Link>
        </section>

        <section class="rounded-2xl border border-line bg-white" aria-label="Info">
            <Link href="/syarat" class="flex h-14 items-center gap-3 border-b border-line px-4 text-[15px] text-ink no-underline">
                <Icon name="shield" :size="18" class="text-muted" />
                Syarat Layanan
            </Link>
            <Link href="/privasi" class="flex h-14 items-center gap-3 px-4 text-[15px] text-ink no-underline">
                <Icon name="shield" :size="18" class="text-muted" />
                Kebijakan Privasi
            </Link>
        </section>
    </main>
</template>
