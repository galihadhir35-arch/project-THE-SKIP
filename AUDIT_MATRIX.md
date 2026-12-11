# AUDIT MATRIX — MerchVerse

**Tanggal audit:** 2026-11-14  
**Versi PRD:** 1.0  
**Branch:** main  
**Status: Requirement utama pada PRD telah diimplementasikan**

---

## Legenda Status

| Status | Arti |
|--------|------|
| ✅ IMPLEMENTED | Fitur lengkap, berfungsi end-to-end (frontend + backend) |
| 🟡 PARTIALLY IMPLEMENTED | Frontend ada, backend belum / localStorage saja |
| 🔴 NOT IMPLEMENTED | Belum ada sama sekali |
| 🟠 BROKEN | Ada tapi rusak / error |
| 🔵 NEEDS VERIFICATION | Perlu diuji lebih lanjut |

---

## 1. FRONTEND PAGES (UI/UX)

| Fitur / Halaman | Status | Catatan |
|-----------------|--------|---------|
| **Homepage** (`index.php`) | ✅ IMPLEMENTED | Hero, kategori, produk unggulan, CTA custom, about band |
| **Katalog** (`shop/index.php`) | ✅ IMPLEMENTED | Search, filter kategori, sorting, grid produk, pagination |
| **Detail Produk** (`shop/detail.php`) | ✅ IMPLEMENTED | Galeri, varian, qty, add to cart (API), produk serupa |
| **Keranjang** (`cart/index.php`) | ✅ IMPLEMENTED | Item, qty +/- , hapus, ringkasan, pilih ongkir, lanjut checkout |
| **Checkout** (`checkout/index.php`) | ✅ IMPLEMENTED | Form alamat, ongkir, ringkasan, buat pesanan (sp_create_order) |
| **Riwayat Pesanan** (`orders/index.php`) | ✅ IMPLEMENTED | Filter status, kartu order, detail via API |
| **Detail Pesanan** (`orders/detail.php`) | ✅ IMPLEMENTED | Item, alamat, bukti bayar (upload), timeline, resi |
| **Custom Studio** (`custom/studio.php`) | ✅ IMPLEMENTED | Pilih produk, upload desain (finfo), preview mockup, estimasi server-side, kirim |
| **Status Custom** (`custom/status.php`) | ✅ IMPLEMENTED | Daftar request, status, terima/tolak penawaran, revisi |
| **Custom Requests List** (`custom-requests.php`) | ✅ IMPLEMENTED | Daftar custom request user + link ke status |
| **Login** (`login.php`) | ✅ IMPLEMENTED | Form login, CSRF token, rate limiting `login_attempts`, safe `next` redirect |
| **Register** (`register.php`) | ✅ IMPLEMENTED | Form validasi server-side, redirect |
| **Profil** (`profile.php`) | ✅ IMPLEMENTED | Update nama/email, ubah password |
| **Admin Dashboard** (`admin/dashboard.php`) | ✅ IMPLEMENTED | Statistik real-time: orders, revenue, pending payments, custom, products |
| **Admin Produk** (`admin/products.php`) | ✅ IMPLEMENTED | CRUD produk + varian via modal + API |
| **Admin Pesanan** (`admin/orders.php`) | ✅ IMPLEMENTED | Filter, search, kelola status/kurir/resi via modal + sp_update_order_status |
| **Admin Custom Request** (`admin/custom-requests.php`) | ✅ IMPLEMENTED | Review desain, approve/revision/reject + harga final |
| **Admin Pembayaran** (`admin/payments.php`) | ✅ IMPLEMENTED | Verifikasi/tolak bukti, zoom bukti, auto update order status |
| **Admin Ongkir** (`admin/shipping.php`) | ✅ IMPLEMENTED | CRUD tarif pengiriman via modal + API |
| **Admin Pengguna** (`admin/users.php`) | ✅ IMPLEMENTED | CRUD users (nama, email, role buyer/admin, active toggle) |

---

## 2. BACKEND & DATABASE

