# MerchVerse — Official Band Merchandise Store + Custom Merch Studio

Full-stack web application untuk toko merchandise resmi band **THE SKIP** dengan layanan **Custom Merch Studio**. Dibangun dengan PHP Native + MySQL/MariaDB (tanpa framework), Bootstrap 5, dan jQuery 3.7.1.

> ⚠️ **Catatan akademik**: Pembayaran bersifat **simulasi** (bank transfer dummy), tidak ada transaksi uang sungguhan.

---

## 1. Fitur Utama

### 🛍️ Pembeli (Buyer)
- **Beranda** — Produk unggulan, kategori, CTA ke Custom Studio
- **Katalog Produk** — Pencarian, filter kategori, sortir (harga, nama, terbaru), pagination
- **Detail Produk** — Pilih varian (ukuran/warna), cek stok real-time, tambah ke keranjang
- **Keranjang** — Ubah qty, hapus item, subtotal real-time, pilih tarif ongkir
- **Checkout** — Data penerima, metode pengiriman, ringkasan biaya, buat pesanan (transaksi DB + lock stok)
- **Riwayat Pesanan** — Daftar pesanan, detail + timeline status, upload bukti pembayaran simulasi
- **Custom Merch Studio** — Pilih produk dasar, upload desain (drag-drop, validasi MIME/size), preview mockup, estimasi harga server-side
- **Status Custom Request** — Pantau penawaran admin, upload revisi, terima penawaran → checkout
- **Autentikasi** — Register, Login, Logout, Profil, Ubah Password (session + password_hash)
- **Floating Pill Navbar** (Desktop ≥992px) & **Floating Bottom Tab Bar** (Mobile <992px)

### 🛡️ Admin
- **Dashboard** — Statistik: total pesanan, pendapatan terverifikasi, pembayaran menunggu verifikasi, custom request pending, total produk
- **Kelola Produk** — CRUD produk + varian (ukuran, warna, stok, harga adjustment), cover image, featured toggle
- **Kelola Pesanan** — Daftar pesanan (filter status, pencarian), ubah status (awaiting_payment → processing → shipped → completed), set courier + tracking
- **Custom Request** — Review desain, minta revisi, tolak (dengan alasan), setujui dengan harga final per unit
- **Verifikasi Pembayaran** — Daftar bukti transfer, verifikasi/tolak (update status pesanan otomatis)
- **Tarif Ongkir** — CRUD shipping rates (area, layanan, biaya, aktif/nonaktif)
- **Kelola Pengguna** — CRUD users (nama, email, role buyer/admin, active toggle)

---

## 2. Tech Stack

| Lapisan | Teknologi |
|--------|-----------|
| **Backend** | PHP 8.x Native (tanpa framework), PDO MySQL |
| **Database** | MySQL/MariaDB 10.4+ (InnoDB, utf8mb4) |
| **Frontend** | Bootstrap 5.3.3 (CDN: grid `container/row/col-*`, `form-control`, dropdown, modal, utilitas responsif), CSS Custom Design System |
| **Interaksi** | jQuery 3.7.1 (CDN), Vanilla JS modular (app.js, admin.js) |
| **Autentikasi** | Session-based, `password_hash()`/`password_verify()`, CSRF tokens |
| **File Upload** | Validasi MIME (finfo), ekstensi, ukuran max 5MB, nama file random |
| **Keamanan** | Prepared statements, CSRF protection, RBAC, XSS prevention, .htaccess storage protection |

---

## 3. Persyaratan Sistem

- **PHP** ≥ 8.0 (dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, `gd`)
- **MySQL/MariaDB** ≥ 10.4
- **Web Server** Apache/Nginx (atau PHP built-in server untuk development)
- **Composer** tidak diperlukan (no dependencies)

---

## 4. Instalasi & Menjalankan

### A. Setup Database

```bash
# 1. Buat database
mysql -u root -p -e "CREATE DATABASE merchverse CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Import schema (tabel, FK, index, view, stored procedure)
mysql -u root -p merchverse < database/schema.sql

# 3. Import seed data (produk, user, ongkir, dll)
mysql -u root -p merchverse < database/seed.sql
```

### B. Konfigurasi

```bash
# Salin config.example.php ke config.php
cp config.example.php config.php

# Edit config.php jika perlu (DB host/user/pass, base_url, dll)
# Default XAMPP: host=localhost, user=root, pass="", db=merchverse
```

