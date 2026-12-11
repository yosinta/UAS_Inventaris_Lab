<?php
require_once __DIR__ . '/../includes/init.php';
$menuAktif = 'peminjaman';

$id    = (int)($_GET['id'] ?? 0);
$judul = $id ? 'Edit Peminjaman' : 'Peminjaman Baru';
$data  = [
    'id_peminjam' => '', 'tanggal_pinjam' => date('Y-m-d'),
    'tanggal_kembali' => date('Y-m-d', strtotime('+3 days')),
    'tanggal_dikembalikan' => '', 'keperluan' => '', 'status' => 'Dipinjam',
];
$itemRows = [];   // daftar [id_perangkat, jumlah] yang tampil di form
$error    = '';

if ($id) {
    $st = $pdo->prepare('SELECT * FROM peminjaman WHERE id_peminjaman = ?');
    $st->execute([$id]);
    $data = $st->fetch();
    if (!$data) {
        setFlash('danger', 'Data tidak ditemukan.');
        redirect('peminjaman/index.php');
    }
    $st = $pdo->prepare('SELECT id_perangkat, jumlah FROM detail_peminjaman WHERE id_peminjaman = ?');
    $st->execute([$id]);
    $itemRows = $st->fetchAll();
}

// Stok tersedia tiap perangkat (tidak menghitung peminjaman yang sedang diedit)
$st = $pdo->prepare(
    "SELECT p.id_perangkat, p.kode_perangkat, p.nama_perangkat,
            p.jumlah - COALESCE((SELECT SUM(d.jumlah)
                                 FROM detail_peminjaman d
                                 JOIN peminjaman m ON m.id_peminjaman = d.id_peminjaman
                                 WHERE d.id_perangkat = p.id_perangkat
                                   AND m.status = 'Dipinjam'
                                   AND m.id_peminjaman <> :ex), 0) AS tersedia
     FROM perangkat p
     WHERE p.kondisi <> 'Rusak Berat'
     ORDER BY p.nama_perangkat"
);
$st->execute([':ex' => $id]);
$listPerangkat = $st->fetchAll();
$stok = array_column($listPerangkat, 'tersedia', 'id_perangkat');
$nama = array_column($listPerangkat, 'nama_perangkat', 'id_perangkat');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['id_peminjam']          = (int)($_POST['id_peminjam'] ?? 0);
    $data['tanggal_pinjam']       = $_POST['tanggal_pinjam'] ?? '';
    $data['tanggal_kembali']      = $_POST['tanggal_kembali'] ?? '';
    $data['keperluan']            = trim($_POST['keperluan'] ?? '');
    $data['status']               = $_POST['status'] ?? 'Dipinjam';
    $data['tanggal_dikembalikan'] = $_POST['tanggal_dikembalikan'] ?? '';

    // Kumpulkan item; perangkat yang sama digabung
    $items = [];
    foreach (($_POST['id_perangkat'] ?? []) as $i => $pid) {
        $pid = (int)$pid;
        $jml = (int)($_POST['jumlah'][$i] ?? 0);
        if ($pid > 0 && $jml > 0) {
            $items[$pid] = ($items[$pid] ?? 0) + $jml;
        }
    }
    $itemRows = [];
    foreach ($items as $pid => $jml) {
        $itemRows[] = ['id_perangkat' => $pid, 'jumlah' => $jml];
    }

    if ($data['id_peminjam'] <= 0 || $data['tanggal_pinjam'] === '' || $data['tanggal_kembali'] === '') {
        $error = 'Peminjam, tanggal pinjam, dan batas kembali wajib diisi.';
    } elseif ($data['tanggal_kembali'] < $data['tanggal_pinjam']) {
        $error = 'Batas kembali tidak boleh lebih awal dari tanggal pinjam.';
    } elseif (!in_array($data['status'], ['Dipinjam', 'Dikembalikan'], true)) {
        $error = 'Status tidak valid.';
    } elseif (!$items) {
        $error = 'Minimal satu perangkat harus dipilih.';
    } elseif ($data['status'] === 'Dipinjam') {
        // Validasi stok hanya untuk peminjaman yang masih berlangsung
        foreach ($items as $pid => $jml) {
            if (!isset($stok[$pid])) {
                $error = 'Ada perangkat yang tidak dapat dipinjam.';
                break;
            }
            if ($jml > $stok[$pid]) {
                $error = 'Stok ' . $nama[$pid] . ' tidak cukup (tersedia ' . $stok[$pid] . ' unit).';
                break;
            }
        }
    }

    if ($error === '') {
        // Status Dikembalikan butuh tanggal aktual; status Dipinjam tidak
        if ($data['status'] === 'Dikembalikan') {
            $tglBalik = $data['tanggal_dikembalikan'] !== '' ? $data['tanggal_dikembalikan'] : date('Y-m-d');
        } else {
            $tglBalik = null;
        }
        try {
            $pdo->beginTransaction();
            $nilai = [$data['id_peminjam'], $data['tanggal_pinjam'], $data['tanggal_kembali'],
                      $tglBalik, $data['keperluan'], $data['status']];
            if ($id) {
                $pdo->prepare('UPDATE peminjaman SET id_peminjam=?, tanggal_pinjam=?, tanggal_kembali=?,
                               tanggal_dikembalikan=?, keperluan=?, status=? WHERE id_peminjaman=?')
                    ->execute(array_merge($nilai, [$id]));
                $pdo->prepare('DELETE FROM detail_peminjaman WHERE id_peminjaman = ?')->execute([$id]);
            } else {
                $pdo->prepare('INSERT INTO peminjaman (id_peminjam, tanggal_pinjam, tanggal_kembali,
                               tanggal_dikembalikan, keperluan, status) VALUES (?,?,?,?,?,?)')
                    ->execute($nilai);
                $id = (int)$pdo->lastInsertId();
            }
            $ins = $pdo->prepare('INSERT INTO detail_peminjaman (id_peminjaman, id_perangkat, jumlah) VALUES (?,?,?)');
            foreach ($items as $pid => $jml) {
                $ins->execute([$id, $pid, $jml]);
            }
            $pdo->commit();
            setFlash('success', 'Data peminjaman berhasil disimpan.');
            redirect('peminjaman/detail.php?id=' . $id);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Gagal menyimpan data. Periksa kembali isian Anda.';
        }
    }
}

