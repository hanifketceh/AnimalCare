<?php
require __DIR__ . '/includes/bootstrap.php';

$errors = [];
$values = array_fill_keys(['nama_pelapor', 'no_telepon_pelapor', 'alamat_lokasi', 'kecamatan', 'kabupaten_kota', 'deskripsi_lokasi'], '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = postValue($key);
    }
    if (!validCsrf()) {
        $errors[] = 'Formulir kedaluwarsa atau tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    foreach (['nama_pelapor' => 100, 'no_telepon_pelapor' => 20, 'kecamatan' => 100, 'kabupaten_kota' => 100] as $key => $max) {
        if (($values[$key] === '' && in_array($key, ['nama_pelapor', 'no_telepon_pelapor'], true))
            || mb_strlen($values[$key]) > $max) {
            $errors[] = 'Periksa kembali ' . str_replace('_', ' ', $key) . ': wajib diisi dan tidak boleh melebihi batas kolom.';
        }
    }
    if ($values['alamat_lokasi'] === '') {
        $errors[] = 'Alamat lokasi wajib diisi.';
    } elseif (strlen($values['alamat_lokasi']) > 65535) {
        $errors[] = 'Alamat lokasi melebihi kapasitas kolom database.';
    }
    if (strlen($values['deskripsi_lokasi']) > 65535) {
        $errors[] = 'Deskripsi lokasi melebihi kapasitas kolom database.';
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare(
                'INSERT INTO laporan
                    (nama_pelapor, no_telepon_pelapor, alamat_lokasi, kecamatan, kabupaten_kota, deskripsi_lokasi)
                 VALUES (:nama, :telepon, :alamat, :kecamatan, :kabupaten, :deskripsi)'
            );
            $stmt->execute([
                ':nama' => $values['nama_pelapor'],
                ':telepon' => $values['no_telepon_pelapor'],
                ':alamat' => $values['alamat_lokasi'],
                ':kecamatan' => $values['kecamatan'] ?: null,
                ':kabupaten' => $values['kabupaten_kota'] ?: null,
                ':deskripsi' => $values['deskripsi_lokasi'] ?: null,
            ]);
            $idLaporan = (int) $pdo->lastInsertId();
            $statusStmt = $pdo->prepare('SELECT status_laporan FROM laporan WHERE id_laporan = :id');
            $statusStmt->execute([':id' => $idLaporan]);
            $status = (string) $statusStmt->fetchColumn();
            $history = $pdo->prepare(
                'INSERT INTO riwayat_status (id_laporan, status_baru, catatan)
                 VALUES (:id, :status, :catatan)'
            );
            $history->execute([':id' => $idLaporan, ':status' => $status, ':catatan' => 'Laporan rescue dibuat.']);
            $pdo->commit();
            setFlash('success', 'Laporan rescue berhasil disimpan.');
            redirectTo('index.php');
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            logDatabaseError($exception);
            $errors[] = 'Laporan belum berhasil disimpan. Periksa koneksi atau data lalu coba lagi.';
        }
    }
}

$pageTitle = 'Buat laporan rescue';
$pageEyebrow = 'Formulir lapor rescue';
$activePage = 'laporan';
$flash = takeFlash();
require __DIR__ . '/includes/header.php';
?>
<?php showFlash($flash); ?>
<section class="panel report-shell">
    <p>Bagikan lokasi dan informasi yang diperlukan agar tim dapat meninjau laporan. Informasi kontak dan alamat tidak ditampilkan kepada masyarakat lain.</p>
    <?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <div class="report-layout">
        <section class="panel form-panel">
            <div class="form-section-title"><span>1</span><h3>Data kontak pelapor</h3></div>
            <form method="post">
                <?= csrfField() ?>
                <div class="field-grid">
                    <div class="field"><label>Nama pelapor *
                        <input name="nama_pelapor" maxlength="100" required value="<?= h($values['nama_pelapor']) ?>"></label></div>
                    <div class="field"><label>Nomor telepon *
                        <input name="no_telepon_pelapor" type="tel" maxlength="20" required value="<?= h($values['no_telepon_pelapor']) ?>"></label></div>
                </div>
                <div class="form-section-title"><span>2</span><h3>Lokasi dan kondisi</h3></div>
                <div class="field-grid">
                    <div class="field"><label>Kecamatan
                        <input name="kecamatan" maxlength="100" value="<?= h($values['kecamatan']) ?>"></label></div>
                    <div class="field"><label>Kabupaten/kota
                        <input name="kabupaten_kota" maxlength="100" value="<?= h($values['kabupaten_kota']) ?>"></label></div>
                </div>
                <div class="field"><label>Alamat lokasi *
                    <textarea name="alamat_lokasi" required><?= h($values['alamat_lokasi']) ?></textarea></label></div>
                <div class="field"><label>Deskripsi lokasi
                    <textarea name="deskripsi_lokasi"><?= h($values['deskripsi_lokasi']) ?></textarea></label></div>
                <div class="button-row"><button type="submit">Kirim laporan</button><a class="button button-secondary" href="index.php">Kembali ke beranda</a></div>
            </form>
        </section>
        <aside class="info-stack">
            <article class="info-card">
                <img class="info-image" src="assets/images/donation-care.jpg" alt="Ilustrasi tim merawat anak-anak kucing">
                <p class="section-kicker">Pertolongan dimulai dari informasi</p>
                <h3>Ceritakan kondisi hewan</h3>
                <p>Informasi lokasi yang jelas membantu tim meninjau laporan dan merencanakan tindak lanjut.</p>
            </article>
            <article class="info-card">
                <h3>Setelah laporan dikirim</h3>
                <ul class="check-list">
                    <li>Tim meninjau informasi dan lokasi yang Anda sampaikan.</li>
                    <li>Kontak pelapor hanya digunakan untuk tindak lanjut.</li>
                    <li>Jangan mendekati hewan yang terlihat agresif atau terluka parah.</li>
                </ul>
            </article>
        </aside>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>