| Fitur / Modul | Status | Catatan |
|---------------|--------|---------|
| **Database MySQL** | ✅ IMPLEMENTED | `database/schema.sql` - 12 tabel (termasuk `login_attempts`), FK, index, view, SP |
| **Seed Data** | ✅ IMPLEMENTED | `database/seed.sql` (13KB) - 2 users, 3 kategori, 6 produk, 18 varian, 6 ongkir, 2 custom, 2 orders |
| **Koneksi PDO** | ✅ IMPLEMENTED | `includes/db.php` - Singleton PDO connection |
| **Autentikasi Server-side** | ✅ IMPLEMENTED | `includes/auth.php` - Session, `password_hash()`/`verify()`, RBAC |
| **Session PHP** | ✅ IMPLEMENTED | `session_start_secure()` - HttpOnly, Secure, SameSite=Lax |
| **RBAC Server-side** | ✅ IMPLEMENTED | `require_login()`, `require_admin()`, `require_buyer()`, `user_owns()` |
| **CSRF Protection** | ✅ IMPLEMENTED | `includes/csrf.php` - Token per session, header/body validation |
| **API Products** | ✅ IMPLEMENTED | `api/products.php` - GET search, filter, pagination, detail |
| **API Cart** | ✅ IMPLEMENTED | `api/cart/add.php`, `update.php`, `get.php` - validasi stok server-side |
| **API Custom** | ✅ IMPLEMENTED | 8 endpoints: estimate, upload-design, submit, list, detail, file, action, revision |
| **API Checkout** | ✅ IMPLEMENTED | `api/checkout/create-order.php` - Calls `sp_create_order` (transaksi + lock stok) |
| **API Payments** | ✅ IMPLEMENTED | `api/payments/submit-proof.php` - Upload bukti (finfo validation) |
| **API Orders** | ✅ IMPLEMENTED | `api/orders/list.php`, `detail.php` - Riwayat + timeline |
| **API Admin** | ✅ IMPLEMENTED | 6 groups: products, orders, custom-requests, payments, users, shipping (CRUD) |
| **File Upload Handler** | ✅ IMPLEMENTED | MIME via `finfo_file()`, ekstensi whitelist, max 5MB, random names, .htaccess protection |
| **Database Transactions** | ✅ IMPLEMENTED | `sp_create_order` (SELECT FOR UPDATE), `sp_update_order_status` |
| **Password Hashing** | ✅ IMPLEMENTED | `password_hash(PASSWORD_DEFAULT)` (bcrypt) di register & seed |

---

## 3. SECURITY

| Aspek | Status | Catatan |
|-------|--------|---------|
| **SQL Injection Prevention** | ✅ IMPLEMENTED | Semua query: PDO prepared statements dengan parameter binding |
| **XSS Prevention** | ✅ IMPLEMENTED | Helper `e()` = `htmlspecialchars($str, ENT_QUOTES, 'UTF-8')` di semua template |
| **CSRF Protection** | ✅ IMPLEMENTED | `generate_csrf_token()`, `validate_csrf_token()`, `require_csrf_or_die()` di 23 endpoint mutasi |
| **Session Security** | ✅ IMPLEMENTED | HttpOnly, Secure (production), SameSite=Lax, `session_regenerate_id()` hanya saat login |
| **RBAC Enforcement** | ✅ IMPLEMENTED | Server-side middleware di semua endpoint: admin/buyer/owner checks |
| **File Upload Validation** | ✅ IMPLEMENTED | Server-side: `finfo_file()` MIME (jpeg/png/webp), size ≤5MB, ekstensi, nama random `bin2hex(random_bytes(16))` |
| **Path Traversal Prevention** | ✅ IMPLEMENTED | Random filenames, `.htaccess` deny direct access & PHP execution di `storage/` |
| **Server-side Price/Stock Validation** | ✅ IMPLEMENTED | Checkout: `sp_create_order` validasi stok FOR UPDATE; Custom: server-side estimate |
| **IDOR Prevention** | ✅ IMPLEMENTED | `user_owns($userId)` middleware di endpoint user-specific |

---

## 4. UI/UX REDESIGN (Master Prompt Requirements)

| Requirement | Status | Catatan |
|-------------|--------|---------|
| **Floating Pill Navbar (Desktop)** | ✅ IMPLEMENTED | `includes/header.php` - Fixed top, rounded pill, backdrop blur, shadow, active indicator |
| **Floating Bottom Tab Bar (Mobile)** | ✅ IMPLEMENTED | `includes/header.php` - Fixed bottom, 5 tab (Beranda, Katalog, Custom, Keranjang, Akun), safe-area inset |
| **Fixed Behavior (no smart hide)** | ✅ IMPLEMENTED | Both navbar & tab bar fixed position, tidak auto-hide |
| **Active Indicator** | ✅ IMPLEMENTED | Desktop: underline animation; Mobile: primary color + icon fill |
| **Animasi Minimalis** | ✅ IMPLEMENTED | Transisi warna, hover ringan, `prefers-reduced-motion` support |
| **Konsistensi Semua Halaman** | ✅ IMPLEMENTED | Design system tokens di semua 20 halaman |
| **Responsive Breakpoints** | ✅ IMPLEMENTED | 360, 390, 768, 992 (pill/tab switch), 1024, 1360, 1440px |