$listPeminjam = $pdo->query('SELECT id_peminjam, nim_nip, nama_peminjam FROM peminjam ORDER BY nama_peminjam')->fetchAll();

// Data untuk JavaScript (baris perangkat dinamis)
$opsiJs = [];
foreach ($listPerangkat as $p) {
    $opsiJs[] = [
        'id'    => (int)$p['id_perangkat'],
        'label' => $p['kode_perangkat'] . ' - ' . $p['nama_perangkat'] . ' (tersedia ' . (int)$p['tersedia'] . ')',
    ];
}
$flagJson = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

require_once __DIR__ . '/../includes/header.php';
?>
<div class="judul-halaman"><h3 class="mb-0"><?= h($judul) ?></h3></div>
<?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
<form method="post">
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Peminjam</label>
            <select name="id_peminjam" class="form-select" required>
                <option value="">-- Pilih peminjam --</option>
                <?php foreach ($listPeminjam as $p): ?>
                    <option value="<?= (int)$p['id_peminjam'] ?>" <?= $data['id_peminjam'] == $p['id_peminjam'] ? 'selected' : '' ?>><?= h($p['nama_peminjam'] . ' (' . $p['nim_nip'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label">Keperluan</label>
            <input type="text" name="keperluan" maxlength="150" class="form-control" value="<?= h($data['keperluan']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Tanggal Pinjam</label>
            <input type="date" name="tanggal_pinjam" class="form-control" value="<?= h($data['tanggal_pinjam']) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Batas Kembali</label>
            <input type="date" name="tanggal_kembali" class="form-control" value="<?= h($data['tanggal_kembali']) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <?php foreach (['Dipinjam', 'Dikembalikan'] as $s): ?>
                    <option value="<?= $s ?>" <?= $data['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Tanggal Dikembalikan</label>
            <input type="date" name="tanggal_dikembalikan" class="form-control" value="<?= h($data['tanggal_dikembalikan']) ?>">
            <div class="form-text">Isi jika status Dikembalikan.</div>
        </div>
    </div>
</div></div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">Perangkat yang Dipinjam</div>
    <div class="card-body">
        <table class="table align-middle">
            <thead><tr><th>Perangkat</th><th style="width:140px">Jumlah</th><th style="width:60px"></th></tr></thead>
            <tbody id="barisItem"></tbody>
        </table>
        <button type="button" id="tambahBaris" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg"></i> Tambah perangkat</button>
        <div class="form-text mt-2">Perangkat dengan kondisi Rusak Berat tidak ditampilkan karena tidak dapat dipinjam.</div>
    </div>
</div>
<button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
<a href="index.php" class="btn btn-outline-secondary">Batal</a>
</form>

<script>
const opsi = <?= json_encode($opsiJs, $flagJson) ?>;
const awal = <?= json_encode($itemRows, $flagJson) ?>;
const wadah = document.getElementById('barisItem');

function tambahBaris(idPerangkat, jumlah) {
    const tr = document.createElement('tr');

    const tdSelect = document.createElement('td');
    const sel = document.createElement('select');
    sel.name = 'id_perangkat[]';
    sel.className = 'form-select';
    const kosong = document.createElement('option');
    kosong.value = '';
    kosong.textContent = '-- Pilih perangkat --';
    sel.appendChild(kosong);
    opsi.forEach(function (o) {
        const op = document.createElement('option');
        op.value = o.id;
        op.textContent = o.label;
        if (String(o.id) === String(idPerangkat)) op.selected = true;
        sel.appendChild(op);
    });
    tdSelect.appendChild(sel);

    const tdJml = document.createElement('td');
    const inp = document.createElement('input');
    inp.type = 'number';
    inp.name = 'jumlah[]';
    inp.min = 1;
    inp.className = 'form-control';
    inp.value = jumlah || 1;
    tdJml.appendChild(inp);

    const tdHapus = document.createElement('td');
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-sm btn-outline-danger';
    btn.innerHTML = '<i class="bi bi-x-lg"></i>';
    btn.onclick = function () { tr.remove(); };
    tdHapus.appendChild(btn);

    tr.append(tdSelect, tdJml, tdHapus);
    wadah.appendChild(tr);
}

document.getElementById('tambahBaris').onclick = function () { tambahBaris('', 1); };
if (awal.length) {
    awal.forEach(function (r) { tambahBaris(r.id_perangkat, r.jumlah); });
} else {
    tambahBaris('', 1);
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
