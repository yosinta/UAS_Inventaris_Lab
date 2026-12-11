<?php
require_once __DIR__ . '/includes/init.php';
$judul     = 'Laporan';
$menuAktif = 'laporan';

// 1. Total perangkat
$ringkas = $pdo->query("SELECT COALESCE(SUM(jumlah),0) AS total_unit, COUNT(*) AS jenis FROM perangkat")->fetch();

// 2. Perangkat rusak
$rusak = $pdo->query(
    "SELECT p.kode_perangkat, p.nama_perangkat, k.nama_kategori, l.nama_lokasi, p.kondisi, p.jumlah
     FROM perangkat p
     JOIN kategori k ON k.id_kategori = p.id_kategori
     JOIN lokasi   l ON l.id_lokasi   = p.id_lokasi
     WHERE p.kondisi IN ('Rusak Ringan','Rusak Berat')
     ORDER BY p.kondisi DESC, p.nama_perangkat"
)->fetchAll();

// 3. Jumlah per kategori
$perKategori = $pdo->query(
    "SELECT k.nama_kategori, COUNT(p.id_perangkat) AS jenis, COALESCE(SUM(p.jumlah),0) AS total_unit
     FROM kategori k LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY total_unit DESC, k.nama_kategori"
)->fetchAll();

// 4. Peminjaman berlangsung
$berlangsung = $pdo->query(
    "SELECT m.id_peminjaman, pj.nama_peminjam, m.tanggal_pinjam, m.tanggal_kembali,
            (m.tanggal_kembali < CURDATE()) AS terlambat,
            GROUP_CONCAT(CONCAT(p.nama_perangkat, ' (', d.jumlah, ')') ORDER BY p.nama_perangkat SEPARATOR ', ') AS item
     FROM peminjaman m
     JOIN peminjam pj         ON pj.id_peminjam  = m.id_peminjam
     JOIN detail_peminjaman d ON d.id_peminjaman = m.id_peminjaman
     JOIN perangkat p         ON p.id_perangkat  = d.id_perangkat
     WHERE m.status = 'Dipinjam'
     GROUP BY m.id_peminjaman, pj.nama_peminjam, m.tanggal_pinjam, m.tanggal_kembali
     ORDER BY m.tanggal_kembali"
)->fetchAll();

// 5. Paling sering dipinjam
$terlaris = $pdo->query(
    "SELECT p.nama_perangkat, COUNT(d.id_detail) AS kali, SUM(d.jumlah) AS total_unit
     FROM detail_peminjaman d JOIN perangkat p ON p.id_perangkat = d.id_perangkat
     GROUP BY p.id_perangkat, p.nama_perangkat
     ORDER BY kali DESC, total_unit DESC, p.nama_perangkat
     LIMIT 5"
)->fetchAll();

// 6. Riwayat perawatan (bisa difilter per perangkat)
$fPerangkat = (int)($_GET['perangkat'] ?? 0);
$sql = "SELECT p.nama_perangkat, r.tanggal, r.keterangan, r.teknisi, r.biaya
        FROM perawatan r JOIN perangkat p ON p.id_perangkat = r.id_perangkat";
$par = [];
if ($fPerangkat > 0) {
    $sql .= ' WHERE r.id_perangkat = :id';
    $par[':id'] = $fPerangkat;
}
$sql .= ' ORDER BY r.tanggal DESC';
$st = $pdo->prepare($sql);
$st->execute($par);
$perawatan = $st->fetchAll();
$listPerangkat = $pdo->query('SELECT id_perangkat, nama_perangkat FROM perangkat ORDER BY nama_perangkat')->fetchAll();

// 7. Rekap peminjaman per bulan
$perBulan = $pdo->query(
    "SELECT DATE_FORMAT(m.tanggal_pinjam, '%Y-%m') AS bulan,
            COUNT(DISTINCT m.id_peminjaman) AS transaksi, SUM(d.jumlah) AS total_unit
     FROM peminjaman m JOIN detail_peminjaman d ON d.id_peminjaman = m.id_peminjaman
     GROUP BY DATE_FORMAT(m.tanggal_pinjam, '%Y-%m')
     ORDER BY bulan DESC"
)->fetchAll();

$namaBulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

require_once __DIR__ . '/includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Laporan &amp; Rekapitulasi</h3>
    <button class="btn btn-outline-secondary no-print" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
</div>
<p class="text-muted">Tanggal cetak: <?= date('d-m-Y') ?></p>

<div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
        <div class="text-muted">Total unit perangkat milik laboratorium</div>
        <div class="fs-2 fw-bold"><?= (int)$ringkas['total_unit'] ?> unit</div>
        <div class="small text-muted"><?= (int)$ringkas['jenis'] ?> jenis perangkat</div>
    </div></div></div>
    <div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body">
        <div class="text-muted">Perangkat paling sering dipinjam</div>
        <div class="fs-4 fw-bold"><?= h($terlaris[0]['nama_perangkat'] ?? '-') ?></div>
        <div class="small text-muted"><?= (int)($terlaris[0]['kali'] ?? 0) ?> kali peminjaman</div>
    </div></div></div>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white fw-semibold">Daftar Perangkat yang Mengalami Kerusakan</div>
