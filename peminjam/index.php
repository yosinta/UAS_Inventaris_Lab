<?php
require_once __DIR__ . '/../includes/init.php';
$judul     = 'Data Peminjam';
$menuAktif = 'peminjam';

$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$where  = ['(nama_peminjam LIKE :q1 OR nim_nip LIKE :q2)'];
$params = [':q1' => "%$q%", ':q2' => "%$q%"];
if (in_array($status, ['Mahasiswa', 'Dosen', 'Staf'], true)) {
    $where[]           = 'status_peminjam = :status';
    $params[':status'] = $status;
}
$st = $pdo->prepare('SELECT * FROM peminjam WHERE ' . implode(' AND ', $where) . ' ORDER BY nama_peminjam');
$st->execute($params);
$rows = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Data Peminjam</h3>
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Peminjam</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-5"><input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Cari nama atau NIM/NIP..."></div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <?php foreach (['Mahasiswa', 'Dosen', 'Staf'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="index.php" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>No</th><th>NIM/NIP</th><th>Nama</th><th>Status</th><th>No. HP</th><th style="width:120px">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= h($r['nim_nip']) ?></td>
            <td><?= h($r['nama_peminjam']) ?></td>
            <td><?= h($r['status_peminjam']) ?></td>
            <td><?= h($r['no_hp']) ?></td>
            <td>
                <a href="form.php?id=<?= (int)$r['id_peminjam'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <?= formHapus('hapus.php', $r['id_peminjam'], $r['nama_peminjam']) ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
