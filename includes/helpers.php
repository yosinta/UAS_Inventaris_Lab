<?php
/** Fungsi bantu yang dipakai di seluruh halaman. */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Escape output agar aman dari XSS
function h($teks)
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function redirect($path)
{
    header('Location: ' . BASE_URL . '/' . $path);
    exit;
}

// Pesan sekali tampil (flash message)
function setFlash($tipe, $pesan)
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampilFlash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . h($f['tipe']) . ' alert-dismissible fade show" role="alert">'
            . h($f['pesan'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

function tglIndo($tgl)
{
    return $tgl ? date('d-m-Y', strtotime($tgl)) : '-';
}

function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function badgeKondisi($kondisi)
{
    $warna = ['Baik' => 'success', 'Rusak Ringan' => 'warning text-dark', 'Rusak Berat' => 'danger'];
    return '<span class="badge bg-' . ($warna[$kondisi] ?? 'secondary') . '">' . h($kondisi) . '</span>';
}

function badgeStatus($status, $terlambat = false)
{
    if ($status === 'Dikembalikan') {
        return '<span class="badge bg-success">Dikembalikan</span>';
    }
    $html = '<span class="badge bg-primary">Dipinjam</span>';
    if ($terlambat) {
        $html .= ' <span class="badge bg-danger">Terlambat</span>';
    }
    return $html;
}

// Tombol hapus berbentuk form POST + konfirmasi
function formHapus($aksi, $id, $nama = 'data ini')
{
    return '<form action="' . h($aksi) . '" method="post" class="d-inline" '
        . 'onsubmit="return confirm(\'Yakin menghapus ' . h(addslashes($nama)) . '?\');">'
        . '<input type="hidden" name="id" value="' . (int)$id . '">'
        . '<button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>'
        . '</form>';
}

// Pesan galat standar untuk kegagalan hapus karena foreign key
function pesanGagalHapus(PDOException $e, $keterangan)
{
    if ($e->getCode() == '23000') {
        return 'Data tidak dapat dihapus karena masih dipakai oleh ' . $keterangan . '.';
    }
    return 'Gagal menghapus data.';
}
