# TEST_CHECKLIST.md — MerchVerse (Full PHP/MySQL Backend)

Lembar uji manual untuk UTS/UAS. **Kolom "Hasil aktual", "Status", dan "Bukti" diisi sendiri setelah menjalankan skenario di browser.**

## Cara mengisi
1. Jalankan aplikasi di `http://localhost/merchverse/` (Apache + MySQL XAMPP aktif, database dari `schema.sql` + `seed.sql`).
2. Gunakan akun uji sendiri (buat pembeli baru lewat Register; admin dari seed dengan password yang sudah Anda ganti).
3. Ikuti kolom "Langkah uji", tulis apa yang benar-benar terjadi di "Hasil aktual".
4. Status: **PASS** (sesuai harapan), **FAIL** (tidak sesuai, jelaskan), **BLOCKED** (tidak bisa diuji, beri alasan).
5. Simpan screenshot ke `docs/bukti/<ID>.png` (contoh `docs/bukti/A1.png`) dan tulis nama file di kolom "Bukti".
6. Skenario berstatus FAIL: catat di bagian "Temuan" di bawah, perbaiki, uji ulang, lalu perbarui barisnya.

Hasil pengujian otomatis awal (tidak diverifikasi manual) diarsipkan di `docs/arsip/TEST_CHECKLIST_otomatis.md`.

## A. Autentikasi dan Sesi
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| A1 | Login benar | Buka `login.php`, isi akun pembeli valid, klik Masuk | Redirect ke beranda, nama muncul di navbar | Login pembeli berhasil dan diarahkan ke beranda; navbar menampilkan nama akun uji. | PASS | [A1.png](docs/bukti/A1.png) |
| A2 | Login salah | Isi password salah | Pesan "Email atau password salah", tidak masuk | Muncul pesan "Email atau password salah"; pengguna tetap di halaman login. | PASS | [A2.png](docs/bukti/A2.png) |
| A3 | Daftar valid | `register.php`, isi data baru (password ≥ 8 karakter) | Akun dibuat, otomatis login | Registrasi akun uji berhasil, otomatis login, dan nama tampil di navbar. | PASS | [A3.png](docs/bukti/A3.png) |
| A4 | Daftar email duplikat | Daftar dengan email yang sudah ada | Pesan pendaftaran tidak dapat diproses (409), tanpa detail teknis | Pendaftaran email duplikat ditolak dengan pesan umum (409), tanpa detail SQL/teknis. | PASS | [A4.png](docs/bukti/A4.png) |
| A5 | Logout | Klik Keluar | Redirect, akun hilang dari navbar | Klik Keluar mengarah ke beranda; nama akun hilang dari navbar. | PASS | [A5.png](docs/bukti/A5.png) |
| A6 | Admin membuka halaman admin | Login admin, buka `/admin/dashboard.php` | Dashboard tampil | Dashboard admin tampil dan statistik pesanan terisi. | PASS | [A6.png](docs/bukti/A6.png) |
| A7 | Pembeli membuka halaman admin | Login pembeli, buka `/admin/dashboard.php` | Ditolak, redirect ke beranda | Pembeli yang membuka /admin/dashboard.php diarahkan kembali ke beranda. | PASS | [A7.png](docs/bukti/A7.png) |
| A8 | Halaman terproteksi setelah logout | Logout, buka `/orders/index.php` | Redirect ke login; setelah login kembali ke halaman tujuan | Akses /orders/index.php saat logout diarahkan ke login?next=orders.php; setelah login kembali ke halaman pesanan. | PASS | [A8.png](docs/bukti/A8.png) |
| A9 | Ganti password mencabut sesi lain | Login akun uji di dua browser (A dan B), ganti password di B, muat ulang A | A diminta login ulang; B tetap masuk | Ganti password di sesi B memaksa sesi A login ulang; sesi B tetap masuk. | PASS | [A9.png](docs/bukti/A9.png) |
| A10 | Batas percobaan login | 5 kali salah password pada akun uji, lalu percobaan ke-6 | Percobaan ke-6 mendapat pesan terlalu banyak percobaan (429) | Percobaan ke-1 sampai ke-5 gagal dengan pesan kredensial; percobaan ke-6 mendapat HTTP 429 "Terlalu banyak percobaan login". | PASS | [A10.png](docs/bukti/A10.png) |

