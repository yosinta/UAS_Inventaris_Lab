<?php
require_once __DIR__ . '/../includes/init.php';
$judul     = 'Data Peminjaman';
$menuAktif = 'peminjaman';

$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';

$where  = ['(pj.nama_peminjam LIKE :q1 OR pj.nim_nip LIKE :q2 OR m.keperluan LIKE :q3)'];
$params = [':q1' => "%$q%", ':q2' => "%$q%", ':q3' => "%$q%"];
if (in_array($status, ['Dipinjam', 'Dikembalikan'], true)) { $where[] = 'm.status = :status'; $params[':status'] = $status; }
if ($dari !== '')   { $where[] = 'm.tanggal_pinjam >= :dari';   $params[':dari'] = $dari; }
if ($sampai !== '') { $where[] = 'm.tanggal_pinjam <= :sampai'; $params[':sampai'] = $sampai; }

$st = $pdo->prepare(
    "SELECT m.*, pj.nama_peminjam, pj.nim_nip,
            (SELECT COALESCE(SUM(d.jumlah),0) FROM detail_peminjaman d WHERE d.id_peminjaman = m.id_peminjaman) AS total_unit,
            (SELECT COUNT(*) FROM detail_peminjaman d WHERE d.id_peminjaman = m.id_peminjaman) AS jenis,
            (m.status = 'Dipinjam' AND m.tanggal_kembali < CURDATE()) AS terlambat
     FROM peminjaman m JOIN peminjam pj ON pj.id_peminjam = m.id_peminjam
     WHERE " . implode(' AND ', $where) . "
     ORDER BY m.tanggal_pinjam DESC, m.id_peminjaman DESC"
);
$st->execute($params);
$rows = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Data Peminjaman</h3>
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Peminjaman Baru</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-3"><input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Cari peminjam / keperluan..."></div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <?php foreach (['Dipinjam', 'Dikembalikan'] as $s): ?>
                <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="dari" value="<?= h($dari) ?>" class="form-control" title="Dipinjam dari tanggal"></div>
    <div class="col-md-2"><input type="date" name="sampai" value="<?= h($sampai) ?>" class="form-control" title="Dipinjam sampai tanggal"></div>
    <div class="col-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="index.php" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr>
        <th>No</th><th>Peminjam</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Dikembalikan</th>
        <th>Item</th><th>Status</th><th style="width:170px">Aksi</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= h($r['nama_peminjam']) ?><div class="small text-muted"><?= h($r['nim_nip']) ?></div></td>
            <td><?= tglIndo($r['tanggal_pinjam']) ?></td>
            <td><?= tglIndo($r['tanggal_kembali']) ?></td>
            <td><?= tglIndo($r['tanggal_dikembalikan']) ?></td>
            <td><?= (int)$r['jenis'] ?> jenis / <?= (int)$r['total_unit'] ?> unit</td>
            <td><?= badgeStatus($r['status'], (bool)$r['terlambat']) ?></td>
            <td>
                <a href="detail.php?id=<?= (int)$r['id_peminjaman'] ?>" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                <a href="form.php?id=<?= (int)$r['id_peminjaman'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <?php if ($r['status'] === 'Dipinjam'): ?>
                    <form action="kembali.php" method="post" class="d-inline" onsubmit="return confirm('Tandai peminjaman ini sudah dikembalikan?');">
                        <input type="hidden" name="id" value="<?= (int)$r['id_peminjaman'] ?>">
                        <button class="btn btn-sm btn-outline-success" title="Kembalikan"><i class="bi bi-check2-circle"></i></button>
                    </form>
                <?php endif; ?>
                <?= formHapus('hapus.php', $r['id_peminjaman'], 'peminjaman ini') ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
