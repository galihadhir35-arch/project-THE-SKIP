# ERD — MerchVerse Database

Sumber kebenaran: `database/schema.sql` (12 tabel). View dan stored procedure tidak digambar sebagai entitas.

## Diagram (Mermaid)

```mermaid
erDiagram
    users ||--o{ products : ""
    users ||--o{ shipping_rates : "memperbarui"
    users ||--o{ custom_requests : "mengajukan"
    users ||--o{ custom_requests : "meninjau"
    users ||--o{ orders : "membuat"
    users ||--o{ payments : "memverifikasi"
    users ||--o{ order_status_history : "mengubah"

    categories ||--o{ products : "memiliki"

    products ||--o{ product_images : "memiliki"
    products ||--o{ product_variants : "memiliki"
    products ||--o{ custom_requests : "menjadi basis"
    products ||--o{ order_items : "dirujuk"

    product_variants ||--o{ order_items : "dirujuk"

    shipping_rates ||--o{ orders : "digunakan"

    custom_requests ||--o{ orders : "dikonversi"

    orders ||--o{ order_items : "berisi"
    orders ||--o{ payments : "memiliki"
    orders ||--o{ order_status_history : "memiliki"

    login_attempts {
        BIGINT_UNSIGNED id PK
        VARCHAR(191) attempt_key
        VARCHAR(45) ip_address
        INT_UNSIGNED attempted_at
    }

    users {
        VARCHAR(36) id PK
        VARCHAR(100) name
        VARCHAR(190) email UK
        VARCHAR(255) password_hash
        ENUM role
        TINYINT(1) is_active
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    categories {
        VARCHAR(36) id PK
        VARCHAR(100) name
        VARCHAR(120) slug UK
        TINYINT(1) is_active
        TIMESTAMP created_at
    }
    products {
        VARCHAR(36) id PK
        VARCHAR(36) category_id FK
        VARCHAR(200) name
        VARCHAR(220) slug UK
        TEXT description
        ENUM product_type
        INT_UNSIGNED base_price
        VARCHAR(500) cover_image
        TINYINT(1) is_active
        TINYINT(1) featured
        TINYINT(1) in_stock
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    product_images {
        VARCHAR(36) id PK
        VARCHAR(36) product_id FK
        VARCHAR(500) file_path
        VARCHAR(255) alt_text
        INT_UNSIGNED sort_order
        TIMESTAMP created_at
    }
    product_variants {
        VARCHAR(36) id PK
        VARCHAR(36) product_id FK
        VARCHAR(100) sku UK
        VARCHAR(50) size
        VARCHAR(50) color
        INT price_adjustment
        INT_UNSIGNED stock_qty
        TINYINT(1) is_active
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    shipping_rates {
        VARCHAR(36) id PK
        VARCHAR(100) area
        VARCHAR(100) service_name
        INT_UNSIGNED fee
        TINYINT(1) is_active
        VARCHAR(36) updated_by FK
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    custom_requests {
        VARCHAR(36) id PK
        VARCHAR(50) code UK
        VARCHAR(36) user_id FK
        VARCHAR(36) product_id FK
        VARCHAR(50) size
        VARCHAR(50) color
        INT_UNSIGNED quantity
        VARCHAR(500) design_file_path
        VARCHAR(255) design_file_name
        TEXT design_notes
        ENUM status
        INT_UNSIGNED quoted_unit_price
        TEXT admin_note
        VARCHAR(36) reviewed_by FK
        TIMESTAMP reviewed_at
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    orders {
        VARCHAR(36) id PK
        VARCHAR(50) order_code UK
        VARCHAR(36) user_id FK
        ENUM order_type
        VARCHAR(36) custom_request_id FK UK
        ENUM status
        INT_UNSIGNED subtotal
        VARCHAR(36) shipping_rate_id FK
        INT_UNSIGNED shipping_fee
        INT_UNSIGNED total
        VARCHAR(100) recipient_name
        VARCHAR(20) recipient_phone
        TEXT recipient_address
        VARCHAR(100) recipient_city
        VARCHAR(10) recipient_postal
        VARCHAR(100) courier_name
        VARCHAR(100) tracking_number
        TIMESTAMP created_at
        TIMESTAMP updated_at
        TIMESTAMP paid_at
        TIMESTAMP shipped_at
    }
    order_items {
        VARCHAR(36) id PK
        VARCHAR(36) order_id FK
        VARCHAR(36) product_id FK
        VARCHAR(36) variant_id FK
        VARCHAR(200) product_name_snapshot
        VARCHAR(100) sku_snapshot
        VARCHAR(50) size_snapshot
        VARCHAR(50) color_snapshot
        INT_UNSIGNED unit_price
        INT_UNSIGNED quantity
        INT_UNSIGNED line_total
    }
    payments {
        VARCHAR(36) id PK
        VARCHAR(36) order_id FK UK
        VARCHAR(50) method
        INT_UNSIGNED amount
        ENUM status
        VARCHAR(500) proof_file_path
        VARCHAR(255) proof_file_name
        TIMESTAMP submitted_at
        VARCHAR(36) verified_by FK
        TIMESTAMP verified_at
        TEXT rejection_note
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }
    order_status_history {
        VARCHAR(36) id PK
        VARCHAR(36) order_id FK
        VARCHAR(50) old_status
        VARCHAR(50) new_status
        VARCHAR(36) changed_by FK
        TEXT note
        TIMESTAMP created_at
    }
```