## B. Katalog
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| B1 | Pencarian | Katalog, ketik "kaos" | Hanya produk yang cocok | Pencarian "kaos" menampilkan 2 produk yang cocok (p1 dan p5). | PASS | [B1.png](docs/bukti/B1.png) |
| B2 | Filter kategori | Klik chip Apparel | Hanya produk kategori itu | Chip Apparel menampilkan 4 produk apparel; hasilnya sama dengan API kategori. | PASS | [B2.png](docs/bukti/B2.png) |
| B3 | Produk dasar custom | Kategori Semua | Custom Base T-Shirt dan Hoodie tampil dengan badge Custom | Dua kartu Custom Base tampil dengan badge Custom dan tombol Buat Custom. | PASS | [B3.png](docs/bukti/B3.png) |
| B4 | Parameter tidak valid | Buka `/api/products.php?q[]=x` | HTTP 400 JSON "Parameter tidak valid", bukan 500 | q[]=x menghasilkan HTTP 400 JSON "Parameter tidak valid", bukan 500. | PASS | [B4.png](docs/bukti/B4.png) |

## C. Keranjang
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| C1 | Tambah produk | Detail produk, pilih varian, Tambah ke Keranjang | Badge keranjang bertambah | Tambah varian p1/v2 berhasil; badge keranjang menjadi 1. | PASS | [C1.png](docs/bukti/C1.png) |
| C2 | Badge sinkron | Pindah halaman lalu muat ulang | Jumlah badge sama di semua halaman | Badge tetap 1 di halaman keranjang dan setelah muat ulang. | PASS | [C2.png](docs/bukti/C2.png) |
| C3 | Ubah jumlah / hapus | Halaman keranjang, ubah qty, hapus item | Subtotal berubah, item hilang | Qty diubah menjadi 2; subtotal Rp 350.000 dan badge 2; item dapat dihapus. | PASS | [C3.png](docs/bukti/C3.png) |
| C4 | Keranjang kosong | Hapus semua item | Tampilan keranjang kosong | Setelah semua item dihapus, tampilan keranjang kosong muncul. | PASS | [C4.png](docs/bukti/C4.png) |
| C5 | Melebihi stok | Isi jumlah lebih besar dari stok varian | Ditolak dengan pesan stok | Jumlah melebihi stok ditolak, nilai kembali ke 1, pesan "Kuantitas melebihi stok". | PASS | [C5.png](docs/bukti/C5.png) |

## D. Checkout
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| D1 | Checkout valid | Isi data penerima, pilih ongkir, Buat Pesanan | Pesanan dibuat, redirect ke detail; stok varian berkurang | Pesanan dibuat dan diarahkan ke detail; total layar sama dengan detail (Rp 200.000); stok varian 20 menjadi 19. | PASS | [D1.png](docs/bukti/D1.png) |
| D2 | Form tidak valid | Kosongkan nama/alamat/telepon | Pesan error di dekat field | Field kosong memicu validasi browser; nomor telepon terlalu pendek memunculkan daftar error "Nomor kontak tidak valid". | PASS | [D2.png](docs/bukti/D2.png) |
| D3 | Total sesuai | Pilih ongkir berbeda | Ongkir dan total di layar sama dengan detail pesanan | Ongkir SiCepat Rp 40.000; total checkout Rp 215.000 sama dengan detail pesanan. | PASS | [D3.png](docs/bukti/D3.png) |
| D4 | Klik dua kali | Klik Buat Pesanan dua kali cepat | Hanya satu pesanan terbentuk | Klik ganda hanya menghasilkan 1 pesanan baru (jumlah pesanan bertambah tepat 1). | PASS | [D4.png](docs/bukti/D4.png) |
| D5 | Custom belum disetujui | Buka `checkout/?custom=<id>` untuk request berstatus belum approved | Ditolak | checkout/?custom=cr2 (belum approved) menampilkan "Penawaran tidak dapat diproses". | PASS | [D5.png](docs/bukti/D5.png) |

