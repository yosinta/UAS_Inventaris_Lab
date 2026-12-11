<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('peminjam/index.php');
}
$id = (int)($_POST['id'] ?? 0);
try {
    $pdo->prepare('DELETE FROM peminjam WHERE id_peminjam = ?')->execute([$id]);
    setFlash('success', 'Peminjam berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('danger', pesanGagalHapus($e, 'data peminjaman'));
}
redirect('peminjam/index.php');
