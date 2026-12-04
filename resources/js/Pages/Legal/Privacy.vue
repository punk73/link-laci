<script setup>
import LegalPage from '../../Components/LegalPage.vue';
</script>

<template>
    <LegalPage title="Kebijakan Privasi" updated="4 Desember 2026">
        <p>Kebijakan ini menjelaskan data apa yang disimpan LinkLaci dan untuk apa.</p>
        <h2>Data yang kami simpan</h2>
        <ul>
            <li>Link produk, nama, harga, komisi, link foto, catatan, koleksi, dan tag yang kamu simpan.</li>
            <li>
                Jika masuk dengan Google: nama, alamat email, foto profil, dan ID akun Google. Kami hanya meminta izin
                <em>openid</em>, <em>email</em>, dan <em>profile</em>.
            </li>
            <li>
                Token perangkat acak untuk mengenali HP-mu. Di server hanya disimpan sidik (hash) token tersebut, beserta jenis
                browser dan waktu terakhir dipakai.
            </li>
            <li>Kredensial Shopee Affiliate (App ID dan Secret), disimpan terenkripsi dan tidak pernah dikirim ke browser.</li>
        </ul>
        <h2>Yang tidak kami lakukan</h2>
        <ul>
            <li>Tidak memakai sidik jari browser (fingerprinting) atau pelacak iklan.</li>
            <li>Tidak menjual atau membagikan datamu ke pihak lain.</li>
            <li>Tidak mengunduh foto produk; hanya menyimpan link-nya.</li>
        </ul>
        <h2>Pihak ketiga</h2>
        <p>
            Untuk mengisi info produk, server LinkLaci menghubungi Shopee (Shopee Affiliate Open API dan halaman produk) atas
            namamu. Data disimpan di penyedia database dan hosting yang dipakai untuk menjalankan aplikasi ini.
        </p>
        <h2>Penyimpanan dan penghapusan</h2>
        <ul>
            <li>Produk yang dihapus masuk sampah dan terhapus permanen setelah 30 hari.</li>
            <li>Akun tamu yang tidak aktif 180 hari dan tidak punya produk dihapus otomatis.</li>
            <li>Kamu bisa menghapus produk kapan saja, dan mengekspor datamu ke CSV.</li>
        </ul>
        <h2>Cookie dan penyimpanan lokal</h2>
        <p>
            LinkLaci memakai cookie sesi, cookie keamanan (CSRF), dan cookie token perangkat, serta menyimpan salinan token
            perangkat di penyimpanan lokal browser agar mode tamu tetap bisa dibuka.
        </p>
    </LegalPage>
</template>
