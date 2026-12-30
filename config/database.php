<?php
// Konfigurasi aplikasi & koneksi database (PDO).
// Default XAMPP: user root, password kosong. Ubah di sini jika berbeda.
// BASE_URL dideteksi otomatis dari lokasi folder project terhadap document root,
// jadi CSS/JS tetap termuat walau nama folder bukan "monify" (mis. monify-main).
// Jika deteksi gagal, isi manual, contoh: define('BASE_URL', '/monify');
(function () {
    $norm = fn($p) => rtrim(str_replace('\\', '/', (string)$p), '/');
    $root = $norm(realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $proj = $norm(realpath(__DIR__ . '/..'));
    // stripos: Windows tidak membedakan huruf besar/kecil (C:/xampp vs c:/xampp)
    if ($root !== '' && stripos($proj, $root) === 0) {
        $base = substr($proj, strlen($root));
    } else {
        $base = '/' . basename($proj);
    }
    define('BASE_URL', rtrim($base, '/'));
})();
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'monify_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal. Pastikan MySQL aktif dan database monify_db sudah di-import.');
        }
    }
    return $pdo;
}