### C. Jalankan Aplikasi

**Opsi 1 — PHP Built-in Server (hanya untuk uji cepat)**

> ⚠️ Server bawaan PHP tidak membaca `.htaccess`, sehingga `database/`, `docs/`, `.git`, dan `storage/` dapat diakses lewat URL. Jangan dipakai untuk demo publik atau hosting. Gunakan Apache (XAMPP) dengan `AllowOverride All`.

```bash
cd merchverse
php -S localhost:8000
# Buka http://localhost:8000/index.php
```

**Opsi 2 — XAMPP / Laragon**
1. Salin folder `merchverse` ke `htdocs` (XAMPP) atau `www` (Laragon)
2. Jalankan Apache & MySQL
3. Buka `http://localhost/merchverse/index.php`

**Opsi 3 — Apache Virtual Host (Production-like)**
```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/merchverse"
    ServerName merchverse.local
    <Directory "C:/xampp/htdocs/merchverse">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
Tambahkan `127.0.0.1 merchverse.local` ke `hosts` file.

---

## 5. Akun Awal (Setelah Seed)

Seed menyediakan dua akun awal (satu pembeli dan satu admin) dengan alamat email contoh di `database/seed.sql`. Segera ganti password akun bawaan setelah impor database, atau daftarkan akun baru melalui halaman Register.

> Untuk keamanan, fitur tombol auto-fill akun demo telah dihapus dari halaman Login dan `assets/js/data.js` telah diarsipkan ke `docs/arsip/data.js`.

---

## 6. Alur Demo yang Disarankan

### Alur Belanja Reguler
1. **Register/Login** sebagai pembeli
2. **Katalog** → Pilih produk → Atur varian (ukuran/warna) → **Tambah ke Keranjang**
3. **Keranjang** → Cek subtotal → Pilih tarif ongkir → **Checkout**
4. **Checkout** → Isi data penerima lengkap → **Buat Pesanan**
5. **Detail Pesanan** → Upload bukti pembayaran (file gambar)
6. **Login Admin** → **Pembayaran** → **Verifikasi** bukti
7. **Admin** → **Pesanan** → Ubah status ke **Processing** → **Shipped** (isi courier + tracking)

### Alur Custom Merch
1. **Login Pembeli** → **Custom Studio**
2. Pilih **Produk Dasar** (Kaos/Hoodie) → Varian → **Estimasi Harga**
3. Upload **Desain** (drag-drop, preview mockup) → Catatan → **Kirim Permintaan**
4. **Login Admin** → **Custom Request** → Review desain
5. **Setujui** dengan **Harga Final per Unit** (atau minta revisi/tolak)
6. **Login Pembeli** → **Status Custom** → Lihat penawaran → **Terima & Checkout**
6. Checkout seperti biasa (data penerima, ongkir, buat pesanan custom)

---

## 7. Struktur Proyek

```
merchverse/
├─ index.php                    # Beranda
├─ login.php / register.php     # Autentikasi
├─ profile.php                  # Profil & ubah password
├─ custom-requests.php          # Daftar custom request user
├─ config.php                   # Konfigurasi lokal (JANGAN commit)
├─ config.example.php           # Template config
├─ includes/
│   ├─ db.php                   # PDO singleton
│   ├─ auth.php                 # Session, password, RBAC
│   ├─ csrf.php                 # CSRF token generate/validate
│   ├─ helpers.php              # base_url, asset_url, e(), rupiah(), icon()
│   ├─ header.php               # Floating Pill Navbar + Bottom Tab Bar
│   ├─ footer.php               # Footer
│   └─ admin_nav.php            # Admin sidebar nav
├─ shop/
│   ├─ index.php                # Katalog produk
│   └─ detail.php               # Detail produk + add to cart
├─ cart/index.php               # Keranjang belanja
├─ checkout/index.php           # Checkout (reguler & custom)
├─ orders/
│   ├─ index.php                # Riwayat pesanan
│   └─ detail.php               # Detail + timeline + upload bukti
├─ custom/
│   ├─ studio.php               # Custom Merch Studio (upload + preview)
│   └─ status.php               # Status custom request user
├─ admin/
│   ├─ dashboard.php            # Dashboard statistik
│   ├─ products.php             # CRUD produk
│   ├─ orders.php               # Kelola pesanan
│   ├─ custom-requests.php      # Review custom request
│   ├─ payments.php             # Verifikasi pembayaran
│   ├─ shipping.php             # CRUD ongkir
│   └─ users.php                # CRUD pengguna
├─ api/                         # RESTful JSON API endpoints
│   ├─ auth/                    # login, register, logout, me, profile, password
│   ├─ products.php             # GET search/filter/detail
│   ├─ cart/                    # add, update, get
│   ├─ custom/                  # estimate, submit, upload-design, list, detail, action, revision
│   ├─ checkout/create-order.php # Transaksi + lock stok
│   ├─ payments/submit-proof.php
│   ├─ orders/                  # list, detail
│   └─ admin/                   # products, orders, custom-requests, payments, users, shipping (CRUD)
├─ database/
│   ├─ schema.sql               # 12 tabel, FK, index, view, stored procedure
│   ├─ migrations/              # Skrip migrasi skema & stored procedure
│   └─ seed.sql                 # Data awal (produk, user, order)
├─ assets/
│   ├─ css/style.css            # Design system lengkap (tokens, components, responsive)
│   ├─ js/
│   │   ├─ app.js               # Logika pembeli (Auth, Cart, API, render halaman)
│   │   ├─ admin.js             # Logika admin (Dashboard, CRUD tables, modals)
│   │   └─ icons.js             # SVG icons inline
│   └─ images/products/         # Gambar produk (placeholder SVG + JPG)
├─ storage/                     # Upload files (protected by .htaccess)
│   ├─ designs/                 # Desain custom merch
│   └─ payment-proofs/          # Bukti pembayaran
├─ PRD_MerchVerse.md            # Product Requirements Document
├─ AUDIT_MATRIX.md              # Gap analysis prototype vs full backend
├─ TEST_CHECKLIST.md            # 58 skenario pengujian (hasil diisi manual)
├─ docs/arsip/LAPORAN_AKHIR_pra-UTS.md  # Arsip laporan pra-UTS
└─ README.md                    # File ini
```

---

## 8. Design System (Ringkas)

| Token | Nilai |
|-------|-------|
| **Primary** | `#8E1526` (Maroon/Fuchsia band merch) |
| **Primary RGB** | `142, 21, 38` |
| **Dark** | `#2C2E39` |
| **Background** | `#F3F2F4` |
| **Surface** | `#FFFFFF` |
| **Border** | `#DEDCE1` |
| **Text** | `#2C2E39` |
| **Text Muted** | `#696A75` |
| **Success** | `#247A4D` |
| **Warning** | `#A96500` |
| **Error** | `#B4233D` |
| **Font Display** | `New Rocker` (Google Fonts) |
| **Font UI** | `Inter` (Google Fonts) |
| **Radius Button** | `6px` |
| **Radius Card** | `8px` |
| **Radius Input** | `5px` |
| **Touch Height** | `44px` (WCAG AA) |

