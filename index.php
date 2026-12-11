<?php
require_once __DIR__ . '/includes/init.php';
$judul     = 'Dashboard';
$menuAktif = 'dashboard';

// Kartu ringkasan
$totalUnit    = $pdo->query("SELECT COALESCE(SUM(jumlah),0) FROM perangkat")->fetchColumn();
$jenisPerangkat = $pdo->query("SELECT COUNT(*) FROM perangkat")->fetchColumn();
$unitRusak    = $pdo->query("SELECT COALESCE(SUM(jumlah),0) FROM perangkat WHERE kondisi <> 'Baik'")->fetchColumn();
$pinjamAktif  = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'")->fetchColumn();
$terlambat    = $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tanggal_kembali < CURDATE()")->fetchColumn();

// Jumlah perangkat per kategori
$perKategori = $pdo->query(
    "SELECT k.nama_kategori, COALESCE(SUM(p.jumlah),0) AS total
     FROM kategori k LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY total DESC"
)->fetchAll();
$maks = max(1, (int)max(array_merge([0], array_column($perKategori, 'total'))));

// 5 perangkat paling sering dipinjam
$terlaris = $pdo->query(
    "SELECT p.nama_perangkat, COUNT(d.id_detail) AS kali
     FROM detail_peminjaman d JOIN perangkat p ON p.id_perangkat = d.id_perangkat
     GROUP BY p.id_perangkat, p.nama_perangkat
     ORDER BY kali DESC, p.nama_perangkat LIMIT 5"
)->fetchAll();

// Peminjaman yang sedang berlangsung
$berlangsung = $pdo->query(
    "SELECT m.id_peminjaman, pj.nama_peminjam, m.tanggal_pinjam, m.tanggal_kembali,
            (m.tanggal_kembali < CURDATE()) AS terlambat
     FROM peminjaman m JOIN peminjam pj ON pj.id_peminjam = m.id_peminjam
     WHERE m.status = 'Dipinjam' ORDER BY m.tanggal_kembali"
)->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman"><h3 class="mb-0">Dashboard</h3></div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Total Unit Perangkat</div><div class="angka"><?= (int)$totalUnit ?></div>
                <div class="small text-muted"><?= (int)$jenisPerangkat ?> jenis</div></div>
            <i class="bi bi-pc-display text-primary"></i></div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Unit Rusak</div><div class="angka"><?= (int)$unitRusak ?></div></div>
            <i class="bi bi-exclamation-triangle text-danger"></i></div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Peminjaman Berlangsung</div><div class="angka"><?= (int)$pinjamAktif ?></div></div>
            <i class="bi bi-box-arrow-right text-success"></i></div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-stat border-0 shadow-sm"><div class="card-body d-flex justify-content-between align-items-center">
            <div><div class="text-muted small">Peminjaman Terlambat</div><div class="angka"><?= (int)$terlambat ?></div></div>
            <i class="bi bi-clock-history text-warning"></i></div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Jumlah Perangkat per Kategori</div>
        <div class="card-body">
            <?php foreach ($perKategori as $r): ?>
                <div class="d-flex justify-content-between small"><span><?= h($r['nama_kategori']) ?></span><strong><?= (int)$r['total'] ?></strong></div>
                <div class="progress mb-2" style="height:8px"><div class="progress-bar" style="width:<?= round($r['total'] / $maks * 100) ?>%"></div></div>
            <?php endforeach; ?>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white fw-semibold">Perangkat Paling Sering Dipinjam</div>
        <ul class="list-group list-group-flush">
            <?php foreach ($terlaris as $i => $r): ?>
                <li class="list-group-item d-flex justify-content-between">
                    <span><?= $i + 1 ?>. <?= h($r['nama_perangkat']) ?></span>
                    <span class="badge bg-primary rounded-pill"><?= (int)$r['kali'] ?>x</span>
                </li>
            <?php endforeach; ?>
        </ul></div>

        <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Peminjaman Berlangsung</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>Peminjam</th><th>Batas Kembali</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($berlangsung as $r): ?>
                <tr>
                    <td><a href="<?= BASE_URL ?>/peminjaman/detail.php?id=<?= (int)$r['id_peminjaman'] ?>"><?= h($r['nama_peminjam']) ?></a></td>
                    <td><?= tglIndo($r['tanggal_kembali']) ?></td>
                    <td><?= $r['terlambat'] ? '<span class="badge bg-danger">Terlambat</span>' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$berlangsung): ?><tr><td colspan="3" class="text-center text-muted">Tidak ada peminjaman aktif.</td></tr><?php endif; ?>
            </tbody></table></div></div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
