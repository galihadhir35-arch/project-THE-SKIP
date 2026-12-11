-- Skrip pemulihan hash password untuk akun awal di database lokal.
-- PERINGATAN: Hanya untuk lingkungan development lokal! Ganti hash dengan password_hash() baru sebelum dijalankan.
-- Contoh generate hash: php -r "echo password_hash('PasswordBaruAnda', PASSWORD_DEFAULT);"
USE `merchverse`;
-- UPDATE users SET password_hash = '<HASH_BCRYPT_BARU>' WHERE email = 'buyer@merchverse.com';
-- UPDATE users SET password_hash = '<HASH_BCRYPT_BARU>' WHERE email = 'admin@merchverse.com';
