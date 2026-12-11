<?php
require_once __DIR__ . '/../includes/init.php';
$judul     = 'Data Lokasi';
$menuAktif = 'lokasi';

$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare(
    "SELECT l.id_lokasi, l.nama_lokasi, l.keterangan,
            COUNT(p.id_perangkat) AS jenis, COALESCE(SUM(p.jumlah),0) AS total_unit
     FROM lokasi l LEFT JOIN perangkat p ON p.id_lokasi = l.id_lokasi
     WHERE l.nama_lokasi LIKE :q1 OR l.keterangan LIKE :q2
     GROUP BY l.id_lokasi, l.nama_lokasi, l.keterangan
     ORDER BY l.nama_lokasi"
);
$st->execute([':q1' => "%$q%", ':q2' => "%$q%"]);
$rows = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Data Lokasi</h3>
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Lokasi</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-5"><input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Cari nama atau keterangan lokasi..."></div>
    <div class="col-auto"><button class="btn btn-secondary"><i class="bi bi-search"></i> Cari</button>
        <a href="index.php" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>No</th><th>Nama Lokasi</th><th>Keterangan</th><th>Jenis</th><th>Total Unit</th><th style="width:120px">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= h($r['nama_lokasi']) ?></td>
            <td><?= h($r['keterangan']) ?></td>
            <td><?= (int)$r['jenis'] ?></td>
            <td><?= (int)$r['total_unit'] ?></td>
            <td>
                <a href="form.php?id=<?= (int)$r['id_lokasi'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <?= formHapus('hapus.php', $r['id_lokasi'], $r['nama_lokasi']) ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
