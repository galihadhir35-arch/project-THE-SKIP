-- Bersihkan data uji pada database development lokal.
-- PERINGATAN: Skrip ini menjalankan DELETE/UPDATE langsung pada `merchverse`. Jangan jalankan di produksi tanpa backup.
-- Jalankan:  mysql -u root merchverse < database/cleanup_test_data.sql
USE `merchverse`;

-- 1) Hapus produk uji (hanya yang belum pernah dipesan; yang sudah dipesan cukup dinonaktifkan)
DELETE FROM product_images  WHERE product_id IN (SELECT id FROM products WHERE (name IN ('Admin Test Product','Test Product') OR name LIKE '%<script%')
                                                  AND id NOT IN (SELECT product_id FROM order_items WHERE product_id IS NOT NULL));
DELETE FROM product_variants WHERE product_id IN (SELECT id FROM products WHERE (name IN ('Admin Test Product','Test Product') OR name LIKE '%<script%')
                                                  AND id NOT IN (SELECT product_id FROM order_items WHERE product_id IS NOT NULL));
DELETE FROM products WHERE (name IN ('Admin Test Product','Test Product') OR name LIKE '%<script%')
                       AND id NOT IN (SELECT product_id FROM order_items WHERE product_id IS NOT NULL);
UPDATE products SET is_active = 0 WHERE name IN ('Admin Test Product','Test Product') OR name LIKE '%<script%';

-- 2) Pastikan 4 produk unggulan punya stok (Vinyl sebelumnya 0)
UPDATE product_variants SET stock_qty = 25 WHERE id = 'v9' AND stock_qty = 0;
UPDATE products SET in_stock = 1 WHERE id = 'p4';
