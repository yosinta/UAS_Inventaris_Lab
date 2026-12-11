<?php
require_once __DIR__ . '/../includes/init.php';
$menuAktif = 'lokasi';

$id    = (int)($_GET['id'] ?? 0);
$judul = $id ? 'Edit Lokasi' : 'Tambah Lokasi';
$data  = ['nama_lokasi' => '', 'keterangan' => ''];
$error = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM lokasi WHERE id_lokasi = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) {
        setFlash('danger', 'Data tidak ditemukan.');
        redirect('lokasi/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama_lokasi'] = trim($_POST['nama_lokasi'] ?? '');
    $data['keterangan']  = trim($_POST['keterangan'] ?? '');
    if ($data['nama_lokasi'] === '') {
        $error = 'Nama lokasi wajib diisi.';
    } else {
        try {
            if ($id) {
                $pdo->prepare('UPDATE lokasi SET nama_lokasi = ?, keterangan = ? WHERE id_lokasi = ?')
                    ->execute([$data['nama_lokasi'], $data['keterangan'], $id]);
            } else {
                $pdo->prepare('INSERT INTO lokasi (nama_lokasi, keterangan) VALUES (?, ?)')
                    ->execute([$data['nama_lokasi'], $data['keterangan']]);
            }
            setFlash('success', 'Data lokasi berhasil disimpan.');
            redirect('lokasi/index.php');
        } catch (PDOException $e) {
            $error = $e->getCode() == '23000' ? 'Nama lokasi sudah ada.' : 'Gagal menyimpan data.';
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman"><h3 class="mb-0"><?= h($judul) ?></h3></div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<div class="card border-0 shadow-sm" style="max-width:600px"><div class="card-body">
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Nama Lokasi</label>
            <input type="text" name="nama_lokasi" class="form-control" maxlength="60" value="<?= h($data['nama_lokasi']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Keterangan</label>
            <input type="text" name="keterangan" class="form-control" maxlength="150" value="<?= h($data['keterangan']) ?>">
        </div>
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </form>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
