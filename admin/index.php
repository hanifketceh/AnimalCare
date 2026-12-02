<?php
require __DIR__ . '/bootstrap.php';

$jumlah = $pdo->query(
    'SELECT
        (SELECT COUNT(*) FROM laporan) AS laporan,
        (SELECT COUNT(*) FROM hewan) AS hewan,
        (SELECT COUNT(*) FROM rescue) AS rescue,
        (SELECT COUNT(*) FROM relawan) AS relawan,
        (SELECT COUNT(*) FROM perawatan) AS perawatan,
        (SELECT COUNT(*) FROM adopsi) AS adopsi,
        (SELECT COUNT(*) FROM donasi) AS donasi'
)->fetch();
$laporanTerbaru = $pdo->query(
    'SELECT id_laporan, nama_pelapor, alamat_lokasi, status_laporan
     FROM laporan ORDER BY id_laporan DESC LIMIT 6'
)->fetchAll();
$pageTitle = 'Dashboard admin';
$pageEyebrow = 'Dashboard admin operasional';
$activePage = 'beranda';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel dashboard-welcome">
    <div>
        <p class="eyebrow">Ruang pengelolaan internal</p>
        <h1>Halo, tim Lampung Animal Care</h1>
        <p>Ringkasan laporan dan tindak lanjut operasional. Data ini hanya tersedia untuk admin.</p>
    </div>
    <a class="button button-warm" href="daftar_laporan.php">Tinjau laporan</a>
</section>
<section class="stats" aria-label="Ringkasan data internal">
    <?php foreach ([
        'laporan' => 'Laporan',
        'hewan' => 'Hewan',
        'rescue' => 'Rescue',
        'relawan' => 'Relawan',
        'perawatan' => 'Catatan perawatan',
        'adopsi' => 'Pengajuan adopsi',
        'donasi' => 'Donasi',
    ] as $key => $label): ?>
        <div class="stat-card"><strong><?= h($jumlah[$key]) ?></strong><span><?= h($label) ?></span></div>
    <?php endforeach; ?>
</section>
<div class="dashboard-layout">
    <section class="panel dashboard-main">
        <div class="section-heading">
            <div><p class="section-kicker">Tindak lanjut</p><h2>Laporan rescue terbaru</h2></div>
            <a href="daftar_laporan.php">Lihat semua laporan</a>
        </div>
        <?php if ($laporanTerbaru === []): ?>
            <p class="empty">Belum ada laporan rescue yang tercatat.</p>
        <?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Laporan rescue terbaru, gulir horizontal untuk melihat seluruh tabel">
                <table>
                    <thead><tr><th>Pelapor</th><th>Lokasi</th><th>Status</th></tr></thead>
                    <tbody><?php foreach ($laporanTerbaru as $laporan): ?>
                        <tr>
                            <td>#<?= h($laporan['id_laporan']) ?><br><?= h($laporan['nama_pelapor']) ?></td>
                            <td><?= h($laporan['alamat_lokasi']) ?></td>
                            <td><span class="tag"><?= h($laporan['status_laporan']) ?></span></td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <aside class="dashboard-aside">
        <section class="info-card">
            <p class="section-kicker">Akses cepat</p>
            <h3>Kelola operasional</h3>
            <div class="dashboard-shortcuts">
                <a class="button button-secondary" href="hewan.php">Data hewan</a>
                <a class="button button-secondary" href="rescue.php">Rescue &amp; relawan</a>
                <a class="button button-secondary" href="perawatan.php">Catatan perawatan</a>
                <a class="button button-secondary" href="adopsi.php">Pengajuan adopsi</a>
                <a class="button button-secondary" href="donasi.php">Pengelolaan donasi</a>
                <a class="button button-secondary" href="riwayat.php">Riwayat status</a>
                <a class="button button-secondary" href="create_admin.php">Tambah admin baru</a>
            </div>
        </section>
        <section class="info-card">
            <span class="tag">Portal publik</span>
            <h3>Lihat sisi masyarakat</h3>
            <p>Periksa halaman publik tanpa mengubah data operasional.</p>
            <a class="button button-secondary" href="../index.php">Buka portal masyarakat</a>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
