<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('kategori/index.php');
}
$id = (int)($_POST['id'] ?? 0);
try {
    $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?')->execute([$id]);
    setFlash('success', 'Kategori berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('danger', pesanGagalHapus($e, 'data perangkat'));
}
redirect('kategori/index.php');
