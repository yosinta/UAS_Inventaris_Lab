<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('perangkat/index.php');
}
$id = (int)($_POST['id'] ?? 0);
try {
    $pdo->prepare('DELETE FROM perangkat WHERE id_perangkat = ?')->execute([$id]);
    setFlash('success', 'Perangkat berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('danger', pesanGagalHapus($e, 'data peminjaman atau perawatan'));
}
redirect('perangkat/index.php');
