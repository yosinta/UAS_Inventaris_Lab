<?php
/**
 * Konfigurasi koneksi database (MySQL/MariaDB - XAMPP).
 * Ubah BASE_URL jika nama folder project di htdocs berbeda.
 */
define('BASE_URL', '/uas_inventaris_lab');

$db_host = 'localhost';
$db_name = 'db_inventaris_lab';
$db_user = 'root';
$db_pass = '';          // default XAMPP: kosong

try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()) .
        '<br>Pastikan MySQL di XAMPP sudah Start dan database sudah di-import.');
}
