<?php
// Variabel yang diset halaman: $judul, $menuAktif
$judul     = $judul     ?? 'Inventaris Lab';
$menuAktif = $menuAktif ?? '';

$menu = [
    'dashboard'  => ['index.php',            'bi-speedometer2', 'Dashboard'],
    'perangkat'  => ['perangkat/index.php',  'bi-pc-display',   'Perangkat'],
    'kategori'   => ['kategori/index.php',   'bi-tags',         'Kategori'],
    'lokasi'     => ['lokasi/index.php',     'bi-geo-alt',      'Lokasi'],
    'peminjam'   => ['peminjam/index.php',   'bi-people',       'Peminjam'],
    'peminjaman' => ['peminjaman/index.php', 'bi-box-arrow-right', 'Peminjaman'],
    'perawatan'  => ['perawatan/index.php',  'bi-tools',        'Perawatan'],
    'laporan'    => ['laporan.php',          'bi-file-earmark-bar-graph', 'Laporan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($judul) ?> | Inventaris Lab Komputer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top no-print">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/index.php"><i class="bi bi-pc-display-horizontal"></i> Inventaris Lab</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav ms-auto">
                <?php foreach ($menu as $kunci => [$url, $ikon, $label]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $menuAktif === $kunci ? 'active' : '' ?>"
                           href="<?= BASE_URL . '/' . $url ?>"><i class="bi <?= $ikon ?>"></i> <?= $label ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
    <?php tampilFlash(); ?>
