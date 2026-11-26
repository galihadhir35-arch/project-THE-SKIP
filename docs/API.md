# Dokumentasi API — MerchVerse

Base URL: `http://localhost:8000/api/` (atau sesuai base path aplikasi). Semua respons berformat JSON dengan `Content-Type: application/json; charset=utf-8`.

## 1. Pendahuluan

### Autentikasi
- Session-based (cookie `MV_SESSION`). Login via `POST /api/auth/login.php` menyetel session dan CSRF token.
- Endpoint yang butuh login akan merespons `401` bila belum login (`require_login` / `require_buyer` / `require_admin`).
- Admin: `role === 'admin'`.

### CSRF
- Untuk request yang mengubah data (POST/PUT/DELETE): kirim header `X-CSRF-Token: <token>` atau field `csrf_token` di body JSON.
- Token didapat dari meta tag halaman atau endpoint yang mengembalikan session (mis. setelah login).

### Format Respons Standar
- Sukses: `{"success": true, "message": "...", "data": {...}}` (beberapa endpoint menambah `meta`).
- Gagal: `{"success": false, "message": "..."}` dengan HTTP status sesuai (400, 401, 403, 404, 405, 409, 413, 415, 500). Beberapa gagal menyertakan `errors`.

## 2. Ringkasan Endpoint

| No | Method | Endpoint | Deskripsi | Akses | CSRF |
|---|---|---|---|---|---|
| 1 | POST | /api/auth/login.php | Login | Publik | Ya |
| 2 | POST | /api/auth/logout.php | Logout | Login | Ya |
| 3 | GET | /api/auth/me.php | Data user login | Login | - |
| 4 | PUT | /api/auth/password.php | Ubah password | Login | Ya |
| 5 | PUT | /api/auth/profile.php | Ubah profil | Login | Ya |
| 6 | POST | /api/auth/register.php | Registrasi buyer | Publik | Ya |
| 7 | GET | /api/products.php | List/detail produk | Publik | - |
| 8 | GET | /api/cart/get.php | Isi keranjang | Buyer | - |
| 9 | POST | /api/cart/add.php | Tambah item | Buyer | Ya |
| 10 | POST | /api/cart/update.php | Update/hapus item | Buyer | Ya |
| 11 | POST | /api/checkout/create-order.php | Buat order | Buyer | Ya |
| 12 | GET | /api/orders/list.php | Daftar order user | Login | - |
| 13 | GET | /api/orders/detail.php | Detail order | Buyer | - |
| 14 | POST | /api/orders/complete.php | Konfirmasi diterima | Login | Ya |
| 15 | POST | /api/payments/submit-proof.php | Upload bukti bayar | Buyer | Ya |
| 16 | GET | /api/payments/proof.php | Lihat bukti bayar | Login | - |
| 17 | GET | /api/custom/list.php | Daftar custom request | Login | - |
| 18 | GET | /api/custom/detail.php | Detail custom request | Login | - |
| 19 | POST | /api/custom/estimate.php | Estimasi harga custom | Buyer | Ya |
| 20 | POST | /api/custom/submit.php | Kirim custom request | Buyer | Ya |
| 21 | POST | /api/custom/upload-design.php | Upload desain | Buyer | Ya |
| 22 | GET | /api/custom/file.php | Lihat file desain | Login | - |
| 23 | POST | /api/custom/action.php | Tolak penawaran | Login | Ya |
| 24 | POST | /api/custom/revision.php | Upload revisi desain | Login | Ya |
| 25 | GET | /api/admin/stats.php | Statistik dashboard | Admin | - |
| 26 | GET | /api/admin/users.php | List user | Admin | - |
| 27 | POST | /api/admin/users.php | Buat user | Admin | Ya |
| 28 | PUT | /api/admin/users.php | Update user | Admin | Ya |
| 29 | GET | /api/admin/products.php | List/detail produk (admin) | Admin | - |
| 30 | POST | /api/admin/products.php | Buat produk | Admin | Ya |
| 31 | PUT | /api/admin/products.php | Update produk | Admin | Ya |
| 32 | DELETE | /api/admin/products.php | Hapus produk | Admin | Ya |
| 39 | POST | /api/admin/upload-product-image.php | Unggah foto produk | Admin | Ya |
| 33 | GET | /api/admin/custom-requests.php | List/detail custom request | Admin | - |
| 34 | PUT | /api/admin/custom-requests.php | Update status custom | Admin | Ya |
| 35 | GET | /api/admin/orders.php | List/detail order | Admin | - |
| 36 | PUT | /api/admin/orders.php | Update status order | Admin | Ya |
| 37 | GET | /api/admin/payments.php | List/detail pembayaran | Admin | - |
| 38 | PUT | /api/admin/payments.php | Verifikasi/tolak pembayaran | Admin | Ya |
| 39 | GET | /api/admin/shipping.php | List tarif ongkir | Admin | - |
| 40 | POST | /api/admin/shipping.php | Buat tarif ongkir | Admin | Ya |
| 41 | PUT | /api/admin/shipping.php | Update tarif ongkir | Admin | Ya |
| 42 | DELETE | /api/admin/shipping.php | Hapus tarif ongkir | Admin | Ya |