## Kamus Data

### users
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| name | VARCHAR(100) | NOT NULL | Nama pengguna |
| email | VARCHAR(190) | NOT NULL, UNIQUE | Email login |
| password_hash | VARCHAR(255) | NOT NULL | Hash password |
| role | ENUM('buyer','admin') | NOT NULL, DEFAULT 'buyer' | Peran |
| is_active | TINYINT(1) | NOT NULL, DEFAULT 1 | Status aktif |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE | Waktu diubah |

### categories
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| name | VARCHAR(100) | NOT NULL | Nama kategori |
| slug | VARCHAR(120) | NOT NULL, UNIQUE | Slug URL |
| is_active | TINYINT(1) | NOT NULL, DEFAULT 1 | Status aktif |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |

### products
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| category_id | VARCHAR(36) | FK→categories.id, NOT NULL | Kategori produk |
| name | VARCHAR(200) | NOT NULL | Nama produk |
| slug | VARCHAR(220) | NOT NULL, UNIQUE | Slug URL |
| description | TEXT | NULL | Deskripsi |
| product_type | ENUM('official','custom_base') | NOT NULL, DEFAULT 'official' | Tipe produk |
| base_price | INT UNSIGNED | NOT NULL, DEFAULT 0 | Harga dasar |
| cover_image | VARCHAR(500) | NULL | Path cover |
| is_active | TINYINT(1) | NOT NULL, DEFAULT 1 | Status aktif |
| featured | TINYINT(1) | NOT NULL, DEFAULT 0 | Unggulan |
| in_stock | TINYINT(1) | NOT NULL, DEFAULT 1 | Status stok |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE | Waktu diubah |

### product_images
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| product_id | VARCHAR(36) | FK→products.id, NOT NULL | Produk |
| file_path | VARCHAR(500) | NOT NULL | Path file |
| alt_text | VARCHAR(255) | NULL | Teks alt |
| sort_order | INT UNSIGNED | NOT NULL, DEFAULT 0 | Urutan |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |

### product_variants
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| product_id | VARCHAR(36) | FK→products.id, NOT NULL | Produk |
| sku | VARCHAR(100) | NOT NULL, UNIQUE | SKU |
| size | VARCHAR(50) | NOT NULL | Ukuran |
| color | VARCHAR(50) | NOT NULL | Warna |
| price_adjustment | INT | NOT NULL, DEFAULT 0 | Penyesuaian harga |
| stock_qty | INT UNSIGNED | NOT NULL, DEFAULT 0 | Stok |
| is_active | TINYINT(1) | NOT NULL, DEFAULT 1 | Status aktif |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE | Waktu diubah |

### shipping_rates
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| area | VARCHAR(100) | NOT NULL | Area |
| service_name | VARCHAR(100) | NOT NULL | Nama layanan |
| fee | INT UNSIGNED | NOT NULL, DEFAULT 0 | Ongkir |
| is_active | TINYINT(1) | NOT NULL, DEFAULT 1 | Status aktif |
| updated_by | VARCHAR(36) | FK→users.id, NULL | Admin pengubah |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE | Waktu diubah |

