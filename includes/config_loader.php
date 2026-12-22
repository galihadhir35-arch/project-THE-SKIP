<?php
/**
 * Pemuat konfigurasi tunggal.
 *
 * - Membaca config.php sekali saja (hasil disimpan di memori).
 * - Bila config.php tidak ada atau bentuknya salah, menulis pesan jelas ke error_log
 *   dan menampilkan pesan umum (HTTP 503), bukan error 500 tanpa keterangan.
 * - Teks liar di luar tag PHP pada config.php (mis. hasil tempel yang salah) dibuang,
 *   sehingga tidak tercetak ke halaman dan tidak membocorkan nilai konfigurasi.
 */

if (!function_exists('mv_load_config')) {
    function mv_load_config(): array
    {
        static $cached = null;

        if ($cached !== null) {
            return $cached;
        }

        $file = __DIR__ . '/../config.php';

        if (!is_file($file)) {
            mv_config_fail('MerchVerse: config.php tidak ditemukan. Salin config.example.php menjadi config.php lalu isi nilainya.');
        }

        // require_once: berkas lain yang memanggil require_once config.php sesudahnya
        // tidak akan menjalankan (dan mencetak) isinya lagi.
        ob_start();
        try {
            $loaded = require_once $file;
            if ($loaded === true) {
                // Sudah pernah dimuat oleh berkas lain; ambil nilainya lagi.
                $loaded = require $file;
            }
        } finally {
            ob_end_clean();
        }

        $required = ['db', 'app', 'session', 'security'];
        if (!is_array($loaded)) {
            mv_config_fail('MerchVerse: config.php tidak mengembalikan array. Pastikan berisi "return [ ... ];" dan tidak ada teks lain.');
        }
        foreach ($required as $key) {
            if (!isset($loaded[$key]) || !is_array($loaded[$key])) {
                mv_config_fail('MerchVerse: config.php kehilangan bagian "' . $key . '". Bandingkan dengan config.example.php.');
            }
        }

        $cached = $loaded;
        return $cached;
    }

    function mv_config_fail(string $logMessage): void
    {
        error_log($logMessage);
        if (!headers_sent()) {
            http_response_code(503);
            header('Content-Type: text/plain; charset=utf-8');
        }
        echo 'Aplikasi belum dikonfigurasi dengan benar. Hubungi administrator.';
        exit;
    }
}