## 3. Detail Endpoint (ringkas)

### Auth

#### POST /api/auth/login.php
- Body: `email` (string, wajib), `password` (string, wajib).
- Sukses: `{"success":true,"message":"Login berhasil","data":{"id":...,"username":...,"email":...,"full_name":...,"role":...}}`
- Error: 400 (field kosong/format email), 401 (kredensial salah), 403 (akun tidak aktif).

#### POST /api/auth/logout.php
- CSRF wajib. Respons JSON `{"success":true,"message":"Logout berhasil"}` (atau redirect jika form POST).

#### GET /api/auth/me.php
- Sukses: `{"success":true,"data":{...user}}`.

#### PUT /api/auth/password.php
- Body: `current_password`, `new_password` (min 8), `confirm_password`. Sukses: `{"success":true,"message":"Password berhasil diubah"}`.

#### PUT /api/auth/profile.php
- Body: `name` (min 2), `email`. Sukses dengan data profil.

#### POST /api/auth/register.php
- Body: `name`, `email`, `password` (min 8), `confirm_password`. Sukses auto-login.

### Products

#### GET /api/products.php
- Query: `q`, `category` (slug atau all), `sort` (featured/price-asc/price-desc/name/newest), `type` (all/official/custom_base), `limit` (1-50, default 20), `offset`, `id` (detail).
- Jika `id`: respons `{"success":true,"data":{"product":{...},"variants":[...],"images":[...]}}`.
- Jika list: `{"success":true,"data":[...],"meta":{"total":..,"limit":..,"offset":..,"has_more":..}}`.

### Cart

#### GET /api/cart/get.php
- Sukses: `{"success":true,"data":{"cart_count":..,"subtotal":..,"items":[...],"shipping_rates":[...]}}`.

#### POST /api/cart/add.php
- Body: `product_id`, `variant_id`, `quantity`. Sukses dengan `cart_count` dan `added`.

#### POST /api/cart/update.php
- Body: `product_id`, `variant_id`, `quantity`, `action` (update/remove). Sukses dengan ringkasan keranjang.

### Checkout

#### POST /api/checkout/create-order.php
- Body: `recipient` (objek) atau field datar `recipient_name`, dll.; `shipping_rate_id`; opsional `custom_request_id`.
- Sukses (201): `{"success":true,"message":"Pesanan berhasil dibuat...","data":{"order_id":..,"order_code":..,"subtotal":..,"shipping_fee":..,"total":..,"status":..,"created_at":..}}`.

### Orders

#### GET /api/orders/list.php
- Login. Sukses: `{"success":true,"data":[{...order dengan items & history}]}`.

#### GET /api/orders/detail.php?id=...
- Buyer (milik sendiri). Sukses: `{"success":true,"data":{"order":{...},"items":[...],"payments":[...],"history":[...]}}`.

#### POST /api/orders/complete.php
- Body: `order_id`. Sukses: `{"success":true,"message":"Pesanan ditandai selesai.","data":{"order_id":..,"status":"completed"}}`.

### Payments

#### POST /api/payments/submit-proof.php
- Multipart: `order_id`, `payment_proof` (file). Sukses: `{"success":true,"message":"Bukti pembayaran berhasil dikirim...","data":{"order_id":..,"order_code":..,"status":"payment_review","payment_status":"pending_verification"}}`.

