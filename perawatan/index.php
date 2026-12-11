<?php
require_once __DIR__ . '/../includes/init.php';
$judul     = 'Riwayat Perawatan';
$menuAktif = 'perawatan';

$q         = trim($_GET['q'] ?? '');
$perangkat = (int)($_GET['perangkat'] ?? 0);
$dari      = $_GET['dari'] ?? '';
$sampai    = $_GET['sampai'] ?? '';

$where  = ['(p.nama_perangkat LIKE :q1 OR r.keterangan LIKE :q2 OR r.teknisi LIKE :q3)'];
$params = [':q1' => "%$q%", ':q2' => "%$q%", ':q3' => "%$q%"];
if ($perangkat > 0) { $where[] = 'r.id_perangkat = :pr'; $params[':pr'] = $perangkat; }
if ($dari !== '')   { $where[] = 'r.tanggal >= :dari';   $params[':dari'] = $dari; }
if ($sampai !== '') { $where[] = 'r.tanggal <= :sampai'; $params[':sampai'] = $sampai; }

$st = $pdo->prepare(
    "SELECT r.*, p.nama_perangkat, p.kode_perangkat
     FROM perawatan r JOIN perangkat p ON p.id_perangkat = r.id_perangkat
     WHERE " . implode(' AND ', $where) . "
     ORDER BY r.tanggal DESC, r.id_perawatan DESC"
);
$st->execute($params);
$rows  = $st->fetchAll();
$total = array_sum(array_column($rows, 'biaya'));

$listPerangkat = $pdo->query('SELECT id_perangkat, kode_perangkat, nama_perangkat FROM perangkat ORDER BY nama_perangkat')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Riwayat Perawatan</h3>
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Perawatan</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-3"><input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Cari perangkat / keterangan / teknisi..."></div>
    <div class="col-md-3">
        <select name="perangkat" class="form-select">
            <option value="0">Semua perangkat</option>
            <?php foreach ($listPerangkat as $p): ?>
                <option value="<?= (int)$p['id_perangkat'] ?>" <?= $perangkat == $p['id_perangkat'] ? 'selected' : '' ?>><?= h($p['kode_perangkat'] . ' - ' . $p['nama_perangkat']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><input type="date" name="dari" value="<?= h($dari) ?>" class="form-control" title="Dari tanggal"></div>
    <div class="col-md-2"><input type="date" name="sampai" value="<?= h($sampai) ?>" class="form-control" title="Sampai tanggal"></div>
    <div class="col-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="index.php" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>No</th><th>Tanggal</th><th>Perangkat</th><th>Keterangan</th><th>Teknisi</th><th class="text-end">Biaya</th><th style="width:120px">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= tglIndo($r['tanggal']) ?></td>
            <td><?= h($r['kode_perangkat'] . ' - ' . $r['nama_perangkat']) ?></td>
            <td><?= h($r['keterangan']) ?></td>
            <td><?= h($r['teknisi']) ?></td>
            <td class="text-end"><?= rupiah($r['biaya']) ?></td>
            <td>
                <a href="form.php?id=<?= (int)$r['id_perawatan'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <?= formHapus('hapus.php', $r['id_perawatan'], 'catatan perawatan ini') ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
    <?php if ($rows): ?>
    <tfoot class="table-light"><tr><th colspan="5" class="text-end">Total Biaya</th><th class="text-end"><?= rupiah($total) ?></th><th></th></tr></tfoot>
    <?php endif; ?>
</table></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