<div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="table-light"><tr><th>Kode</th><th>Perangkat</th><th>Kategori</th><th>Lokasi</th><th>Kondisi</th><th>Jumlah</th></tr></thead>
    <tbody>
    <?php foreach ($rusak as $r): ?>
        <tr><td><?= h($r['kode_perangkat']) ?></td><td><?= h($r['nama_perangkat']) ?></td><td><?= h($r['nama_kategori']) ?></td>
            <td><?= h($r['nama_lokasi']) ?></td><td><?= badgeKondisi($r['kondisi']) ?></td><td><?= (int)$r['jumlah'] ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rusak): ?><tr><td colspan="6" class="text-center text-muted">Tidak ada perangkat rusak.</td></tr><?php endif; ?>
    </tbody></table></div></div>

<div class="row g-3 mb-3">
    <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">Jumlah Perangkat Berdasarkan Kategori</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead class="table-light"><tr><th>Kategori</th><th>Jenis</th><th>Total Unit</th></tr></thead>
        <tbody>
        <?php foreach ($perKategori as $r): ?>
            <tr><td><?= h($r['nama_kategori']) ?></td><td><?= (int)$r['jenis'] ?></td><td><?= (int)$r['total_unit'] ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-white fw-semibold">5 Perangkat Paling Sering Dipinjam</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead class="table-light"><tr><th>No</th><th>Perangkat</th><th>Kali Dipinjam</th><th>Total Unit</th></tr></thead>
        <tbody>
        <?php foreach ($terlaris as $i => $r): ?>
            <tr><td><?= $i + 1 ?></td><td><?= h($r['nama_perangkat']) ?></td><td><?= (int)$r['kali'] ?></td><td><?= (int)$r['total_unit'] ?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div></div></div>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white fw-semibold">Peminjaman yang Masih Berlangsung</div>
<div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="table-light"><tr><th>Peminjam</th><th>Tgl Pinjam</th><th>Batas Kembali</th><th>Perangkat</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($berlangsung as $r): ?>
        <tr><td><?= h($r['nama_peminjam']) ?></td><td><?= tglIndo($r['tanggal_pinjam']) ?></td><td><?= tglIndo($r['tanggal_kembali']) ?></td>
            <td><?= h($r['item']) ?></td><td><?= badgeStatus('Dipinjam', (bool)$r['terlambat']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$berlangsung): ?><tr><td colspan="5" class="text-center text-muted">Tidak ada peminjaman aktif.</td></tr><?php endif; ?>
    </tbody></table></div></div>

<div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white fw-semibold">Rekap Peminjaman per Bulan</div>
<div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="table-light"><tr><th>Bulan</th><th>Jumlah Transaksi</th><th>Total Unit Dipinjam</th></tr></thead>
    <tbody>
    <?php foreach ($perBulan as $r): ?>
        <tr><td><?= h($namaBulan[(int)substr($r['bulan'], 5, 2)] . ' ' . substr($r['bulan'], 0, 4)) ?></td><td><?= (int)$r['transaksi'] ?></td><td><?= (int)$r['total_unit'] ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div></div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-semibold">Riwayat Perawatan Perangkat</span>
        <form method="get" class="d-flex gap-2 no-print">
            <select name="perangkat" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">Semua perangkat</option>
                <?php foreach ($listPerangkat as $p): ?>
                    <option value="<?= (int)$p['id_perangkat'] ?>" <?= $fPerangkat == $p['id_perangkat'] ? 'selected' : '' ?>><?= h($p['nama_perangkat']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-sm mb-0">
        <thead class="table-light"><tr><th>Tanggal</th><th>Perangkat</th><th>Keterangan</th><th>Teknisi</th><th class="text-end">Biaya</th></tr></thead>
        <tbody>
        <?php foreach ($perawatan as $r): ?>
            <tr><td><?= tglIndo($r['tanggal']) ?></td><td><?= h($r['nama_perangkat']) ?></td><td><?= h($r['keterangan']) ?></td>
                <td><?= h($r['teknisi']) ?></td><td class="text-end"><?= rupiah($r['biaya']) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$perawatan): ?><tr><td colspan="5" class="text-center text-muted">Belum ada riwayat perawatan.</td></tr><?php endif; ?>
        </tbody>
        <tfoot class="table-light"><tr><th colspan="4" class="text-end">Total Biaya</th><th class="text-end"><?= rupiah(array_sum(array_column($perawatan, 'biaya'))) ?></th></tr></tfoot>
    </table></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
