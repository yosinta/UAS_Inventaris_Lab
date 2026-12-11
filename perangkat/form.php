<?php
require_once __DIR__ . '/../includes/init.php';
$menuAktif = 'perangkat';

$id    = (int)($_GET['id'] ?? 0);
$judul = $id ? 'Edit Perangkat' : 'Tambah Perangkat';
$data  = [
    'kode_perangkat' => '', 'nama_perangkat' => '', 'id_kategori' => '', 'id_lokasi' => '',
    'kondisi' => 'Baik', 'jumlah' => 1, 'tahun_pengadaan' => date('Y'),
];
$error = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM perangkat WHERE id_perangkat = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) {
        setFlash('danger', 'Data tidak ditemukan.');
        redirect('perangkat/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['kode_perangkat']  = trim($_POST['kode_perangkat'] ?? '');
    $data['nama_perangkat']  = trim($_POST['nama_perangkat'] ?? '');
    $data['id_kategori']     = (int)($_POST['id_kategori'] ?? 0);
    $data['id_lokasi']       = (int)($_POST['id_lokasi'] ?? 0);
    $data['kondisi']         = $_POST['kondisi'] ?? 'Baik';
    $data['jumlah']          = (int)($_POST['jumlah'] ?? 0);
    $data['tahun_pengadaan'] = (int)($_POST['tahun_pengadaan'] ?? 0);

    if ($data['kode_perangkat'] === '' || $data['nama_perangkat'] === '') {
        $error = 'Kode dan nama perangkat wajib diisi.';
    } elseif ($data['id_kategori'] <= 0 || $data['id_lokasi'] <= 0) {
        $error = 'Kategori dan lokasi wajib dipilih.';
    } elseif (!in_array($data['kondisi'], ['Baik', 'Rusak Ringan', 'Rusak Berat'], true)) {
        $error = 'Kondisi tidak valid.';
    } elseif ($data['jumlah'] < 1) {
        $error = 'Jumlah minimal 1.';
    } elseif ($data['tahun_pengadaan'] < 1990 || $data['tahun_pengadaan'] > (int)date('Y') + 1) {
        $error = 'Tahun pengadaan tidak valid.';
    } else {
        try {
            $nilai = [
                $data['kode_perangkat'], $data['nama_perangkat'], $data['id_kategori'],
                $data['id_lokasi'], $data['kondisi'], $data['jumlah'], $data['tahun_pengadaan'],
            ];
            if ($id) {
                $pdo->prepare('UPDATE perangkat SET kode_perangkat=?, nama_perangkat=?, id_kategori=?, id_lokasi=?,
                               kondisi=?, jumlah=?, tahun_pengadaan=? WHERE id_perangkat=?')
                    ->execute(array_merge($nilai, [$id]));
            } else {
                $pdo->prepare('INSERT INTO perangkat (kode_perangkat, nama_perangkat, id_kategori, id_lokasi,
                               kondisi, jumlah, tahun_pengadaan) VALUES (?,?,?,?,?,?,?)')
                    ->execute($nilai);
            }
            setFlash('success', 'Data perangkat berhasil disimpan.');
            redirect('perangkat/index.php');
        } catch (PDOException $e) {
            $error = $e->getCode() == '23000'
                ? 'Kode perangkat sudah dipakai atau kategori/lokasi tidak valid.'
                : 'Gagal menyimpan data.';
        }
    }
}

$listKategori = $pdo->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll();
$listLokasi   = $pdo->query('SELECT * FROM lokasi ORDER BY nama_lokasi')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman"><h3 class="mb-0"><?= h($judul) ?></h3></div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="card border-0 shadow-sm" style="max-width:700px"><div class="card-body">
    <form method="post">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Kode Perangkat</label>
                <input type="text" name="kode_perangkat" class="form-control" maxlength="20" value="<?= h($data['kode_perangkat']) ?>" required>
            </div>
            <div class="col-md-8">
                <label class="form-label">Nama Perangkat</label>
                <input type="text" name="nama_perangkat" class="form-control" maxlength="100" value="<?= h($data['nama_perangkat']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Kategori</label>
                <select name="id_kategori" class="form-select" required>
                    <option value="">-- Pilih kategori --</option>
                    <?php foreach ($listKategori as $k): ?>
                        <option value="<?= (int)$k['id_kategori'] ?>" <?= $data['id_kategori'] == $k['id_kategori'] ? 'selected' : '' ?>><?= h($k['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Lokasi</label>
                <select name="id_lokasi" class="form-select" required>
                    <option value="">-- Pilih lokasi --</option>
                    <?php foreach ($listLokasi as $l): ?>
                        <option value="<?= (int)$l['id_lokasi'] ?>" <?= $data['id_lokasi'] == $l['id_lokasi'] ? 'selected' : '' ?>><?= h($l['nama_lokasi']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Kondisi</label>
                <select name="kondisi" class="form-select">
                    <?php foreach (['Baik', 'Rusak Ringan', 'Rusak Berat'] as $s): ?>
                        <option value="<?= $s ?>" <?= $data['kondisi'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Jumlah (unit)</label>
                <input type="number" name="jumlah" min="1" class="form-control" value="<?= h($data['jumlah']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Tahun Pengadaan</label>
                <input type="number" name="tahun_pengadaan" min="1990" max="<?= (int)date('Y') + 1 ?>" class="form-control" value="<?= h($data['tahun_pengadaan']) ?>" required>
            </div>
        </div>
        <div class="mt-4">
            <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
            <a href="index.php" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
