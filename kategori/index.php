<?php
require_once __DIR__ . '/../includes/init.php';
$judul     = 'Data Kategori';
$menuAktif = 'kategori';

$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare(
    "SELECT k.id_kategori, k.nama_kategori,
            COUNT(p.id_perangkat) AS jenis, COALESCE(SUM(p.jumlah),0) AS total_unit
     FROM kategori k LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori
     WHERE k.nama_kategori LIKE :q
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY k.nama_kategori"
);
$st->execute([':q' => "%$q%"]);
$rows = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Data Kategori</h3>
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Kategori</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-5"><input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Cari nama kategori..."></div>
    <div class="col-auto"><button class="btn btn-secondary"><i class="bi bi-search"></i> Cari</button>
        <a href="index.php" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>No</th><th>Nama Kategori</th><th>Jenis Perangkat</th><th>Total Unit</th><th style="width:120px">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= h($r['nama_kategori']) ?></td>
            <td><?= (int)$r['jenis'] ?></td>
            <td><?= (int)$r['total_unit'] ?></td>
            <td>
                <a href="form.php?id=<?= (int)$r['id_kategori'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <?= formHapus('hapus.php', $r['id_kategori'], $r['nama_kategori']) ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