#### GET /api/payments/proof.php?order_id=...
- Mengembalikan gambar (bukan JSON) atau 404 JSON.

### Custom

#### GET /api/custom/list.php
- Sukses: `{"success":true,"data":[...]}`.

#### GET /api/custom/detail.php?id=...
- Sukses: `{"success":true,"data":{...}}`.

#### POST /api/custom/estimate.php
- Body: `product_id`, `variant_id`, `quantity`. Sukses: estimasi harga.

#### POST /api/custom/submit.php
- Body: `product_id`, `variant_id`, `quantity`, `design_file_path`, `design_name`, `notes`. Sukses (201).

#### POST /api/custom/upload-design.php
- Multipart: `design`. Sukses: `{"success":true,"data":{"file_path":..,"original_name":..,"mime_type":..,"size":..}}`.

#### GET /api/custom/file.php?id=...
- Mengembalikan gambar desain.

#### POST /api/custom/action.php
- Body: `request_id`, `action=decline`. Sukses: `{"success":true,"message":"Penawaran ditolak."}`.

#### POST /api/custom/revision.php
- Multipart: `request_id`, `design`. Sukses: `{"success":true,"message":"Desain revisi terkirim...","data":{"status":"under_review"}}`.

### Admin

#### GET /api/admin/stats.php
- Sukses: `{"success":true,"data":{"totals":{...},"revenue_7d":[...],"top_products":[...]}}`.

#### /api/admin/users.php
- GET: list user (query `page`,`limit`,`q`,`role`). 
- POST: buat user (`name`,`email`,`password`,`role`).
- PUT: update user (`id`,`name`,`email`,`role`,`is_active`).

#### /api/admin/products.php
- GET: list/detail produk admin.
- POST: buat produk.
- PUT: update produk.
- DELETE: hapus produk (gagal jika sudah ada order).

#### /api/admin/upload-product-image.php
- POST (multipart `cover_image`, CSRF): JPG/PNG/WebP maks 5 MB, disimpan ke `assets/images/products/`.
- Respons sukses: `{"success":true,"message":"Gambar produk berhasil diunggah","data":{"path":"images/products/<nama>"}}`.
- Nilai `data.path` dipakai sebagai `cover`/`cover_image` pada POST/PUT `/api/admin/products.php`.

#### /api/admin/custom-requests.php
- GET: list/detail.
- PUT: update status + harga final (`id`,`status`,`quoted_unit_price`,`admin_note`).

#### /api/admin/orders.php
- GET: list/detail, dukung filter `q`,`status`,`from`,`to`,`export=csv`.
- PUT: update status (`id`,`status`,`notes`,`courier_name`,`tracking_number`,`payment_status`).

#### /api/admin/payments.php
- GET: list/detail pembayaran.
- PUT: verifikasi/tolak (`id`,`status`,`rejection_note`).

#### /api/admin/shipping.php
- GET/POST/PUT/DELETE: CRUD tarif ongkir.

## 4. Alur End-to-End (contoh)

1. `POST /api/auth/login.php` (buyer).
2. `POST /api/cart/add.php`.
3. `POST /api/checkout/create-order.php`.
4. `POST /api/payments/submit-proof.php`.
5. Admin: `PUT /api/admin/payments.php` (status verified).

## 5. Temuan

- (Sudah diperbaiki 2026-11-25) Format error diseragamkan: semua error memakai `mv_fail`/`api_abort` dengan struktur `{"success":false,"message":...}`.
- (Sudah diperbaiki 2026-11-25) Setiap endpoint kini memanggil `mv_require_method(...)` dan mengembalikan 405 dengan header `Allow`.
- `payments/proof.php` dan `custom/file.php` mengembalikan gambar (bukan JSON) pada sukses, tetapi JSON pada error.
- `orders/detail.php` memakai `require_buyer()` (admin juga boleh), sedangkan `orders/list.php` memakai `require_login()`.
- Beberapa endpoint yang mengubah data memanggil `require_csrf_or_die()`, namun `orders/complete.php` dan `custom/action.php` memerlukan login tetapi aksesnya tidak dibatasi buyer/admin secara eksplisit di awal (hanya `require_login`).

Contoh respons ditulis dari kode (belum dijalankan sungguhan) untuk beberapa endpoint.