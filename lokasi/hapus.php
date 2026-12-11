<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('lokasi/index.php');
}
$id = (int)($_POST['id'] ?? 0);
try {
    $pdo->prepare('DELETE FROM lokasi WHERE id_lokasi = ?')->execute([$id]);
    setFlash('success', 'Lokasi berhasil dihapus.');
} catch (PDOException $e) {
    setFlash('danger', pesanGagalHapus($e, 'data perangkat'));
}
redirect('lokasi/index.php');
