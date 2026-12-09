<?php

namespace Database\Seeders;

use App\Models\Posts;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Seed static footer pages (post type: page).
     *
     * @return void
     */
    public function run()
    {
        $pages = [
            [
                'title' => 'Kebijakan Privasi',
                'slug' => 'kebijakan-privasi',
                'type' => 'page',
                'content' => <<<'HTML'
<p>Kebijakan Privasi ini menjelaskan bagaimana kami mengumpulkan, menggunakan, menyimpan, dan melindungi informasi pribadi Anda saat mengakses atau melakukan transaksi di platform kami.</p>

<h5>1. Informasi yang Kami Kumpulkan</h5>
<ul>
    <li><strong>Data Akun:</strong> Nama lengkap, alamat email, nomor WhatsApp/telepon, serta kata sandi terenkripsi saat Anda mendaftar sebagai member.</li>
    <li><strong>Data Transaksi:</strong> User ID, Zone ID, Server game, nomor tujuan, produk yang dibeli, metode pembayaran, serta nomor invoice.</li>
    <li><strong>Data Teknis:</strong> Alamat IP, jenis perangkat/browser, waktu akses, dan log aktivitas untuk kebutuhan keamanan sistem.</li>
</ul>

<h5>2. Penggunaan Informasi</h5>
<p>Informasi yang dikumpulkan digunakan untuk:</p>
<ul>
    <li>Memproses pesanan top up game dan voucher digital secara otomatis dan akurat.</li>
    <li>Mengirimkan notifikasi status pembayaran dan penyelesaian pesanan melalui WhatsApp atau email.</li>
    <li>Memverifikasi pembayaran, menangani keluhan pelanggan, serta memproses pengembalian dana apabila terjadi kendala.</li>
    <li>Mencegah aktivitas penipuan, penyalahgunaan akun, atau transaksi ilegal.</li>
</ul>

<h5>3. Perlindungan &amp; Kerahasiaan Data</h5>
<p>Kami menjaga kerahasiaan data pribadi Anda dengan standar keamanan sistem yang sesuai. Kami tidak menjual, menyewakan, atau membagikan data pribadi Anda kepada pihak ketiga, kecuali kepada mitra pembayaran (payment gateway) dan penyedia layanan (provider) resmi yang diperlukan untuk menyelesaikan transaksi Anda atau apabila diwajibkan oleh hukum yang berlaku.</p>

<h5>4. Cookie &amp; Penyimpanan Sesi</h5>
<p>Kami menggunakan cookie dan penyimpanan sesi untuk menjaga status login Anda, mengingat preferensi tampilan, serta meningkatkan performa dan keamanan website.</p>

<h5>5. Hak Pengguna</h5>
<p>Anda berhak memperbarui data profil akun Anda atau menghubungi layanan pelanggan (Customer Service) kami apabila memerlukan bantuan terkait informasi akun dan privasi Anda.</p>

<h5>6. Perubahan Kebijakan</h5>
<p>Kebijakan Privasi ini dapat diperbarui sewaktu-waktu sesuai perkembangan layanan dan peraturan yang berlaku. Setiap perubahan akan langsung ditampilkan pada halaman ini.</p>
HTML,
            ],
            [
                'title' => 'Syarat Ketentuan',
                'slug' => 'syarat-ketentuan',
                'type' => 'page',
                'content' => <<<'HTML'
<p>Dengan mengakses dan melakukan transaksi di platform kami, Anda dianggap telah membaca, memahami, dan menyetujui seluruh Syarat dan Ketentuan berikut ini.</p>

<h5>1. Ketentuan Umum</h5>
<ul>
    <li>Layanan kami menyediakan produk digital berupa top up game, voucher digital, pulsa, dan layanan terkait secara online 24/7.</li>
    <li>Pengguna wajib berusia cakap hukum atau berada di bawah pengawasan orang tua/wali saat melakukan transaksi.</li>
    <li>Harga produk dapat berubah sewaktu-waktu mengikuti kebijakan provider atau publisher tanpa pemberitahuan sebelumnya.</li>
</ul>

<h5>2. Akun Member &amp; Keamanan</h5>
<ul>
    <li>Pengguna bertanggung jawab penuh atas kerahasiaan kata sandi, saldo akun, serta API Key (jika tersedia).</li>
    <li>Segala aktivitas dan transaksi yang terjadi melalui akun Anda menjadi tanggung jawab pemilik akun.</li>
    <li>Kami berhak menonaktifkan akun yang terindikasi melakukan pelanggaran, penipuan, atau penyalahgunaan sistem.</li>
</ul>

<h5>3. Tata Cara Pemesanan &amp; Keakuratan Data</h5>
<ul>
    <li>Pembeli wajib memastikan User ID, Zone ID, Server, nomor HP, atau data tujuan lainnya sudah benar sebelum melakukan pembayaran.</li>
    <li>Kesalahan pengisian data tujuan oleh pembeli merupakan tanggung jawab pembeli sepenuhnya dan transaksi yang sudah diproses berhasil tidak dapat dibatalkan.</li>
</ul>

<h5>4. Pembayaran &amp; Pemrosesan Pesanan</h5>
<ul>
    <li>Pembayaran harus diselesaikan sesuai nominal tagihan (termasuk kode unik/biaya admin jika ada) sebelum batas waktu invoice berakhir.</li>
    <li>Pesanan diproses secara otomatis setelah pembayaran terkonfirmasi lunas oleh sistem.</li>
    <li>Apabila terjadi gangguan dari pihak provider atau pemeliharaan server game, waktu pemrosesan dapat mengalami penyesuaian.</li>
</ul>

<h5>5. Larangan Penyalahgunaan</h5>
<p>Pengguna dilarang melakukan tindakan kecurangan, eksploitasi bug/celah sistem, spam request, penggunaan metode pembayaran ilegal (carding/chargeback sepihak), maupun tindakan lain yang merugikan platform dan pengguna lain.</p>

<h5>6. Batasan Tanggung Jawab</h5>
<p>Kami tidak bertanggung jawab atas kerugian yang timbul akibat kelalaian pengguna dalam memasukkan data tujuan, gangguan jaringan di sisi pengguna, atau kebijakan/sanksi dari pihak publisher game terkait.</p>
HTML,
            ],
            [
                'title' => 'Ketentuan Pengembalian Dana',
                'slug' => 'ketentuan-pengembalian-dana',
                'type' => 'page',
                'content' => <<<'HTML'
<p>Ketentuan Pengembalian Dana (Refund Policy) ini mengatur prosedur dan syarat pengajuan pengembalian dana untuk transaksi yang mengalami kendala pada platform kami.</p>

<h5>1. Ketentuan Umum Produk Digital</h5>
<p>Karena sifat produk yang berupa item digital dan diproses secara instan, transaksi yang sudah berstatus <strong>Selesai / Terkirim</strong> ke akun atau nomor tujuan tidak dapat dibatalkan maupun dikembalikan dananya.</p>

<h5>2. Kondisi yang Memenuhi Syarat Pengembalian Dana</h5>
<ul>
    <li><strong>Transaksi Gagal / Dibatalkan Sistem:</strong> Pembayaran sudah terkonfirmasi lunas, namun pesanan gagal diproses oleh sistem atau stok provider sedang kosong.</li>
    <li><strong>Kelebihan Pembayaran / Double Transfer:</strong> Pembeli secara tidak sengaja melakukan pembayaran ganda atau nominal melebihi tagihan yang terverifikasi oleh sistem mutasi kami.</li>
    <li><strong>Kendala Teknis Terverifikasi:</strong> Kesalahan sistem internal yang menyebabkan produk tidak terkirim setelah pembayaran dinyatakan valid.</li>
</ul>

<h5>3. Kondisi yang Tidak Dapat Diajukan Pengembalian Dana</h5>
<ul>
    <li>Kesalahan pengisian <strong>User ID, Zone ID, Server, atau nomor tujuan</strong> oleh pembeli yang menyebabkan item terkirim ke akun lain.</li>
    <li>Item/voucher sudah berhasil masuk atau digunakan pada akun tujuan.</li>
    <li>Pembayaran dilakukan melewati batas waktu kedaluwarsa invoice tanpa konfirmasi yang valid.</li>
    <li>Akun game tujuan terkena pembatasan, suspend, atau ban dari pihak publisher game.</li>
</ul>

<h5>4. Mekanisme Pengembalian Dana</h5>
<ul>
    <li>Untuk member terdaftar, dana akan dikembalikan ke <strong>Saldo Akun</strong> secara langsung agar dapat digunakan kembali untuk bertransaksi.</li>
    <li>Untuk pembeli tanpa akun atau kasus tertentu yang disetujui CS, pengembalian dana dapat diproses ke rekening bank atau e-wallet asal setelah proses verifikasi selesai (biaya transfer antarbank jika ada dapat menyesuaikan ketentuan bank).</li>
</ul>

<h5>5. Prosedur Pengajuan Klaim Refund</h5>
<p>Untuk mengajukan pengembalian dana, silakan hubungi Customer Service melalui WhatsApp resmi dengan menyertakan:</p>
<ol>
    <li>Nomor Invoice transaksi yang bermasalah.</li>
    <li>Bukti transfer / tangkapan layar pembayaran yang sah.</li>
    <li>Detail kendala yang dialami.</li>
</ol>
<p>Tim kami akan memverifikasi laporan Anda maksimal dalam 1x24 jam kerja.</p>
HTML,
            ],
            [
                'title' => 'Panduan Program Referral',
                'slug' => 'panduan-program-referral',
                'type' => 'page',
                'content' => <<<'HTML'
<p>Program Referral adalah program kemitraan bagi member untuk mendapatkan komisi atau bonus tambahan dengan mengajak teman, rekan, maupun komunitas gaming bertransaksi di platform kami.</p>

<h5>1. Keuntungan Program Referral</h5>
<ul>
    <li><strong>Tanpa Modal:</strong> Cukup menggunakan akun member aktif Anda untuk mulai membagikan kode/tautan referral.</li>
    <li><strong>Komisi Menarik:</strong> Dapatkan bonus saldo untuk setiap transaksi sukses yang memenuhi syarat dari pengguna yang Anda referensikan.</li>
    <li><strong>Transparan &amp; Otomatis:</strong> Riwayat perolehan bonus dan mutasi saldo tercatat rapi pada dashboard akun Anda.</li>
</ul>

<h5>2. Cara Mengikuti Program Referral</h5>
<ol>
    <li><strong>Daftar atau Masuk Akun:</strong> Buat akun member melalui halaman Registrasi atau login ke dashboard member.</li>
    <li><strong>Dapatkan Kode/Link Referral:</strong> Buka menu dashboard member untuk melihat kode atau tautan referral unik milik Anda (atau hubungi CS jika akun Anda memerlukan aktivasi fitur referral).</li>
    <li><strong>Bagikan ke Teman &amp; Komunitas:</strong> Sebarkan link atau kode referral melalui WhatsApp, Discord, Instagram, TikTok, YouTube, atau grup komunitas game.</li>
    <li><strong>Terima Komisi:</strong> Setiap pengguna baru yang mendaftar dan menyelesaikan transaksi sesuai ketentuan program akan memberikan komisi ke saldo akun Anda.</li>
</ol>

<h5>3. Syarat &amp; Ketentuan Referral</h5>
<ul>
    <li>Peserta wajib memiliki akun member yang aktif dan terverifikasi.</li>
    <li>Dilarang melakukan praktik kecurangan seperti membuat akun ganda (self-referral), manipulasi transaksi, atau spam link di tempat yang melanggar aturan.</li>
    <li>Komisi hanya dihitung dari transaksi yang berstatus <strong>Selesai (Completed)</strong> dan tidak berlaku untuk transaksi yang dibatalkan atau di-refund.</li>
    <li>Platform berhak menahan atau membatalkan komisi apabila ditemukan indikasi penyalahgunaan program.</li>
</ul>

<h5>4. Penggunaan Komisi</h5>
<p>Saldo komisi yang terkumpul dapat langsung digunakan untuk membeli berbagai produk game &amp; voucher digital di website, atau dicairkan sesuai syarat minimum penarikan yang berlaku melalui konfirmasi Customer Service.</p>
HTML,
            ],
            [
                'title' => 'Panduan Program Reseller',
                'slug' => 'panduan-program-reseller',
                'type' => 'page',
                'content' => <<<'HTML'
<p>Program Reseller dirancang khusus bagi pemilik konter pulsa, pengelola warnet, toko top up game, maupun penjual produk digital yang ingin mendapatkan harga lebih murah dan margin keuntungan lebih besar.</p>

<h5>1. Keuntungan Menjadi Reseller</h5>
<ul>
    <li><strong>Harga Khusus Reseller:</strong> Dapatkan potongan harga lebih hemat dibandingkan harga reguler untuk semua produk game, voucher, dan layanan lainnya (cek perbandingan di halaman Daftar Harga).</li>
    <li><strong>Proses Instan 24/7:</strong> Transaksi diproses otomatis oleh sistem kapan saja tanpa perlu menunggu jam operasional manual.</li>
    <li><strong>Sistem Deposit Saldo &amp; Mutasi:</strong> Kelola modal usaha lebih praktis dengan fitur deposit saldo dan pencatatan mutasi transaksi yang transparan.</li>
    <li><strong>Dukungan API Key:</strong> Tersedia akses API Key pada akun untuk integrasi otomatis ke website atau aplikasi jualan Anda sendiri.</li>
</ul>

<h5>2. Cara Bergabung Menjadi Reseller</h5>
<ol>
    <li><strong>Registrasi Akun Member:</strong> Daftar akun terlebih dahulu melalui menu Daftar Member di website.</li>
    <li><strong>Siapkan Saldo Awal:</strong> Login ke dashboard member dan lakukan pengisian saldo melalui menu Deposit sesuai kebutuhan transaksi Anda.</li>
    <li><strong>Ajukan Upgrade Level Reseller:</strong> Klik menu <strong>Join Reseller</strong> di dashboard member atau hubungi Admin melalui WhatsApp resmi dengan menyertakan email/nama akun Anda.</li>
    <li><strong>Mulai Berjualan:</strong> Setelah level akun diubah menjadi <strong>RESELLER</strong>, seluruh harga di halaman order otomatis menampilkan harga khusus Reseller.</li>
</ol>

<h5>3. Kewajiban &amp; Etika Reseller</h5>
<ul>
    <li>Reseller wajib memberikan informasi harga, estimasi proses, dan ketentuan produk secara jujur kepada pelanggan akhirnya.</li>
    <li>Reseller bertanggung jawab penuh atas kebenaran data pesanan (User ID, Zone ID, Server, nomor tujuan) yang diinput untuk pelanggannya.</li>
    <li>Dilarang menggunakan nama atau merek platform kami untuk tindakan penipuan kepada pihak mana pun.</li>
</ul>

<h5>4. Bantuan &amp; Konsultasi</h5>
<p>Jika Anda membutuhkan informasi lebih lanjut mengenai syarat minimum deposit, paket kemitraan, atau integrasi API Reseller, silakan hubungi Customer Service resmi kami melalui tombol WhatsApp yang tersedia.</p>
HTML,
            ],
        ];

        foreach ($pages as $page) {
            Posts::updateOrCreate(
                ['slug' => $page['slug']],
                $page
            );
        }
    }
}
