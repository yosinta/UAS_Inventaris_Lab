<?php
require_once __DIR__ . '/../includes/init.php';
$menuAktif = 'kategori';

$id    = (int)($_GET['id'] ?? 0);
$judul = $id ? 'Edit Kategori' : 'Tambah Kategori';
$data  = ['nama_kategori' => ''];
$error = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM kategori WHERE id_kategori = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) {
        setFlash('danger', 'Data tidak ditemukan.');
        redirect('kategori/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama_kategori'] = trim($_POST['nama_kategori'] ?? '');
    if ($data['nama_kategori'] === '') {
        $error = 'Nama kategori wajib diisi.';
    } else {
        try {
            if ($id) {
                $pdo->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?')
                    ->execute([$data['nama_kategori'], $id]);
            } else {
                $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)')
                    ->execute([$data['nama_kategori']]);
            }
            setFlash('success', 'Data kategori berhasil disimpan.');
            redirect('kategori/index.php');
        } catch (PDOException $e) {
            $error = $e->getCode() == '23000' ? 'Nama kategori sudah ada.' : 'Gagal menyimpan data.';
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
            <label class="form-label">Nama Kategori</label>
            <input type="text" name="nama_kategori" class="form-control" maxlength="50" value="<?= h($data['nama_kategori']) ?>" required>
        </div>
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </form>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
