<?php
require_once __DIR__ . '/../includes/init.php';
$menuAktif = 'peminjam';

$id    = (int)($_GET['id'] ?? 0);
$judul = $id ? 'Edit Peminjam' : 'Tambah Peminjam';
$data  = ['nim_nip' => '', 'nama_peminjam' => '', 'status_peminjam' => 'Mahasiswa', 'no_hp' => ''];
$error = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM peminjam WHERE id_peminjam = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) {
        setFlash('danger', 'Data tidak ditemukan.');
        redirect('peminjam/index.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nim_nip']         = trim($_POST['nim_nip'] ?? '');
    $data['nama_peminjam']   = trim($_POST['nama_peminjam'] ?? '');
    $data['status_peminjam'] = $_POST['status_peminjam'] ?? 'Mahasiswa';
    $data['no_hp']           = trim($_POST['no_hp'] ?? '');

    if ($data['nim_nip'] === '' || $data['nama_peminjam'] === '') {
        $error = 'NIM/NIP dan nama wajib diisi.';
    } elseif (!in_array($data['status_peminjam'], ['Mahasiswa', 'Dosen', 'Staf'], true)) {
        $error = 'Status peminjam tidak valid.';
    } else {
        try {
            $nilai = [$data['nim_nip'], $data['nama_peminjam'], $data['status_peminjam'], $data['no_hp']];
            if ($id) {
                $pdo->prepare('UPDATE peminjam SET nim_nip=?, nama_peminjam=?, status_peminjam=?, no_hp=? WHERE id_peminjam=?')
                    ->execute(array_merge($nilai, [$id]));
            } else {
                $pdo->prepare('INSERT INTO peminjam (nim_nip, nama_peminjam, status_peminjam, no_hp) VALUES (?,?,?,?)')
                    ->execute($nilai);
            }
            setFlash('success', 'Data peminjam berhasil disimpan.');
            redirect('peminjam/index.php');
        } catch (PDOException $e) {
            $error = $e->getCode() == '23000' ? 'NIM/NIP sudah terdaftar.' : 'Gagal menyimpan data.';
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
            <label class="form-label">NIM / NIP</label>
            <input type="text" name="nim_nip" class="form-control" maxlength="20" value="<?= h($data['nim_nip']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Nama Peminjam</label>
            <input type="text" name="nama_peminjam" class="form-control" maxlength="100" value="<?= h($data['nama_peminjam']) ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status_peminjam" class="form-select">
                <?php foreach (['Mahasiswa', 'Dosen', 'Staf'] as $s): ?>
                    <option value="<?= $s ?>" <?= $data['status_peminjam'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">No. HP</label>
            <input type="text" name="no_hp" class="form-control" maxlength="20" value="<?= h($data['no_hp']) ?>">
        </div>
        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </form>
</div></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
