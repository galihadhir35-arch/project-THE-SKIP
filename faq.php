<?php
$pageTitle = 'FAQ - MerchVerse';
$activeNav = 'faq';
include __DIR__ . '/includes/header.php';

$faqs = [
    ['Bagaimana cara memesan merchandise?', 'Pilih produk di halaman Toko, pilih varian (ukuran/warna), tambahkan ke keranjang, lalu lanjut ke checkout. Anda perlu login terlebih dahulu.'],
    ['Apakah pembayaran di sini nyata?', 'Tidak. MerchVerse adalah proyek akademik. Pembayaran bersifat simulasi: unggah gambar bukti transfer demo, lalu admin memverifikasinya. Tidak ada uang sungguhan yang berpindah.'],
    ['Bagaimana cara kerja Custom Studio?', 'Pilih produk dasar, unggah desain Anda, dan kirim. Admin meninjau desain lalu menetapkan harga final per unit. Setelah Anda menyetujui penawaran, lanjutkan ke checkout seperti biasa.'],
    ['Berapa lama pesanan diproses?', 'Setelah pembayaran terverifikasi, pesanan masuk tahap diproses lalu dikirim. Nomor resi akan muncul di halaman detail pesanan.'],
    ['Bagaimana jika bukti pembayaran ditolak?', 'Anda akan melihat alasan penolakan di halaman detail pesanan dan dapat mengunggah bukti yang baru.'],
    ['Kurir apa yang tersedia?', 'JNE dan SiCepat ke seluruh Indonesia. Tarif ditampilkan saat checkout sesuai area tujuan.'],
];
?>

<section class="section">
    <div class="container" style="max-width: 760px;">
        <div class="page-head">
            <div>
                <h1>Pertanyaan Umum</h1>
                <p class="muted">Jawaban singkat seputar belanja dan Custom Studio.</p>
            </div>
        </div>
        <div class="accordion" id="faq-list">
            <?php foreach ($faqs as $i => [$q, $a]): ?>
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#faq-<?= $i ?>" aria-expanded="<?= $i ? 'false' : 'true' ?>">
                            <?= e($q) ?>
                        </button>
                    </h2>
                    <div id="faq-<?= $i ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faq-list">
                        <div class="accordion-body"><?= e($a) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
