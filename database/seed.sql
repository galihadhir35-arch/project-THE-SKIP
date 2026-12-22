-- ==========================================================================
-- MerchVerse Seed Data
-- Data awal untuk development & testing lokal.
-- PERINGATAN: File ini menjalankan TRUNCATE pada tabel utama di database `merchverse`.
-- JANGAN jalankan pada database produksi atau tanpa backup terlebih dahulu!
-- ==========================================================================

-- USE `merchverse`;  (dinonaktifkan: pilih database di phpMyAdmin atau sebut namanya di perintah mysql)

-- ==========================================================================
-- HAPUS DATA EXISTING (untuk re-seed)
-- ==========================================================================
-- Memakai DELETE (urutan anak ke induk), bukan TRUNCATE: TRUNCATE ditolak (#1701)
-- pada hosting yang tetap memeriksa foreign key walau FOREIGN_KEY_CHECKS dimatikan.
DELETE FROM `order_status_history`;
DELETE FROM `payments`;
DELETE FROM `order_items`;
DELETE FROM `orders`;
DELETE FROM `custom_requests`;
DELETE FROM `shipping_rates`;
DELETE FROM `product_images`;
DELETE FROM `product_variants`;
DELETE FROM `products`;
DELETE FROM `categories`;
DELETE FROM `users`;

-- ==========================================================================
-- 1. USERS
-- Catatan: Ganti password hash di bawah sebelum digunakan di lingkungan publik.
-- Hash dibuat dengan password_hash(..., PASSWORD_DEFAULT).
-- ==========================================================================
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `is_active`, `created_at`) VALUES
('u1', 'Budi Santoso', 'buyer@merchverse.com', '$2y$10$Vz8VwggBj9jub33hJA.kAuCG7wktsMLIkzQPCurKxS5izoSDf9Dau', 'buyer', 1, '2026-10-01 10:00:00'),
('u2', 'Admin MerchVerse', 'admin@merchverse.com', '$2y$10$Tccq3LgxbdCIsfb0RhUTR.a1RQsaQXA2FEBWVSrlKHN.lnT2RZaXG', 'admin', 1, '2026-10-01 10:00:00');

-- ==========================================================================
-- 2. CATEGORIES
-- ==========================================================================
INSERT INTO `categories` (`id`, `name`, `slug`, `is_active`, `created_at`) VALUES
('cat1', 'Apparel', 'apparel', 1, '2026-10-01 10:00:00'),
('cat2', 'Accessories', 'accessories', 1, '2026-10-01 10:00:00'),
('cat3', 'Collectibles', 'collectibles', 1, '2026-10-01 10:00:00');

