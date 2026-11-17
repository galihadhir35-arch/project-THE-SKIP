<?php
$pageTitle = 'Katalog Produk - MerchVerse';
$activeNav = 'shop';
include __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="page-head">
            <div>
                <h1>Katalog Produk</h1>
                <p class="muted">Merchandise resmi THE SKIP. Pilih varian, cek stok, lalu tambahkan ke keranjang.</p>
            </div>
            <a href="/merchverse/custom/studio.php" class="btn btn--primary">Butuh Custom Merch?</a>
        </div>

        <div class="catalog-toolbar">
            <div class="search-field">
                <span class="search-field__icon" aria-hidden="true"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input type="search" id="search-input" placeholder="Cari produk&hellip;" class="form-control" aria-label="Cari produk">
            </div>
            <div class="filter-chips" role="group" aria-label="Filter kategori">
                <button class="filter-chip active" data-category="all">Semua</button>
                <button class="filter-chip" data-category="apparel">Apparel</button>
                <button class="filter-chip" data-category="accessories">Accessories</button>
                <button class="filter-chip" data-category="collectibles">Collectibles</button>
            </div>
            <div class="sort-field">
                <label for="sort-select" class="visually-hidden">Urutkan</label>
                <select id="sort-select" class="form-control form-control--sm">
                    <option value="featured">Unggulan</option>
                    <option value="price-asc">Harga terendah</option>
                    <option value="price-desc">Harga tertinggi</option>
                    <option value="name">Nama A&ndash;Z</option>
                </select>
            </div>
        </div>

        <p class="results-count" id="results-count"></p>

        <div class="product-grid row g-3" id="product-grid"></div>

        <div class="empty-state" id="empty-state" hidden>
            <div class="empty-state__icon"><i class="bi bi-search icon icon--lg" aria-hidden="true"></i></div>
            <h3>Produk tidak ditemukan</h3>
            <p>Coba kata kunci atau kategori lain.</p>
            <a href="/merchverse/shop.php" class="btn btn--primary mt-m">Lihat Katalog</a>
        </div>

        <div class="cta-banner cta-banner--custom mt-l" id="catalog-custom-banner">
            <div class="cta-banner__text">
                <h2>Tidak menemukan yang cocok?</h2>
                <p>Buat merch sendiri dengan desain Anda. Harga final ditetapkan admin sebelum bayar.</p>
            </div>
            <a href="/merchverse/custom/studio.php" class="btn btn--primary">Buka Custom Studio</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>