## E. Custom Merch Studio
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| E1 | Kirim request | Studio, pilih produk, unggah desain JPG/PNG, Kirim | Status `submitted`, tampil di Status Custom | Request custom terkirim, status submitted, dan tampil di halaman Status Custom. | PASS | [E1.png](docs/bukti/E1.png) |
| E2 | Upload tidak valid | Unggah `.txt` dan file di atas 5 MB | Ditolak dengan pesan format/ukuran | File .txt ditolak di UI; unggahan 6 MB ditolak server dengan HTTP 413 (maks 5 MB). | PASS | [E2.png](docs/bukti/E2.png) |
| E3 | Admin setujui + harga | Admin, Custom Request, Setujui dengan harga final | Status `approved`, harga tampil ke pembeli | Admin menyetujui dengan harga final Rp 150.000; status approved dan harga tampil ke pembeli. | PASS | [E3.png](docs/bukti/E3.png) |
| E4 | Admin tolak | Tolak dengan alasan | Status `rejected`; tanpa alasan ditolak | Tanpa catatan ditolak ("Catatan admin wajib diisi"); dengan alasan status menjadi rejected. | PASS | [E4.png](docs/bukti/E4.png) |
| E5 | Admin minta revisi | Revisi dengan catatan | Status `revision_requested`; pembeli bisa unggah revisi | Pembeli dapat mengunggah desain revisi untuk cr2; pesan "Desain revisi terkirim", status menjadi under_review. | PASS | [E5.png](docs/bukti/E5.png) |
| E6 | Pembeli terima penawaran | Status Custom, Terima dan Checkout | Order custom dibuat, request menjadi `ordered` | Pembeli menerima penawaran dan checkout; order custom dibuat dan request menjadi ordered. | PASS | [E6.png](docs/bukti/E6.png) |
| E7 | Batalkan order custom | Admin batalkan order custom di Kelola Pesanan | Request kembali `approved` dan bisa dipesan ulang | Admin membatalkan order custom; request kembali approved dan tombol pesan ulang muncul. | PASS | [E7.png](docs/bukti/E7.png) |
| E8 | Pembeli menolak penawaran | Tombol Tolak pada penawaran | Status request berubah sesuai alur | Pembeli menolak penawaran; status request menjadi rejected. | PASS | [E8.png](docs/bukti/E8.png) |

## F. Panel Admin
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| F1 | Dashboard | Buka dashboard admin | Statistik tampil tanpa error Console | Dashboard tampil dengan statistik; tidak ada page error di Console. | PASS | [F1.png](docs/bukti/F1.png) |
| F2 | CRUD produk | Tambah, ubah, nonaktifkan, hapus produk uji | Perubahan tersimpan dan tampil di katalog | Produk uji ditambah, diubah (nama/harga), dinonaktifkan (hilang dari katalog), lalu dihapus. | PASS | [F2.png](docs/bukti/F2.png) |
| F3 | Kelola pesanan | Filter status, cari, ubah status, isi kurir dan resi | Status dan riwayat tercatat | Pencarian dan filter status berfungsi; status diubah ke shipped dengan kurir dan resi tercatat. | PASS | [F3.png](docs/bukti/F3.png) |
| F4 | Verifikasi pembayaran: verifikasi | Admin, Pembayaran, klik lihat bukti lalu Verifikasi | Modal bukti terbuka; order menjadi `processing` | Modal bukti terbuka; Verifikasi membuat payment verified dan order menjadi processing. | PASS | [F4.png](docs/bukti/F4.png) |
| F5 | Verifikasi pembayaran: tolak | Klik Tolak, isi catatan | Pembayaran `rejected`, order kembali `awaiting_payment`, pembeli bisa unggah ulang; tanpa catatan ditolak | Tolak tanpa catatan dicegah; dengan catatan payment rejected, order kembali awaiting_payment, dan form unggah ulang tersedia. | PASS | [F5.png](docs/bukti/F5.png) |
| F6 | CRUD ongkir | Tambah, ubah, hapus tarif | Perubahan tersimpan tanpa error Console | Tarif ongkir uji ditambah, diubah (Rp 15.000), lalu dihapus tanpa error Console. | PASS | [F6.png](docs/bukti/F6.png) |
| F7 | CRUD pengguna | Tambah dan ubah pengguna uji | Perubahan tersimpan tanpa error Console | Pengguna uji ditambah dan namanya diubah; perubahan tersimpan. | PASS | [F7.png](docs/bukti/F7.png) |
| F8 | Proteksi admin terakhir | Coba turunkan role atau nonaktifkan diri sendiri / admin aktif terakhir | Ditolak server | UI menolak penurunan role sendiri; API menolak menonaktifkan diri (409); akun tetap admin aktif. | PASS | [F8.png](docs/bukti/F8.png) |

