<?php
require_once __DIR__ . '/../includes/init.php';
$judul     = 'Data Perangkat';
$menuAktif = 'perangkat';

$q        = trim($_GET['q'] ?? '');
$kategori = (int)($_GET['kategori'] ?? 0);
$lokasi   = (int)($_GET['lokasi'] ?? 0);
$kondisi  = $_GET['kondisi'] ?? '';

$where  = ['(p.nama_perangkat LIKE :q1 OR p.kode_perangkat LIKE :q2)'];
$params = [':q1' => "%$q%", ':q2' => "%$q%"];
if ($kategori > 0) { $where[] = 'p.id_kategori = :kat'; $params[':kat'] = $kategori; }
if ($lokasi > 0)   { $where[] = 'p.id_lokasi = :lok';   $params[':lok'] = $lokasi; }
if (in_array($kondisi, ['Baik', 'Rusak Ringan', 'Rusak Berat'], true)) {
    $where[] = 'p.kondisi = :kondisi';
    $params[':kondisi'] = $kondisi;
}

// "tersedia" = jumlah total dikurangi unit yang sedang dipinjam
$sql = "SELECT p.*, k.nama_kategori, l.nama_lokasi,
               p.jumlah - COALESCE((SELECT SUM(d.jumlah)
                                    FROM detail_peminjaman d
                                    JOIN peminjaman m ON m.id_peminjaman = d.id_peminjaman
                                    WHERE d.id_perangkat = p.id_perangkat AND m.status = 'Dipinjam'), 0) AS tersedia
        FROM perangkat p
        JOIN kategori k ON k.id_kategori = p.id_kategori
        JOIN lokasi   l ON l.id_lokasi   = p.id_lokasi
        WHERE " . implode(' AND ', $where) . "
        ORDER BY p.kode_perangkat";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$listKategori = $pdo->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll();
$listLokasi   = $pdo->query('SELECT * FROM lokasi ORDER BY nama_lokasi')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman">
    <h3 class="mb-0">Data Perangkat</h3>
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Perangkat</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-3"><input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Cari kode / nama..."></div>
    <div class="col-md-2">
        <select name="kategori" class="form-select">
            <option value="0">Semua kategori</option>
            <?php foreach ($listKategori as $k): ?>
                <option value="<?= (int)$k['id_kategori'] ?>" <?= $kategori == $k['id_kategori'] ? 'selected' : '' ?>><?= h($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select name="lokasi" class="form-select">
            <option value="0">Semua lokasi</option>
            <?php foreach ($listLokasi as $l): ?>
                <option value="<?= (int)$l['id_lokasi'] ?>" <?= $lokasi == $l['id_lokasi'] ? 'selected' : '' ?>><?= h($l['nama_lokasi']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="kondisi" class="form-select">
            <option value="">Semua kondisi</option>
            <?php foreach (['Baik', 'Rusak Ringan', 'Rusak Berat'] as $s): ?>
                <option value="<?= $s ?>" <?= $kondisi === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-secondary"><i class="bi bi-funnel"></i> Filter</button>
        <a href="index.php" class="btn btn-outline-secondary">Reset</a></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive">
<table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr>
        <th>No</th><th>Kode</th><th>Nama Perangkat</th><th>Kategori</th><th>Lokasi</th>
        <th>Kondisi</th><th>Jumlah</th><th>Tersedia</th><th>Tahun</th><th style="width:120px">Aksi</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= h($r['kode_perangkat']) ?></td>
            <td><?= h($r['nama_perangkat']) ?></td>
            <td><?= h($r['nama_kategori']) ?></td>
            <td><?= h($r['nama_lokasi']) ?></td>
            <td><?= badgeKondisi($r['kondisi']) ?></td>
            <td><?= (int)$r['jumlah'] ?></td>
            <td><?= (int)$r['tersedia'] ?></td>
            <td><?= h($r['tahun_pengadaan']) ?></td>
            <td>
                <a href="form.php?id=<?= (int)$r['id_perangkat'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                <?= formHapus('hapus.php', $r['id_perangkat'], $r['nama_perangkat']) ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
    </tbody>
</table></div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
