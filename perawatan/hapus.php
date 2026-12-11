<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('perawatan/index.php');
}
$id = (int)($_POST['id'] ?? 0);
try {
    $pdo->prepare('DELETE FROM perawatan WHERE id_perawatan = ?')->execute([$id]);
    setFlash('success', 'Catatan perawatan berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('danger', 'Gagal menghapus data.');
}
redirect('perawatan/index.php');
