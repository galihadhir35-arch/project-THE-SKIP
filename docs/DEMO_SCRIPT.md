# Naskah Latihan Demo MerchVerse (±10 menit)

Persiapan: Apache + MySQL aktif, database baru dari `schema.sql` lalu `seed.sql`, dua browser (pembeli dan admin), password akun bawaan sudah diganti.

## 1. Pembukaan (1 menit)
- Perkenalan: MerchVerse, toko merch band THE SKIP + Custom Merch Studio.
- Sebut: PHP native + MySQL, Bootstrap + jQuery, pembayaran simulasi.

## 2. Alur belanja (3 menit)
1. Register pembeli baru, lalu masuk.
2. Katalog: cari "kaos", filter kategori, buka detail, pilih varian.
3. Keranjang, pilih ongkir, Checkout, isi data penerima, Buat Pesanan.
4. Detail pesanan: unggah bukti pembayaran.

Poin penjelasan kode: `sp_create_order` memakai transaksi dan `SELECT ... FOR UPDATE` pada stok varian, jadi dua pembeli tidak bisa memesan stok yang sama. Harga dihitung di server, bukan dari browser.

## 3. Sisi admin (2 menit)
1. Login admin, menu Pembayaran: lihat bukti, Verifikasi.
2. Menu Pesanan: ubah ke Processing lalu Shipped, isi kurir dan resi.
3. Tunjukkan timeline status di sisi pembeli.

Poin: `sp_update_order_status` menolak transisi tidak sah dan mencatat riwayat.

## 4. Custom Merch (2 menit)
1. Pembeli: Studio, pilih produk dasar, unggah desain, kirim.
2. Admin: Custom Request, Setujui dengan harga final.
3. Pembeli: Status Custom, Terima dan Checkout.

Poin: upload divalidasi MIME (finfo), ukuran, nama acak; file disajikan lewat endpoint dengan cek kepemilikan.

## 5. Keamanan (1,5 menit)
- Login sebagai pembeli, buka `/admin/dashboard.php`: ditolak (RBAC).
- Console: `fetch('/merchverse/api/cart/add.php',{method:'POST',credentials:'include'})` tanpa token: 403 (CSRF).
- Buka `/merchverse/database/schema.sql`: 403.
- 5 kali salah password: percobaan berikutnya diblokir (rate limit).

## 6. Penutup (0,5 menit)
- Batasan: pembayaran simulasi, belum ada kedaluwarsa order, belum ada reset password.
- Rencana: payment gateway, email, tes otomatis.

## Pertanyaan yang mungkin muncul
- Mengapa PDO prepared statement? Mencegah SQL injection karena data dipisah dari perintah SQL.
- Apa itu CSRF dan bagaimana dicegah? Token per sesi dikirim di header `X-CSRF-Token` dan dicek server pada setiap mutasi.
- Bagaimana mencegah stok minus? Transaksi + kunci baris saat checkout.
- Mengapa tidak pakai framework? Tujuan tugas: memahami dasar; struktur include/helper/api dipisah rapi.
