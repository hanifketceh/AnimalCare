<?php
require __DIR__ . '/includes/bootstrap.php';

$hewanSiapAdopsi = $pdo->query(
    "SELECT id_hewan, nama_hewan, jenis_hewan, ras, perkiraan_usia, deskripsi, foto_path
     FROM hewan WHERE status_hewan = 'Siap Diadopsi'
     ORDER BY id_hewan DESC LIMIT 6"
)->fetchAll();
$ringkasanHewan = $pdo->query(
    "SELECT COUNT(*) AS total_hewan,
            SUM(CASE WHEN status_hewan = 'Siap Diadopsi' THEN 1 ELSE 0 END) AS siap_adopsi
     FROM hewan"
)->fetch();
$pageTitle = 'Beranda';
$pageEyebrow = 'Peduli hewan di Lampung';
$activePage = 'beranda';
require __DIR__ . '/includes/header.php';
?>
<section class="hero-card">
    <div class="hero-copy">
        <p class="eyebrow">Rescue · Perawatan · Adopsi</p>
        <h1>Beri Harapan Baru Bagi Sahabat Berbulu di Lampung</h1>
        <p>Kami membantu menghubungkan laporan, pertolongan, dan rumah yang penuh kasih untuk hewan yang membutuhkan.</p>
        <div class="button-row">
            <a class="button button-warm" href="laporan.php">Laporkan hewan</a>
            <a class="button button-secondary" href="adopsi.php">Lihat hewan siap adopsi</a>
        </div>
    </div>
    <div class="hero-media">
        <img src="assets/images/adopt-dog-golden.jpg" alt="Ilustrasi anjing di taman shelter">
        <img class="hero-companion" src="assets/images/adopt-cat-calico.jpg" alt="Ilustrasi kucing di dalam shelter">
    </div>
</section>

<section class="stats" aria-label="Ringkasan data hewan">
    <div class="stat-card"><strong><?= h($ringkasanHewan['total_hewan'] ?? 0) ?></strong><span>Hewan tercatat dalam pendampingan</span></div>
    <div class="stat-card"><strong><?= h($ringkasanHewan['siap_adopsi'] ?? 0) ?></strong><span>Hewan siap bertemu keluarga</span></div>
</section>

<section>
    <div class="section-heading">
        <div><p class="section-kicker">Kenalan dengan mereka</p><h2>Hewan yang siap diadopsi</h2></div>
        <a href="adopsi.php">Jelajahi galeri adopsi</a>
    </div>
    <?php if ($hewanSiapAdopsi === []): ?>
        <p class="empty">Belum ada hewan yang siap diadopsi. Silakan kembali lagi nanti.</p>
    <?php else: ?>
        <div class="animal-grid">
            <?php foreach ($hewanSiapAdopsi as $hewan): ?>
                <article class="animal-card">
                    <?php require __DIR__ . '/includes/animal_photo.php'; ?>
                    <div class="animal-content">
                        <span class="tag">Siap diadopsi</span>
                        <h3><?= h($hewan['nama_hewan'] ?: $hewan['jenis_hewan']) ?></h3>
                        <p><?= h($hewan['jenis_hewan']) ?><?= $hewan['ras'] ? ' · ' . h($hewan['ras']) : '' ?></p>
                        <?php if ($hewan['perkiraan_usia']): ?><p>Perkiraan usia: <?= h($hewan['perkiraan_usia']) ?></p><?php endif; ?>
                        <a class="button button-secondary" href="adopsi.php">Kenali &amp; ajukan adopsi</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="panel" style="margin-top:30px">
    <div class="section-heading">
        <div><p class="section-kicker">Dari laporan menjadi pertolongan</p><h2>Alur penyelamatan yang transparan</h2></div>
        <p>Setiap dukungan membantu tim mengambil langkah yang tepat untuk hewan.</p>
    </div>
    <div class="stats">
        <article class="info-card"><span class="tag tag-warm">01 · Laporkan</span><h3>Bagikan lokasi</h3><p class="hint">Sampaikan informasi yang membantu tim meninjau kondisi dan lokasi hewan.</p><a href="laporan.php">Buat laporan rescue</a></article>
        <article class="info-card"><span class="tag">02 · Adopsi</span><h3>Beri rumah baru</h3><p class="hint">Kenali hewan yang siap diadopsi dan ajukan permohonan melalui formulir.</p><a href="adopsi.php">Lihat galeri adopsi</a></article>
        <article class="info-card"><span class="tag">03 · Dukung</span><h3>Bantu kebutuhan shelter</h3><p class="hint">Catat donasi uang atau barang untuk mendukung rescue dan perawatan.</p><a href="donasi.php">Dukung melalui donasi</a></article>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