### custom_requests
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| code | VARCHAR(50) | NOT NULL, UNIQUE | Kode request |
| user_id | VARCHAR(36) | FK→users.id, NOT NULL | Pemohon |
| product_id | VARCHAR(36) | FK→products.id, NOT NULL | Produk dasar |
| size | VARCHAR(50) | NOT NULL | Ukuran |
| color | VARCHAR(50) | NOT NULL | Warna |
| quantity | INT UNSIGNED | NOT NULL, DEFAULT 1 | Jumlah |
| design_file_path | VARCHAR(500) | NULL | Path desain |
| design_file_name | VARCHAR(255) | NULL | Nama file desain |
| design_notes | TEXT | NULL | Catatan desain |
| status | ENUM('submitted','under_review','revision_requested','approved','rejected','ordered') | NOT NULL, DEFAULT 'submitted' | Status |
| quoted_unit_price | INT UNSIGNED | NULL, DEFAULT 0 | Harga final per unit |
| admin_note | TEXT | NULL | Catatan admin |
| reviewed_by | VARCHAR(36) | FK→users.id, NULL | Admin reviewer |
| reviewed_at | TIMESTAMP | NULL | Waktu review |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE | Waktu diubah |

### orders
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| order_code | VARCHAR(50) | NOT NULL, UNIQUE | Kode order |
| user_id | VARCHAR(36) | FK→users.id, NOT NULL | Pembeli |
| order_type | ENUM('official','custom') | NOT NULL, DEFAULT 'official' | Tipe order |
| custom_request_id | VARCHAR(36) | FK→custom_requests.id, NULL, UNIQUE | Request custom terkait |
| status | ENUM('awaiting_payment','payment_review','processing','shipped','completed','cancelled') | NOT NULL, DEFAULT 'awaiting_payment' | Status order |
| subtotal | INT UNSIGNED | NOT NULL, DEFAULT 0 | Subtotal |
| shipping_rate_id | VARCHAR(36) | FK→shipping_rates.id, NULL | Tarif ongkir |
| shipping_fee | INT UNSIGNED | NOT NULL, DEFAULT 0 | Ongkir |
| total | INT UNSIGNED | NOT NULL, DEFAULT 0 | Total |
| recipient_name | VARCHAR(100) | NOT NULL | Nama penerima |
| recipient_phone | VARCHAR(20) | NOT NULL | Telepon penerima |
| recipient_address | TEXT | NOT NULL | Alamat penerima |
| recipient_city | VARCHAR(100) | NOT NULL | Kota penerima |
| recipient_postal | VARCHAR(10) | NULL | Kode pos |
| courier_name | VARCHAR(100) | NULL | Kurir |
| tracking_number | VARCHAR(100) | NULL | Nomor resi |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE | Waktu diubah |
| paid_at | TIMESTAMP | NULL | Waktu bayar |
| shipped_at | TIMESTAMP | NULL | Waktu kirim |

### order_items
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| order_id | VARCHAR(36) | FK→orders.id, NOT NULL | Order |
| product_id | VARCHAR(36) | FK→products.id, NULL | Produk (boleh null jika dihapus) |
| variant_id | VARCHAR(36) | FK→product_variants.id, NULL | Varian (boleh null jika dihapus) |
| product_name_snapshot | VARCHAR(200) | NOT NULL | Snapshot nama produk |
| sku_snapshot | VARCHAR(100) | NULL | Snapshot SKU |
| size_snapshot | VARCHAR(50) | NULL | Snapshot ukuran |
| color_snapshot | VARCHAR(50) | NULL | Snapshot warna |
| unit_price | INT UNSIGNED | NOT NULL, DEFAULT 0 | Harga satuan |
| quantity | INT UNSIGNED | NOT NULL, DEFAULT 1 | Jumlah |
| line_total | INT UNSIGNED | NOT NULL, DEFAULT 0 | Total baris |