## G. Alur dan Status Pesanan
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| G1 | Alur lengkap reguler | Pembeli checkout, unggah bukti; admin verifikasi, kirim; pembeli konfirmasi diterima | Status berurutan awaiting_payment, payment_review, processing, shipped, completed; riwayat lengkap | Alur awaiting_payment, payment_review, processing, shipped, completed tercatat lengkap di riwayat. | PASS | [G1.png](docs/bukti/G1.png) |
| G2 | Transisi tidak sah | Ubah status order `completed` ke `processing` lewat admin | Ditolak dengan pesan transisi tidak diizinkan | completed ke processing ditolak dengan pesan transisi tidak diizinkan; status tetap completed. | PASS | [G2.png](docs/bukti/G2.png) |
| G3 | Batalkan order official | Batalkan order belum dibayar | Stok varian kembali tepat sekali | Stok bertambah 1 tepat sekali saat pembatalan; pembatalan kedua tidak mengubah stok. | PASS | [G3.png](docs/bukti/G3.png) |

## R. Responsivitas
Halaman yang diperiksa pada tiap ukuran: beranda, katalog, detail produk, keranjang, checkout, riwayat pesanan, studio custom, dan satu halaman admin.

| ID | Ukuran | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|--------|-------------|------------------|--------------|--------|-------|
| R1 | 360 × 800 | DevTools, mode device, buka halaman di atas | Tanpa scroll horizontal, teks tidak terpotong, tombol bisa diklik | 360x800: tidak ada scroll horizontal di 8 halaman; tombol utama terlihat dan dapat diklik. | PASS | [R1.png](docs/bukti/R1.png) |
| R2 | 390 × 844 | Sama | Sama | 390x844: tidak ada scroll horizontal di 8 halaman; tombol utama terlihat dan dapat diklik. | PASS | [R2.png](docs/bukti/R2.png) |
| R3 | 768 × 1024 | Sama | Sama | 768x1024: tidak ada scroll horizontal di 8 halaman; tombol utama terlihat dan dapat diklik. | PASS | [R3.png](docs/bukti/R3.png) |
| R4 | 1366 × 768 | Sama | Sama | 1366x768: tidak ada scroll horizontal di 8 halaman; tombol utama terlihat dan dapat diklik. | PASS | [R4.png](docs/bukti/R4.png) |
| R5 | 1920 × 1080 | Sama | Sama | 1920x1080: tidak ada scroll horizontal di 8 halaman; tombol utama terlihat dan dapat diklik. | PASS | [R5.png](docs/bukti/R5.png) |