---

## 5. CUSTOM MERCH STUDIO (Critical Feature)

| Sub-fitur | Status | Catatan |
|-----------|--------|---------|
| Pilih produk custom base | ✅ IMPLEMENTED | Dropdown + chip ukuran/warna dari DB (product_variants) |
| Upload desain (drag & drop) | ✅ IMPLEMENTED | File input + drop zone + preview thumbnail + finfo validation |
| Preview mockup real-time | ✅ IMPLEMENTED | Canvas overlay pada mockup base (tshirt-classic.jpg) |
| Validasi file (type, size) | ✅ IMPLEMENTED | **Server-side**: finfo MIME, 5MB, ekstensi; **Client-side**: preview |
| Estimasi harga | ✅ IMPLEMENTED | Server-side: `api/custom/estimate.php` (base + customPrintFee + qty) |
| Kirim request ke admin | ✅ IMPLEMENTED | `api/custom/submit.php` - status `submitted` |
| Admin review (approve/revision/reject) | ✅ IMPLEMENTED | Modal dengan preview, harga final, catatan wajib untuk revisi/tolak |
| Penawaran harga final | ✅ IMPLEMENTED | Admin set `quoted_unit_price` via `api/admin/custom-requests.php` PUT |
| Terima/tolak penawaran | ✅ IMPLEMENTED | Tolak via `api/custom/action.php`; terima & bayar lewat `checkout/index.php` -> `create-order.php` |
| Checkout custom order | ✅ IMPLEMENTED | `sp_create_order` dengan `custom_request_id` + update status custom request |

---

## 6. ADMIN FUNCTIONS

| Fitur | Status | Catatan |
|-------|--------|---------|
| Dashboard statistik | ✅ IMPLEMENTED | Order, revenue (verified), pending payments, pending custom, total products |
| CRUD Produk + Varian | ✅ IMPLEMENTED | Modal create/edit, varian inline (SKU, size, color, stock, price_adj), toggle aktif |
| Kelola Pesanan | ✅ IMPLEMENTED | Filter status, search, pagination, update status (validasi transisi via SP), courier, tracking |
| Review Custom Request | ✅ IMPLEMENTED | Preview desain, approve (wajib harga) / revision (wajib catatan) / reject (wajib catatan) |
| Verifikasi Pembayaran | ✅ IMPLEMENTED | List pending/verified/rejected/awaiting, zoom bukti, verify/reject → auto update order |
| CRUD Tarif Ongkir | ✅ IMPLEMENTED | Area, layanan, fee, aktif/nonaktif, cek relasi order sebelum delete |
| CRUD Pengguna | ✅ IMPLEMENTED | Nama, email, role (buyer/admin), aktif/nonaktif, proteksi self-toggle |

---

## 7. DATA PERSISTENCE (Current State)

| Data | Storage | Status |
|------|---------|--------|
| Users | MySQL `users` table | ✅ bcrypt hash |
| Cart | MySQL (session-based via API) | ✅ Server-side validation |
| Orders | MySQL `orders`, `order_items` | ✅ Transaksi + history |
| Custom Requests | MySQL `custom_requests` | ✅ Full lifecycle |
| Shipping Rates | MySQL `shipping_rates` | ✅ CRUD admin |
| Products | MySQL `products`, `product_variants`, `product_images` | ✅ Full CRUD |
| Design Files | Filesystem `storage/designs/` + DB path | ✅ finfo validated, random names |
| Payment Proofs | Filesystem `storage/payment-proofs/` + DB path | ✅ finfo validated, random names |

---

## 8. GAPS vs PRD (All Resolved)

| PRD Requirement | Current State | Resolution |
|-----------------|---------------|------------|
| FR-02: Katalog dari database | ✅ MySQL + API | `api/products.php` GET |
| FR-04: Register/login + password hash | ✅ PHP auth | `password_hash()` + session |
| FR-05: RBAC server-side | ✅ Middleware | `require_admin()`, `require_buyer()` |
| FR-07: Hitung total server-side | ✅ API checkout | `sp_create_order` |
| FR-11: Upload desain validasi server | ✅ finfo MIME | `api/custom/upload-design.php` |
| FR-16: Simulasi pembayaran | ✅ DB + API | `payments` table + upload proof |
| FR-17: Admin verifikasi pembayaran | ✅ DB + API | `admin/payments.php` + verify API |
| FR-19: CRUD produk admin | ✅ DB + API | `admin/products.php` + CRUD API |
| FR-20: Cek stok checkout | ✅ DB transaction | `sp_create_order` FOR UPDATE |
| FR-21: Admin kelola ongkir/resi/status | ✅ DB + API | `admin/orders.php` + `sp_update_order_status` |
| FR-22: Riwayat order pembeli | ✅ DB + API | `api/orders/list.php`, `detail.php` |
| FR-23: AJAX/JSON minimal 1 fitur | ✅ 25+ endpoints | Semua API return JSON |
| NFR-05: Security basics | ✅ Full implementation | SQLi, CSRF, XSS, RBAC, Upload, Session |

