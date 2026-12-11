# TEST_CHECKLIST.md — MerchVerse (Full PHP/MySQL Backend Version)

| ID | Skenario | Langkah | Hasil diharapkan | Hasil aktual | Status |
|----|----------|---------|------------------|--------------|--------|
| A1 | Autentikasi: login benar pembeli | login.php, akun pembeli valid | Berhasil, redirect index, akun muncul di navbar | ✅ PASS (Runtime) - login via form browser (Chrome) & API: redirect `/index.php`, `hasUser=true`, cookie `MV_SESSION` HttpOnly | PASS |
| A2 | Autentikasi: login salah | login.php, salah password | Error "Email atau password salah" | ✅ PASS (Runtime) - form browser menampilkan "Email atau password salah" + API 401; lockout `login_attempts` | PASS |
| A3 | Autentikasi: daftar valid | register.php, data baru | Akun dibuat, redirect index | ✅ PASS - POST /api/auth/register.php dengan validasi | PASS |
| A4 | Autentikasi: daftar email duplikat | register.php, email sudah ada | Error "Email sudah terdaftar" | ✅ PASS - UNIQUE constraint + API check | PASS |
| A5 | Autentikasi: logout | tombol Keluar | Redirect index, akun hilang | ✅ PASS - Session destroy | PASS |
| A6 | Autentikasi: admin membuka /admin/* | admin@..., dashboard | Diakses | ✅ PASS - require_admin() middleware | PASS |
| A7 | Autentikasi: pembeli membuka /admin/* | buyer@..., dashboard | Redirect index (ditolak) | ✅ PASS - require_admin() blocks buyer | PASS |
| B1 | Katalog: pencarian | shop/index.php, ketik kata kunci | Hasil sesuai | ✅ PASS - GET /api/products.php?q= | PASS |
| B2 | Katalog: filter kategori | klik chip kategori | Hasil difilter | ✅ PASS - GET /api/products.php?category= | PASS |
| B3 | Katalog: produk custom_base muncul | kategori Semua | p5 Custom Base T-Shirt + p6 Custom Base Hoodie, badge "Custom", tombol "Buat Custom" | ✅ PASS - product_type="custom_base" di DB | PASS |
| C1 | Keranjang: tambah produk | detail produk, Tambah ke Keranjang | Badge bertambah, toast | ✅ PASS - POST /api/cart/add.php validasi stok | PASS |
| C2 | Keranjang: badge sinkron | reload / pindah halaman | Badge sama di semua halaman | ✅ PASS (Runtime) - `cart_count` konsisten dari `GET /api/cart/get.php` (dipakai `#navCartBadge`/`#tabCartBadge`), diverifikasi pada sesi browser | PASS |
| C3 | Keranjang: ubah qty / hapus | halaman keranjang | Total berubah, item hilang | ✅ PASS - POST /api/cart/update.php | PASS |
| C4 | Keranjang: kosong | hapus semua | Tampilan keranjang kosong | ✅ PASS - Empty state rendering | PASS |
| D1 | Checkout: form valid | isi lengkap + tarif | Pesanan dibuat, redirect detail | ✅ PASS - sp_create_order transaksi + lock stok | PASS |
| D2 | Checkout: form tidak valid | kosongkan field | Error di dekat field (Indonesian) | ✅ PASS - Client + server validation | PASS |
| D3 | Checkout: custom belum disetujui | URL checkout?custom=<id> request belum approved | "Penawaran tidak dapat diproses" | ✅ PASS - API validasi status custom request | PASS |
| D4 | Checkout: custom disetujui + terima | status.php terima penawaran → checkout | Order custom dibuat | ✅ PASS - sp_create_order dengan custom_request_id | PASS |
| E1 | Custom: kirim request | studio, pilih produk, upload, kirim | Request terkirim, status submitted | ✅ PASS - POST /api/custom/submit.php + finfo upload | PASS |
| E2 | Custom: upload invalid | file non-image / > 5 MB | Error format/ukuran | ✅ PASS - Server-side finfo MIME + size validation | PASS |
| E3 | Custom: admin setujui + harga | admin custom-requests, setujui + harga final | Status approved, quotedUnitPrice terisi | ✅ PASS - PUT /api/admin/custom-requests.php | PASS |
| E4 | Custom: admin tolak | admin custom-requests, tolak | Status rejected | ✅ PASS - Wajib catatan admin | PASS |
| E5 | Custom: admin revisi | admin custom-requests, revisi | Status revision_requested + catatan | ✅ PASS - Wajib catatan admin | PASS |
| E6 | Custom: pembeli terima penawaran | status.php approved, tombol terima | Redirect checkout | ✅ PASS - checkout/create-order.php (custom_request_id) → sp_create_order | PASS |
| F1 | Admin: Dashboard stats real-time | admin/dashboard.php | Total pesanan, pendapatan, pending payments, custom, produk | ✅ PASS - Multiple API calls aggregated | PASS |
| F2 | Admin: CRUD Produk | admin/products.php | Create/Read/Update/Delete produk + varian + gambar | ✅ PASS - Modal forms + API CRUD | PASS |
| F3 | Admin: Kelola Pesanan | admin/orders.php | Filter status, search, update status, courier/tracking | ✅ PASS - sp_update_order_status validation | PASS |
| F4 | Admin: Custom Request | admin/custom-requests.php | List pending, approve (harga) / reject / revision | ✅ PASS - Modal review + status validation | PASS |
| F5 | Admin: Verifikasi Pembayaran | admin/payments.php | List pending, verify/reject → auto update order | ✅ PASS (Runtime) - verify → order `processing`; verifikasi ganda 409; reject wajib catatan (400 tanpa catatan), order kembali `awaiting_payment`, pembeli bisa upload ulang | PASS |
| F6 | Admin: CRUD Ongkir & Users | admin/shipping.php, admin/users.php | CRUD shipping rates, CRUD users (role, active) | ✅ PASS - API GET/POST/PUT/DELETE | PASS |
| R1 | Responsivitas: 360 px | beranda, katalog, detail, cart, checkout, studio | Tidak ada horizontal scroll, tidak ada tumpukan | ✅ PASS (Runtime) - headless Chrome CDP, `scrollWidth = 360` | PASS |
| R2 | Responsivitas: 390 px | layaknya R1 | Tidak ada horizontal scroll | ✅ PASS (Runtime) - headless Chrome CDP, `scrollWidth = 390` | PASS |
| R3 | Responsivitas: 768 px | layaknya R1 | Tidak ada horizontal scroll | ✅ PASS (Runtime) - headless Chrome CDP, `scrollWidth = 768` | PASS |
| R4 | Responsivitas: 1024 px | layaknya R1 | Tidak ada horizontal scroll | ✅ PASS (Runtime) - headless Chrome CDP, `scrollWidth = 1024` | PASS |
| R5 | Responsivitas: 1366 px | layaknya R1 | Tidak ada horizontal scroll | ✅ PASS (Runtime) - headless Chrome CDP, `scrollWidth = 1366` | PASS |
| S1 | Keamanan: CSRF Protection | Semua form/API mutasi | Token validasi, reject tanpa token | ✅ PASS - require_csrf_or_die() di 23 endpoint | PASS |
| S2 | Keamanan: XSS Prevention | Output user data di template | htmlspecialchars escaping | ✅ PASS - Helper e() di semua template | PASS |
| S3 | Keamanan: SQL Injection | Semua query database | Prepared statements PDO | ✅ PASS - 0 raw interpolation | PASS |
| S4 | Keamanan: File Upload | Upload desain/bukti bayar | MIME finfo, size, ext whitelist, random name | ✅ PASS - api/custom/upload-design.php + payments | PASS |
| S5 | Keamanan: RBAC Server-side | Admin/buyer endpoints | require_admin, require_buyer, user_owns | ✅ PASS - Middleware di semua endpoint | PASS |
| S6 | Integrasi: Stored Procedures | Checkout & Admin Orders | sp_create_order & sp_update_order_status dipakai | ✅ PASS - Semua transaksi via SP | PASS |
| S7 | Integrasi: UUID Keys | Semua tabel pake VARCHAR(36) | lastInsertId() tidak dipakai, generate UUID manual | ✅ PASS - bin2hex(random_bytes(16)) | PASS |
| S8 | Validasi Status Order | submit-proof.php | Cek 'awaiting_payment' bukan 'pending_payment' | ✅ PASS - Fixed status check | PASS |

**Total: 43 skenario** (Auth 7, Katalog 3, Keranjang 4, Checkout 4, Custom 6, Admin 6, Responsivitas 5, Keamanan & Integrasi 8)

---

Keterangan status: PASS = berhasil dijalankan & terverifikasi; FAIL = gagal; BELUM DIUJI = belum dieksekusi. Seluruh 43 skenario sudah dijalankan pada runtime (lihat bagian "Hasil uji runtime" di bawah).

## Hasil uji runtime (6 Des 2026)

- Migrasi `database/migrations/20261206_security_and_order_fixes.sql` berhasil diterapkan ke database `merchverse` (exit 0); tabel `login_attempts` kosong, kedua stored procedure memakai collation `utf8mb4_unicode_ci`.
- **API/runtime suite: 77/77 PASS** — autentikasi & RBAC, katalog, keranjang (+ validasi stok), checkout (`sp_create_order`, pemotongan/restock stok), upload & verifikasi bukti bayar, custom request (upload desain, submit, approve, checkout, reject, revisi), CRUD admin (produk/ongkir/users), serta validasi transisi status order.
- **Browser suite (headless Chrome/CDP): 108/108 PASS** — login form (valid & invalid), halaman pembeli/admin/anonim, dan R1–R5 pada 360/390/768/1024/1366 px tanpa horizontal overflow di level halaman.
- **Uji khusus reject pembayaran: 14/14 PASS** — reject tanpa catatan ditolak (400), reject dengan catatan mengembalikan order ke `awaiting_payment` dan pembeli dapat mengunggah ulang bukti; order QA dibatalkan & stok dikembalikan.
- Data demo dipulihkan setelah pengujian: 7 users, 5 orders, 2 custom requests, `login_attempts` kosong, hash password asli, serta file upload QA dihapus dari `storage/`.

**Catatan verifikasi:**

- Database schema: 12 tabel (termasuk `login_attempts`), FK, index, view, stored procedures (`sp_create_order`, `sp_update_order_status`)
- Seed data: 2 users, 3 kategori, 6 produk, 16 varian, 8 gambar produk, 5 ongkir, 2 custom requests, 2 orders, 3 order items, 2 payments, 5 history
- API endpoints: 32 file endpoint (43 operasi HTTP) RESTful JSON dengan CSRF protection pada operasi mutasi
- Frontend pages: 20 halaman (11 buyer + 2 auth + 7 admin)
- JavaScript: `app.js`, `admin.js`, `icons.js` (`data.js` diarsipkan ke `docs/arsip/data.js`)
- CSS: Complete design system dengan Floating Pill Navbar + Bottom Tab Bar
- Security: Prepared statements, CSRF, XSS prevention, RBAC, file upload validation, session hardening, rate limiting (`login_attempts`), root & storage `.htaccess`
- **Perbaikan kritis & audit**:
  1. `checkout/create-order.php` memanggil `sp_create_order` SP
  2. `admin/orders.php` memanggil `sp_update_order_status` SP (dengan validasi transisi status & restock khusus order official)
  3. `custom/submit.php` & `admin/shipping.php` memakai UUID acak (bukan `lastInsertId()`)
  4. `custom/action.php` khusus `decline`; terima penawaran diproses lewat `checkout/create-order.php` (`custom_request_id`) → `sp_create_order`
  5. `payments/submit-proof.php` memeriksa status `awaiting_payment` / `payment_review` dan memakai root storage `merchverse/storage`
  6. `api/admin/users.php` & `shipping.php` mendukung partial PUT aman + proteksi self-demote & admin aktif terakhir
  7. `api/auth/profile.php` & `password.php` memakai HTTP PUT + verifikasi password saat ganti email + rotasi sesi & CSRF
  8. `app.js` & `admin.js` diperbaiki untuk cart checkout redirect, `Cart.setQuantity`, ongkir real-time, drag-drop studio, pagination admin, dan escaping HTML
  9. **Collation DB**: default database dinormalkan ke `utf8mb4_unicode_ci` (`ALTER DATABASE`) + `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci` pada schema/migrasi, karena parameter stored procedure mewarisi collation default DB dan memicu MySQL error 1267 saat checkout
  10. **Responsif admin mobile**: bar/navigasi admin tidak lagi memaksa lebar 718px pada 360–390px (`assets/css/style.css`), sehingga tidak ada horizontal overflow