## S. Keamanan dan Integrasi
| ID | Skenario | Langkah uji | Hasil diharapkan | Hasil aktual | Status | Bukti |
|----|----------|-------------|------------------|--------------|--------|-------|
| S1 | CSRF | Login, di Console jalankan `fetch('/merchverse/api/cart/add.php',{method:'POST',credentials:'include'})` tanpa token | Ditolak (403) | POST cart/add tanpa X-CSRF-Token menghasilkan HTTP 403 "CSRF token tidak valid atau hilang". | PASS | [S1.png](docs/bukti/S1.png) |
| S2 | XSS | Daftar dengan nama `<script>alert(1)</script>`, lihat navbar dan halaman admin Pengguna | Tampil sebagai teks, tidak ada popup | Nama <script>alert(1)</script> tampil sebagai teks di navbar dan tabel admin; tidak ada dialog alert. | PASS | [S2.png](docs/bukti/S2.png) |
| S3 | SQL injection | Cari `' OR 1=1--` di katalog | Hasil kosong/normal tanpa error SQL | Pencarian ' OR 1=1-- menghasilkan 0 produk, tanpa error SQL di halaman. | PASS | [S3.png](docs/bukti/S3.png) |
| S4 | Upload berbahaya | Unggah `.php`, `.svg`, dan JPG bernama `.png` | Semua ditolak | File .php dan .svg ditolak 415; JPEG bernama .png ditolak 415 karena ekstensi tidak sesuai isi. | PASS | [S4.png](docs/bukti/S4.png) |
| S5 | RBAC API | Login pembeli, buka `/merchverse/api/admin/orders.php` | 403 | GET /api/admin/orders.php sebagai pembeli menghasilkan HTTP 403 "Akses khusus admin". | PASS | [S5.png](docs/bukti/S5.png) |
| S6 | IDOR | Pembeli A membuka `orders/detail.php?id=` milik pembeli B | 404 / ditolak | Order milik pembeli lain menghasilkan API 404; halaman menampilkan pesan pesanan tidak ditemukan/akses ditolak. | PASS | [S6.png](docs/bukti/S6.png) |
| S7 | File sensitif | Buka `/merchverse/database/schema.sql`, `/merchverse/.git/HEAD`, `/merchverse/config.php`, `/merchverse/storage/` | Semua 403/404 | schema.sql, .git/HEAD, config.php, dan storage/ semuanya menghasilkan HTTP 403. | PASS | [S7.png](docs/bukti/S7.png) |
| S8 | Header keamanan | Buka DevTools Network, lihat header respons beranda | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` ada | X-Frame-Options SAMEORIGIN, X-Content-Type-Options nosniff, Referrer-Policy strict-origin-when-cross-origin. | PASS | [S8.png](docs/bukti/S8.png) |
| S9 | Cookie sesi | DevTools Application, Cookies | `MV_SESSION` HttpOnly dan SameSite=Lax | Cookie MV_SESSION HttpOnly=true dan SameSite=Lax. | PASS | [S9.png](docs/bukti/S9.png) |
| S10 | Stored procedure | Buat order lalu ubah status lewat admin | Perubahan tercatat di `order_status_history` | 5 baris order_status_history dan 5 langkah timeline, dari awaiting_payment sampai completed. | PASS | [S10.png](docs/bukti/S10.png) |

## Ringkasan hasil (diisi setelah semua skenario diuji)
| Grup | Jumlah skenario | PASS | FAIL | BLOCKED |
|------|-----------------|------|------|---------|
| A Autentikasi | 10 | 10 | 0 | 0 |
| B Katalog | 4 | 4 | 0 | 0 |
| C Keranjang | 5 | 5 | 0 | 0 |
| D Checkout | 5 | 5 | 0 | 0 |
| E Custom | 8 | 8 | 0 | 0 |
| F Admin | 8 | 8 | 0 | 0 |
| G Alur pesanan | 3 | 3 | 0 | 0 |
| R Responsivitas | 5 | 5 | 0 | 0 |
| S Keamanan | 10 | 10 | 0 | 0 |
| **Total** | **58** | **58** | **0** | **0** |

## Temuan selama pengujian
| ID skenario | Masalah | Tindakan perbaikan | Diuji ulang (tanggal, status) |
|-------------|---------|--------------------|-------------------------------|
| F3 | Halaman Kelola Pesanan admin belum punya kolom pencarian, sehingga pencarian pesanan (yang sudah didukung API lewat parameter `q`) tidak bisa diuji dari UI. | Menambahkan input `#admin-order-search` di `admin/orders.php` serta binding debounce dan pengiriman parameter `q` di `assets/js/admin.js`. | 2026-12-11, PASS — cari email uji mengembalikan baris yang cocok; filter status dan ubah status/kurir/resi tetap berjalan. |
| S8 | Header keamanan terkirim ganda (`X-Frame-Options: SAMEORIGIN, SAMEORIGIN`) karena blok `mod_headers` di `.htaccess` dan `mv_send_security_headers()` di PHP sama-sama mengirim header. | Menghapus blok header `mod_headers` dari `.htaccess`; header kini hanya dikirim oleh `mv_send_security_headers()` di `includes/helpers.php`. | 2026-12-11, PASS — beranda dan API masing-masing hanya mengirim satu nilai header. |