### Breakpoints Responsive
- `360px` — Mobile kecil
- `390px` — Mobile standar
- `768px` — Tablet
- `992px` — Desktop (Navbar pill aktif, Tab bar hidden)
- `1024px` — Desktop lebar
- `1360px` — Large desktop
- `1440px` — Extra large

---

## 9. Keamanan yang Diimplementasikan

| Aspek | Implementasi |
|-------|--------------|
| **SQL Injection** | Semua query menggunakan PDO prepared statements |
| **CSRF** | Token per session, validasi via header `X-CSRF-Token` atau JSON body `csrf_token` |
| **Password** | `password_hash(PASSWORD_DEFAULT)` + `password_verify()` |
| **RBAC** | Middleware `require_login()`, `require_admin()`, `require_buyer()`, `user_owns()` |
| **File Upload** | Validasi MIME (finfo), ekstensi whitelist, max 5MB, nama file random (bin2hex), .htaccess deny execution |
| **XSS** | Helper `e()` (`htmlspecialchars`) di semua output template |
| **Session** | HttpOnly, Secure (production), SameSite=Lax, regenerasi ID saat login |
| **Storage** | `.htaccess` block akses langsung ke file upload |

---

## 10. Database Schema (Ringkas)

ERD dan kamus data: [docs/ERD.md](docs/ERD.md)

