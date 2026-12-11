<?php
require_once __DIR__ . '/../includes/init.php';
$judul     = 'Detail Peminjaman';
$menuAktif = 'peminjaman';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare(
    "SELECT m.*, pj.nama_peminjam, pj.nim_nip, pj.status_peminjam, pj.no_hp,
            (m.status = 'Dipinjam' AND m.tanggal_kembali < CURDATE()) AS terlambat
     FROM peminjaman m JOIN peminjam pj ON pj.id_peminjam = m.id_peminjam
     WHERE m.id_peminjaman = ?"
);
$st->execute([$id]);
$m = $st->fetch();
if (!$m) {
    setFlash('danger', 'Data peminjaman tidak ditemukan.');
    redirect('peminjaman/index.php');
}

$st = $pdo->prepare(
    "SELECT d.jumlah, p.kode_perangkat, p.nama_perangkat, k.nama_kategori
     FROM detail_peminjaman d
     JOIN perangkat p ON p.id_perangkat = d.id_perangkat
     JOIN kategori  k ON k.id_kategori  = p.id_kategori
     WHERE d.id_peminjaman = ?
     ORDER BY p.nama_perangkat"
);
$st->execute([$id]);
$items = $st->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Detail Peminjaman #<?= (int)$m['id_peminjaman'] ?></h3>
    <div>
        <a href="index.php" class="btn btn-outline-secondary">Kembali</a>
        <a href="form.php?id=<?= (int)$m['id_peminjaman'] ?>" class="btn btn-primary"><i class="bi bi-pencil"></i> Edit</a>
        <?php if ($m['status'] === 'Dipinjam'): ?>
            <form action="kembali.php" method="post" class="d-inline" onsubmit="return confirm('Tandai peminjaman ini sudah dikembalikan?');">
                <input type="hidden" name="id" value="<?= (int)$m['id_peminjaman'] ?>">
                <button class="btn btn-success"><i class="bi bi-check2-circle"></i> Tandai Dikembalikan</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <dl class="row mb-0">
                <dt class="col-5">Peminjam</dt><dd class="col-7"><?= h($m['nama_peminjam']) ?></dd>
                <dt class="col-5">NIM/NIP</dt><dd class="col-7"><?= h($m['nim_nip']) ?> (<?= h($m['status_peminjam']) ?>)</dd>
                <dt class="col-5">No. HP</dt><dd class="col-7"><?= h($m['no_hp']) ?: '-' ?></dd>
                <dt class="col-5">Keperluan</dt><dd class="col-7"><?= h($m['keperluan']) ?: '-' ?></dd>
                <dt class="col-5">Tgl Pinjam</dt><dd class="col-7"><?= tglIndo($m['tanggal_pinjam']) ?></dd>
                <dt class="col-5">Batas Kembali</dt><dd class="col-7"><?= tglIndo($m['tanggal_kembali']) ?></dd>
                <dt class="col-5">Dikembalikan</dt><dd class="col-7"><?= tglIndo($m['tanggal_dikembalikan']) ?></dd>
                <dt class="col-5">Status</dt><dd class="col-7 mb-0"><?= badgeStatus($m['status'], (bool)$m['terlambat']) ?></dd>
            </dl>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Perangkat yang Dipinjam</div>
        <div class="table-responsive"><table class="table mb-0">
            <thead class="table-light"><tr><th>No</th><th>Kode</th><th>Perangkat</th><th>Kategori</th><th>Jumlah</th></tr></thead>
            <tbody>
            <?php foreach ($items as $i => $r): ?>
                <tr><td><?= $i + 1 ?></td><td><?= h($r['kode_perangkat']) ?></td><td><?= h($r['nama_perangkat']) ?></td>
                    <td><?= h($r['nama_kategori']) ?></td><td><?= (int)$r['jumlah'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot class="table-light"><tr><th colspan="4" class="text-end">Total Unit</th><th><?= array_sum(array_column($items, 'jumlah')) ?></th></tr></tfoot>
        </table></div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
