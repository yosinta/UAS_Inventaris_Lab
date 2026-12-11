<?php
require_once __DIR__ . '/../includes/init.php';
$menuAktif = 'perawatan';

$id    = (int)($_GET['id'] ?? 0);
$judul = $id ? 'Edit Perawatan' : 'Tambah Perawatan';
$data  = ['id_perangkat' => '', 'tanggal' => date('Y-m-d'), 'keterangan' => '', 'teknisi' => '', 'biaya' => 0];
$error = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM perawatan WHERE id_perawatan = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) {
        setFlash('danger', 'Data tidak ditemukan.');
        redirect('perawatan/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['id_perangkat'] = (int)($_POST['id_perangkat'] ?? 0);
    $data['tanggal']      = $_POST['tanggal'] ?? '';
    $data['keterangan']   = trim($_POST['keterangan'] ?? '');
    $data['teknisi']      = trim($_POST['teknisi'] ?? '');
    $data['biaya']        = (float)($_POST['biaya'] ?? 0);

    if ($data['id_perangkat'] <= 0 || $data['tanggal'] === '' || $data['keterangan'] === '') {
        $error = 'Perangkat, tanggal, dan keterangan wajib diisi.';
    } elseif ($data['biaya'] < 0) {
        $error = 'Biaya tidak boleh negatif.';
    } else {
        try {
            $nilai = [$data['id_perangkat'], $data['tanggal'], $data['keterangan'], $data['teknisi'], $data['biaya']];
            if ($id) {
                $pdo->prepare('UPDATE perawatan SET id_perangkat=?, tanggal=?, keterangan=?, teknisi=?, biaya=? WHERE id_perawatan=?')
                    ->execute(array_merge($nilai, [$id]));
            } else {
                $pdo->prepare('INSERT INTO perawatan (id_perangkat, tanggal, keterangan, teknisi, biaya) VALUES (?,?,?,?,?)')
                    ->execute($nilai);
            }
            setFlash('success', 'Data perawatan berhasil disimpan.');
            redirect('perawatan/index.php');
        } catch (PDOException $e) {
            $error = 'Gagal menyimpan data. Periksa kembali isian Anda.';
        }
    }
}

$listPerangkat = $pdo->query('SELECT id_perangkat, kode_perangkat, nama_perangkat FROM perangkat ORDER BY nama_perangkat')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman"><h3 class="mb-0"><?= h($judul) ?></h3></div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="card border-0 shadow-sm" style="max-width:650px"><div class="card-body">
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Perangkat</label>
            <select name="id_perangkat" class="form-select" required>
                <option value="">-- Pilih perangkat --</option>
                <?php foreach ($listPerangkat as $p): ?>
                    <option value="<?= (int)$p['id_perangkat'] ?>" <?= $data['id_perangkat'] == $p['id_perangkat'] ? 'selected' : '' ?>><?= h($p['kode_perangkat'] . ' - ' . $p['nama_perangkat']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label">Tanggal</label>
                <input type="date" name="tanggal" class="form-control" value="<?= h($data['tanggal']) ?>" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Biaya (Rp)</label>
                <input type="number" name="biaya" min="0" step="1000" class="form-control" value="<?= h((int)$data['biaya']) ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Keterangan Perawatan</label>
            <textarea name="keterangan" rows="3" maxlength="200" class="form-control" required><?= h($data['keterangan']) ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Teknisi</label>
            <input type="text" name="teknisi" maxlength="60" class="form-control" value="<?= h($data['teknisi']) ?>">
        </div>
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </form>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
