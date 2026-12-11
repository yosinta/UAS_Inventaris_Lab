<?php
require_once __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('peminjaman/index.php');
}
$id = (int)($_POST['id'] ?? 0);

// Hanya peminjaman yang masih berstatus Dipinjam yang bisa dikembalikan
$st = $pdo->prepare("UPDATE peminjaman SET status = 'Dikembalikan', tanggal_dikembalikan = CURDATE()
                     WHERE id_peminjaman = ? AND status = 'Dipinjam'");
$st->execute([$id]);

if ($st->rowCount() > 0) {
    setFlash('success', 'Peminjaman ditandai sudah dikembalikan.');
} else {
    setFlash('warning', 'Peminjaman tidak ditemukan atau sudah dikembalikan.');
}
redirect('peminjaman/index.php');