-- ==========================================================================
-- 3. PRODUCTS
-- ==========================================================================
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `description`, `product_type`, `base_price`, `cover_image`, `is_active`, `featured`, `in_stock`, `created_at`, `updated_at`) VALUES
('p1', 'cat1', 'The Skip Classic Logo Tee', 'classic-logo-t-shirt',
 'Kaos katun combed 24s dengan sablon logo THE SKIP di dada. Potongan regular fit, tahan sablon, dan nyaman untuk konser maupun harian.',
 'official', 175000, 'images/products/tshirt-classic.jpg', 1, 1, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

('p2', 'cat1', 'Tour 2026 Hoodie', 'tour-hoodie',
 'Hoodie fleece 320 gsm dengan bordir logo di dada dan sablon jadwal Tour 2026 di punggung. Berat, hangat, dan dibuat untuk musim konser.',
 'official', 320000, 'images/products/hoodie depan.jpg', 1, 1, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

('p3', 'cat2', 'Logo Enamel Pin Set', 'band-enamel-pin-set',
 'Tiga pin enamel hard-enamel dengan pengunci karet: monogram THE SKIP, wordmark, dan simbol tur. Dikemas dalam kartu edisi terbatas.',
 'official', 95000, 'images/products/Logo Enamel Pin Set.jpg', 1, 1, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

('p4', 'cat3', 'Self-Titled LP — Edisi Vinyl', 'vinyl-record',
 'Album debut THE SKIP dalam piringan hitam 12 inci, cover bukaan, dan buku lirik 12 halaman. Termasuk poster tur selama persediaan masih ada.',
 'official', 450000, 'images/products/vinyl.jpg', 1, 1, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

('p5', 'cat1', 'Custom Base T-Shirt', 'custom-base-t-shirt',
 'Produk dasar kaos untuk Custom Merch Studio. Pilih ukuran dan warna, unggah desain sendiri, lalu lihat preview mockup.',
 'custom_base', 120000, 'images/products/custom tshirt.jpg', 1, 0, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

('p6', 'cat1', 'Custom Base Hoodie', 'custom-base-hoodie',
 'Hoodie dasar untuk Custom Merch Studio dengan desain unggahan Anda. Bahan fleece lembut dengan sablon berkualitas.',
 'custom_base', 220000, 'images/products/custom hoodie.jpg', 1, 0, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00');

-- ==========================================================================
-- 4. PRODUCT IMAGES
-- ==========================================================================
INSERT INTO `product_images` (`id`, `product_id`, `file_path`, `alt_text`, `sort_order`, `created_at`) VALUES
('img1', 'p1', 'images/products/tshirt-classic.jpg', 'The Skip Classic Logo Tee - Depan', 0, '2026-10-01 10:00:00'),
('img2', 'p1', 'images/products/tshirt-classic-back.jpg', 'The Skip Classic Logo Tee - Belakang', 1, '2026-10-01 10:00:00'),
('img3', 'p2', 'images/products/hoodie depan.jpg', 'Tour 2026 Hoodie - Depan', 0, '2026-10-01 10:00:00'),
('img4', 'p2', 'images/products/hodie belakang.jpg', 'Tour 2026 Hoodie - Belakang', 1, '2026-10-01 10:00:00'),
('img5', 'p3', 'images/products/Logo Enamel Pin Set.jpg', 'Logo Enamel Pin Set', 0, '2026-10-01 10:00:00'),
('img6', 'p4', 'images/products/vinyl.jpg', 'Self-Titled LP Vinyl', 0, '2026-10-01 10:00:00'),
('img7', 'p5', 'images/products/custom tshirt.jpg', 'Custom Base T-Shirt', 0, '2026-10-01 10:00:00'),
('img8', 'p6', 'images/products/custom hoodie.jpg', 'Custom Base Hoodie', 0, '2026-10-01 10:00:00');

-- ==========================================================================
-- 5. PRODUCT VARIANTS
-- ==========================================================================
INSERT INTO `product_variants` (`id`, `product_id`, `sku`, `size`, `color`, `price_adjustment`, `stock_qty`, `is_active`, `created_at`, `updated_at`) VALUES
-- p1: Classic Logo Tee
('v1', 'p1', 'TSH-BLK-S', 'S', 'Hitam', 0, 12, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v2', 'p1', 'TSH-BLK-M', 'M', 'Hitam', 0, 20, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v3', 'p1', 'TSH-BLK-L', 'L', 'Hitam', 0, 15, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v4', 'p1', 'TSH-WHT-M', 'M', 'Putih', 0, 8, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

-- p2: Tour 2026 Hoodie
('v5', 'p2', 'HOD-BLK-M', 'M', 'Hitam', 0, 10, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v6', 'p2', 'HOD-BLK-L', 'L', 'Hitam', 0, 10, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v7', 'p2', 'HOD-GRY-L', 'L', 'Abu-abu', 0, 6, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

-- p3: Enamel Pin Set
('v8', 'p3', 'PIN-SET-ONE', '—', 'Multicolor', 0, 30, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

-- p4: Vinyl
('v9', 'p4', 'VIN-STD', '12 inch', 'Hitam', 0, 25, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

-- p5: Custom Base T-Shirt
('v10', 'p5', 'CUS-BLK-S', 'S', 'Hitam', 0, 50, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v11', 'p5', 'CUS-BLK-M', 'M', 'Hitam', 0, 50, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v12', 'p5', 'CUS-BLK-L', 'L', 'Hitam', 0, 50, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v13', 'p5', 'CUS-WHT-M', 'M', 'Putih', 0, 50, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),

-- p6: Custom Base Hoodie
('v14', 'p6', 'CUSH-BLK-M', 'M', 'Hitam', 0, 40, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v15', 'p6', 'CUSH-BLK-L', 'L', 'Hitam', 0, 40, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('v16', 'p6', 'CUSH-GRY-M', 'M', 'Abu-abu', 10000, 25, 1, '2026-10-01 10:00:00', '2026-10-01 10:00:00');

-- ==========================================================================
-- 6. SHIPPING RATES
-- ==========================================================================
INSERT INTO `shipping_rates` (`id`, `area`, `service_name`, `fee`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES
('r1', 'Jakarta', 'JNE Reguler', 25000, 1, 'u2', '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('r2', 'Jakarta', 'SiCepat Ekspres', 40000, 1, 'u2', '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('r3', 'Jabodetabek', 'JNE Reguler', 30000, 1, 'u2', '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('r4', 'Bandung', 'JNE Reguler', 28000, 1, 'u2', '2026-10-01 10:00:00', '2026-10-01 10:00:00'),
('r5', 'Luar Jawa', 'Pos Paket', 55000, 1, 'u2', '2026-10-01 10:00:00', '2026-10-01 10:00:00');

-- ==========================================================================
-- 7. CUSTOM REQUESTS (seed dari data.js)
-- ==========================================================================
INSERT INTO `custom_requests` (`id`, `code`, `user_id`, `product_id`, `size`, `color`, `quantity`, `design_file_path`, `design_file_name`, `design_notes`, `status`, `quoted_unit_price`, `admin_note`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
('cr1', 'CR-2601001', 'u1', 'p5', 'M', 'Hitam', 2, NULL, 'logo-tour.png', 'Letakkan desain di dada tengah, ukuran sedang. Warna dibuat cerah.', 'approved', 170000, 'Desain disetujui. Harga final sudah termasuk biaya cetak dan bahan kaos premium. Silakan konfirmasi penawaran.', 'u2', '2026-10-21 09:15:00', '2026-10-20 11:00:00', '2026-10-21 09:15:00'),
('cr2', 'CR-2601002', 'u1', 'p6', 'L', 'Hitam', 1, NULL, 'back-print.jpg', 'Logo punggung besar, tambahkan tulisan tur 2026 di bawah logo.', 'revision_requested', 0, 'Resolusi gambar terlalu rendah untuk dicetak besar. Mohon unggah ulang minimal 2000px sisi terpanjang.', 'u2', '2026-10-20 10:00:00', '2026-10-19 15:20:00', '2026-10-20 10:00:00');

-- ==========================================================================
-- 8. ORDERS (seed dari data.js)
-- ==========================================================================
INSERT INTO `orders` (`id`, `order_code`, `user_id`, `order_type`, `custom_request_id`, `status`, `subtotal`, `shipping_rate_id`, `shipping_fee`, `total`, `recipient_name`, `recipient_phone`, `recipient_address`, `recipient_city`, `recipient_postal`, `courier_name`, `tracking_number`, `created_at`, `updated_at`, `paid_at`, `shipped_at`) VALUES
('o1', 'MV-2601001', 'u1', 'official', NULL, 'shipped', 350000, 'r1', 25000, 375000, 'Budi Santoso', '081234567890', 'Jl. Melati No. 12, Kel. Menteng', 'Jakarta', '10310', 'JNE Reguler', 'JNE1234567890', '2026-10-18 09:10:00', '2026-10-19 08:30:00', '2026-10-18 10:05:00', '2026-10-19 08:30:00'),
('o2', 'MV-2601002', 'u1', 'official', NULL, 'awaiting_payment', 415000, 'r3', 30000, 445000, 'Budi Santoso', '081234567890', 'Jl. Melati No. 12, Kel. Menteng', 'Bogor', '16111', '', '', '2026-10-21 13:40:00', '2026-10-21 13:40:00', NULL, NULL);

-- ==========================================================================
-- 9. ORDER ITEMS
-- ==========================================================================
INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `variant_id`, `product_name_snapshot`, `sku_snapshot`, `size_snapshot`, `color_snapshot`, `unit_price`, `quantity`, `line_total`) VALUES
-- Order o1 items
('oi1', 'o1', 'p1', 'v2', 'The Skip Classic Logo Tee', 'TSH-BLK-M', 'M', 'Hitam', 175000, 2, 350000),
-- Order o2 items
('oi2', 'o2', 'p3', 'v8', 'Logo Enamel Pin Set', 'PIN-SET-ONE', '—', 'Multicolor', 95000, 1, 95000),
('oi3', 'o2', 'p2', 'v6', 'Tour 2026 Hoodie', 'HOD-BLK-L', 'L', 'Hitam', 320000, 1, 320000);

-- ==========================================================================
-- 10. PAYMENTS
-- ==========================================================================
INSERT INTO `payments` (`id`, `order_id`, `method`, `amount`, `status`, `proof_file_path`, `proof_file_name`, `submitted_at`, `verified_by`, `verified_at`, `rejection_note`, `created_at`, `updated_at`) VALUES
('pay1', 'o1', 'Transfer (Simulasi)', 375000, 'verified', NULL, '', '2026-10-18 09:20:00', 'u2', '2026-10-18 10:05:00', '', '2026-10-18 09:10:00', '2026-10-18 10:05:00'),
('pay2', 'o2', 'Transfer (Simulasi)', 445000, 'awaiting_proof', NULL, '', NULL, NULL, NULL, '', '2026-10-21 13:40:00', '2026-10-21 13:40:00');

-- ==========================================================================
-- 11. ORDER STATUS HISTORY
-- ==========================================================================
INSERT INTO `order_status_history` (`id`, `order_id`, `old_status`, `new_status`, `changed_by`, `note`, `created_at`) VALUES
('h1', 'o1', NULL, 'awaiting_payment', 'u1', 'Pesanan dibuat.', '2026-10-18 09:10:00'),
('h2', 'o1', 'awaiting_payment', 'payment_review', 'u1', 'Bukti pembayaran simulasi dikirim.', '2026-10-18 09:20:00'),
('h3', 'o1', 'payment_review', 'processing', 'u2', 'Pembayaran terverifikasi admin.', '2026-10-18 10:05:00'),
('h4', 'o1', 'processing', 'shipped', 'u2', 'Paket dikirim via JNE Reguler.', '2026-10-19 08:30:00'),
('h5', 'o2', NULL, 'awaiting_payment', 'u1', 'Pesanan dibuat.', '2026-10-21 13:40:00');

-- ==========================================================================
-- SELESAI
-- ==========================================================================
SELECT 'Seed data inserted successfully' AS message;