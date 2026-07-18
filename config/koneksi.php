<?php
define('DB_HOST',    'localhost');
define('DB_NAME',    'siprima');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

if (!defined('BASE_URL')) {
    $root_dir = str_replace('\\', '/', dirname(__DIR__));
    $doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']), '/');
    $base     = str_replace($doc_root, '', $root_dir);
    define('BASE_URL', rtrim($base, '/'));
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('[SIPRIMA] Koneksi DB gagal: ' . $e->getMessage());
            http_response_code(503);
            die('<div style="font-family:sans-serif;padding:2rem;color:#c0392b;"><h2>Koneksi Database Gagal</h2><p>Pastikan MySQL sudah berjalan dan konfigurasi di <code>config/koneksi.php</code> sudah benar.</p></div>');
        }
    }
    return $pdo;
}