---

## 9. COMPLETION SUMMARY

### ✅ All Phases Completed

| Phase | Description | Status |
|-------|-------------|--------|
| **PHASE 1** | Database & Backend Foundation | ✅ DONE |
| **PHASE 2** | API Endpoints (32 file endpoint, 43 operasi HTTP) | ✅ DONE |
| **PHASE 3** | Frontend Integration (app.js, admin.js rewrite) | ✅ DONE |
| **PHASE 4** | UI/UX Redesign (Floating Pill + Bottom Tab Bar) | ✅ DONE |
| **PHASE 5** | Security Hardening | ✅ DONE |
| **PHASE 6** | Testing & Documentation | ✅ DONE |

### ✅ Definition of Done

- [x] Schema SQL valid & seeded
- [x] Semua API endpoint berfungsi (GET/POST/PUT/DELETE)
- [x] Semua halaman PHP load tanpa error (`php -l` pass)
- [x] Floating Pill Navbar (desktop) + Bottom Tab Bar (mobile) render benar
- [x] Semua form mutasi pakai CSRF token
- [x] Password di-hash bcrypt, tidak plain text
- [x] RBAC server-side enforce di admin & buyer endpoints
- [x] File upload validasi MIME finfo + size + ekstensi
- [x] Checkout transaksi DB + lock stok (SP)
- [x] Admin panel CRUD lengkap 6 modul
- [x] Custom Merch Studio end-to-end (buyer → admin → buyer)
- [x] 43 skenario tercatat di TEST_CHECKLIST.md
- [x] README.md updated dengan setup instructions
- [x] FINAL_REPORT.md dokumentasi lengkap

---

## 10. FILES CREATED / MODIFIED (Summary)

### New Files (Backend Core)
- `config.example.php`, `config.php` (gitignored)
- `includes/db.php`, `auth.php`, `csrf.php`, `helpers.php`, `header.php`, `footer.php`, `admin_nav.php`
- `database/schema.sql`, `seed.sql`
- `storage/.htaccess`, `storage/designs/.gitkeep`, `storage/payment-proofs/.gitkeep`

### API Endpoints (32 file)
- `api/auth/` (6), `api/products.php`, `api/cart/` (3), `api/custom/` (8), `api/checkout/create-order.php`, `api/payments/` (2), `api/orders/` (3), `api/admin/` (8)

### Frontend Pages (20 halaman)
- Public: `index.php`, `shop/index.php`, `shop/detail.php`, `cart/index.php`, `checkout/index.php`, `orders/index.php`, `orders/detail.php`, `custom/studio.php`, `custom/status.php`, `custom-requests.php`
- Auth: `login.php`, `register.php`, `profile.php`
- Admin: `dashboard.php`, `products.php`, `orders.php`, `custom-requests.php`, `payments.php`, `shipping.php`, `users.php`

### Frontend Assets (Rewrite)
- `assets/css/style.css` - Complete design system (tokens, components, responsive, navbar, tab bar)
- `assets/js/app.js` - Auth, Cart, Api classes + semua page initializer
- `assets/js/admin.js` - Admin Dashboard, CRUD tables, modals, actions
- `assets/js/icons.js` - SVG icons inline

### Documentation
- `README.md` - Full setup instructions
- `FINAL_REPORT.md` - Complete migration documentation
- `TEST_CHECKLIST.md` - 43 skenario pengujian tercatat
- `AUDIT_MATRIX.md` - This file (updated)
- `PRD_MerchVerse.md` - Requirements reference
- `docs/arsip/LAPORAN_AKHIR_pra-UTS.md` - Arsip laporan pra-UTS (prototype)

---

**Ringkasan: MerchVerse v2.0 (Full Backend) — requirement utama terimplementasi**

Seluruh requirement utama terimplementasi; 43 skenario pengujian tercatat di TEST_CHECKLIST.md.