| Tabel | Deskripsi |
|-------|-----------|
| `users` | Pengguna (buyer/admin), password_hash, is_active |
| `categories` | Kategori produk (Apparel, Accessories, Collectibles) |
| `products` | Produk (official, custom_base), stok, featured, cover |
| `product_variants` | Varian per produk (ukuran, warna, stok, price_adjustment, SKU) |
| `product_images` | Galeri gambar produk |
| `shipping_rates` | Tarif ongkir per area/layanan |
| `orders` | Pesanan (reguler/custom), status, biaya, alamat pengiriman |
| `order_items` | Item pesanan + snapshot nama/SKU/ukuran/warna |
| `order_status_history` | Timeline status pesanan |
| `payments` | Bukti pembayaran simulasi, status verifikasi |
| `custom_requests` | Permintaan custom merch, status review, harga final |
| `login_attempts` | Pencatatan percobaan login gagal untuk rate-limit & lockout |

**Views**: `v_order_detail` (pesanan lengkap + item + pembayaran + history)
**Stored Procedures**: `sp_create_order` (transaksi + lock stok), `sp_update_order_status` (validasi transisi status)

---

## 11. API Endpoints (Ringkas)

Dokumentasi lengkap endpoint API dan contoh request/response ada di [docs/API.md](docs/API.md).

---

## 12. Pengujian

Lihat `TEST_CHECKLIST.md` untuk 58 skenario pengujian manual (kolom hasil, status, dan bukti diisi setelah diuji):
- Autentikasi & Sesi (10 skenario)
- Katalog (4 skenario)
- Keranjang (5 skenario)
- Checkout (5 skenario)
- Custom Merch Studio (8 skenario)
- Panel Admin (8 skenario)
- Alur & Status Pesanan (3 skenario)
- Responsivitas (5 skenario)
- Keamanan & Integrasi (10 skenario)

Jalankan manual testing dengan mengikuti alur demo di bagian 6.

---

## 13. Troubleshooting

| Masalah | Solusi |
|---------|--------|
| **Fatal error: Cannot redeclare get_current_user()** | Fungsi sudah diganti nama ke `auth_get_current_user()` di `includes/auth.php` |
| **Session/CSRF mismatch** | Pastikan `session_start_secure()` dipanggil sebelum output apapun; `session_regenerate_id()` hanya di login |
| **MySQL "Incorrect file format 'db'"** | Hapus file corrupt `mysql/db.frm`, recreate tabel `mysql.db`, jalankan `mysql_upgrade` |
| **Password hash mismatch** | Regenerate hash dengan `password_hash('password', PASSWORD_DEFAULT)` dan update di DB |
| **File upload gagal** | Cek `config.php` path storage, permission folder `storage/`, `upload_max_filesize` di `php.ini` |
| **Base URL salah** | Set `base_url` di `config.php` sesuai environment (mis. `/merchverse/` untuk subfolder) |

---

## 14. Lisensi & Kredit

Proyek akademik — **MerchVerse** untuk band fiktif **THE SKIP**.
- Design System: Custom (Maroon/Fuchsia + Dark mode ready)
- Icons: Bootstrap Icons + Custom SVG
- Fonts: Google Fonts (New Rocker, Inter)
- Framework: Bootstrap 5, jQuery 3.7.1 (via CDN)

**Tidak untuk digunakan dalam produksi komersial tanpa modifikasi keamanan tambahan.**

---

## 15. Changelog (v2.0 - Full Backend)

- ✅ Migrasi dari localStorage ke MySQL/PDO
- ✅ Autentikasi session-based dengan password_hash
- ✅ CSRF protection di semua endpoint mutasi
- ✅ RBAC server-side (buyer/admin)
- ✅ Transaksi database untuk checkout + lock stok (SELECT FOR UPDATE)
- ✅ File upload dengan validasi MIME finfo
- ✅ Floating Pill Navbar (desktop) + Floating Bottom Tab Bar (mobile)
- ✅ API RESTful JSON untuk semua operasi
- ✅ Admin panel lengkap (Dashboard, Produk, Pesanan, Custom, Pembayaran, Ongkir, Users)
- ✅ Custom Merch Studio dengan preview mockup & estimasi server-side
- ✅ Stored procedures untuk order & status update
- ✅ Comprehensive test checklist & audit matrix