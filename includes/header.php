<?php
$pageTitle = $pageTitle ?? 'Lampung Animal Care';
$activePage = $activePage ?? '';
$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$isAdminArea = basename($scriptDirectory) === 'admin';
$isAdminAuthenticated = $isAdminArea
    && function_exists('isAdminAuthenticated')
    && isAdminAuthenticated();
$bodyClass = ($isAdminArea ? 'admin-area' : 'public-area')
    . ($isAdminArea ? ($isAdminAuthenticated ? ' admin-authenticated' : ' admin-login') : '')
    . ($activePage === 'beranda' ? ' home-page' : '');
$siteBase = $isAdminArea ? dirname($scriptDirectory) : $scriptDirectory;
$siteBase = $siteBase === '/' || $siteBase === '.' ? '' : rtrim($siteBase, '/');
$styleVersion = filemtime(__DIR__ . '/../assets/style.css');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?> — Lampung Animal Care</title>
    <link rel="stylesheet" href="<?= h($siteBase) ?>/assets/style.css?v=<?= h($styleVersion) ?>">
</head>
<body class="<?= h($bodyClass) ?>">
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= h($isAdminAuthenticated ? $siteBase . '/admin/' : $siteBase . '/index.php') ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" focusable="false">
                    <circle cx="11" cy="12" r="4"></circle>
                    <circle cx="20" cy="8" r="4"></circle>
                    <circle cx="29" cy="12" r="4"></circle>
                    <circle cx="8" cy="21" r="3.5"></circle>
                    <circle cx="32" cy="21" r="3.5"></circle>
                    <path d="M20 17c-6 0-11 5-11 10 0 4 3 6 7 4 2-1 3-1 4-1s2 0 4 1c4 2 7 0 7-4 0-5-5-10-11-10z"></path>
                </svg>
            </span>
            <span>Lampung Animal Care<small>Rescue &amp; Adoption</small></span>
        </a>
        <?php if ($isAdminAuthenticated): ?>
            <nav class="main-nav" aria-label="Navigasi dashboard admin">
                <a class="<?= $activePage === 'beranda' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/">Dashboard</a>
                <a class="<?= $activePage === 'laporan' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/daftar_laporan.php">Laporan</a>
                <a class="<?= $activePage === 'hewan' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/hewan.php">Hewan</a>
                <a class="<?= $activePage === 'rescue' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/rescue.php">Rescue &amp; relawan</a>
                <a class="<?= $activePage === 'perawatan' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/perawatan.php">Perawatan</a>
                <a class="<?= $activePage === 'adopsi' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/adopsi.php">Adopsi</a>
                <a class="<?= $activePage === 'donasi' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/donasi.php">Donasi</a>
                <a class="<?= $activePage === 'riwayat' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/riwayat.php">Riwayat</a>
                <a class="<?= $activePage === 'admin' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/admin/create_admin.php">Admin</a>
                <form action="<?= h($siteBase) ?>/admin/logout.php" method="post">
                    <?= csrfField() ?><button type="submit">Keluar</button>
                </form>
            </nav>
        <?php else: ?>
            <nav class="main-nav" aria-label="Navigasi portal masyarakat">
                <a class="<?= $activePage === 'beranda' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/index.php">Beranda</a>
                <a class="<?= $activePage === 'laporan' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/laporan.php">Laporkan hewan</a>
                <a class="<?= $activePage === 'adopsi' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/adopsi.php">Adopsi</a>
                <a class="<?= $activePage === 'donasi' ? 'active' : '' ?>" href="<?= h($siteBase) ?>/donasi.php">Donasi</a>
                <a href="<?= h($siteBase) ?>/admin/login.php">Admin</a>
            </nav>
        <?php endif; ?>
    </div>
</header>
<main class="container">
    <div class="page-heading">
        <p class="eyebrow"><?= h($pageEyebrow ?? ($isAdminArea ? 'Ruang operasional' : 'Lampung Animal Care')) ?></p>
        <h1><?= h($pageTitle) ?></h1>
    </div>