### payments
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| order_id | VARCHAR(36) | FK→orders.id, NOT NULL, UNIQUE | Order (1:1) |
| method | VARCHAR(50) | NOT NULL, DEFAULT 'Transfer (Simulasi)' | Metode |
| amount | INT UNSIGNED | NOT NULL, DEFAULT 0 | Jumlah |
| status | ENUM('awaiting_proof','pending_verification','verified','rejected') | NOT NULL, DEFAULT 'awaiting_proof' | Status pembayaran |
| proof_file_path | VARCHAR(500) | NULL | Path bukti |
| proof_file_name | VARCHAR(255) | NULL | Nama file bukti |
| submitted_at | TIMESTAMP | NULL | Waktu submit bukti |
| verified_by | VARCHAR(36) | FK→users.id, NULL | Admin verifikator |
| verified_at | TIMESTAMP | NULL | Waktu verifikasi |
| rejection_note | TEXT | NULL | Catatan penolakan |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |
| updated_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP ON UPDATE | Waktu diubah |

### order_status_history
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | VARCHAR(36) | PK | UUID |
| order_id | VARCHAR(36) | FK→orders.id, NOT NULL | Order |
| old_status | VARCHAR(50) | NULL | Status lama |
| new_status | VARCHAR(50) | NOT NULL | Status baru |
| changed_by | VARCHAR(36) | FK→users.id, NULL | Pengubah |
| note | TEXT | NULL | Catatan |
| created_at | TIMESTAMP | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Waktu dibuat |

### login_attempts
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | ID baris percobaan |
| attempt_key | VARCHAR(191) | NOT NULL, INDEX (attempt_key, attempted_at) | Kunci pembatas (mis. `login_ip:`, `login_pair:`, `login_email:`) |
| ip_address | VARCHAR(45) | NOT NULL | Alamat IP klien |
| attempted_at | INT UNSIGNED | NOT NULL, INDEX | Waktu percobaan (epoch detik) |

## Ringkasan Relasi

| Tabel Induk | Tabel Anak | Kolom FK | Kardinalitas | ON DELETE |
|---|---|---|---|---|
| categories | products | category_id | 1:N | RESTRICT |
| products | product_images | product_id | 1:N | CASCADE |
| products | product_variants | product_id | 1:N | CASCADE |
| products | custom_requests | product_id | 1:N | RESTRICT |
| products | order_items | product_id | 1:N | SET NULL |
| users | shipping_rates | updated_by | 1:N | SET NULL |
| users | custom_requests | user_id | 1:N | RESTRICT |
| users | custom_requests | reviewed_by | 1:N | SET NULL |
| users | orders | user_id | 1:N | RESTRICT |
| users | payments | verified_by | 1:N | SET NULL |
| users | order_status_history | changed_by | 1:N | SET NULL |
| shipping_rates | orders | shipping_rate_id | 1:N | SET NULL |
| custom_requests | orders | custom_request_id | 1:1 | SET NULL |
| orders | order_items | order_id | 1:N | CASCADE |
| orders | payments | order_id | 1:1 | CASCADE |
| orders | order_status_history | order_id | 1:N | CASCADE |
| product_variants | order_items | variant_id | 1:N | SET NULL |

## Catatan Normalisasi & Keputusan Desain

1. Semua primary key menggunakan `VARCHAR(36)` (UUID) agar ID tidak auto-increment dan aman ditampilkan di URL.
2. `order_items` menyimpan snapshot (`product_name_snapshot`, `sku_snapshot`, `size_snapshot`, `color_snapshot`, `unit_price`) agar riwayat pesanan tidak berubah jika produk/varian diubah atau dihapus.
3. `orders.custom_request_id` bersifat UNIQUE, sehingga satu custom request hanya dapat dikonversi menjadi satu order (1:1).
4. `payments.order_id` bersifat UNIQUE, sehingga satu order memiliki tepat satu pembayaran (1:1).
5. Penghapusan produk dibatasi (`ON DELETE RESTRICT`) pada `products` dari `categories` dan `custom_requests` untuk menjaga integritas referensi.
6. `login_attempts` berdiri sendiri tanpa foreign key karena kuncinya berupa string (IP/email ter-hash), bukan ID pengguna; baris lama dibersihkan otomatis setelah 24 jam.

## Catatan

- Relasi `users` ke `products` tidak ada FK langsung di `schema.sql` (produk tidak memiliki kolom `created_by`), sehingga tidak digambar.
- `quoted_unit_price` pada `custom_requests` didefinisikan `DEFAULT 0` dengan tipe `INT UNSIGNED` (nullable secara eksplisit di DDL).
