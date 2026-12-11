<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('peminjaman/index.php');
}
$id = (int)($_POST['id'] ?? 0);
try {
    // detail_peminjaman ikut terhapus otomatis (ON DELETE CASCADE)
    $pdo->prepare('DELETE FROM peminjaman WHERE id_peminjaman = ?')->execute([$id]);
    setFlash('success', 'Peminjaman berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('danger', 'Gagal menghapus data.');
}
redirect('peminjaman/index.php');
