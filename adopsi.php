<?php
require __DIR__ . '/includes/bootstrap.php';

$errors = [];
$values = array_fill_keys(['nama_pemohon', 'email', 'no_telepon', 'alamat', 'alasan_umum_adopsi', 'alasan_adopsi'], '');
$hewanSiapAdopsi = $pdo->query(
    "SELECT id_hewan, nama_hewan, jenis_hewan, ras, perkiraan_usia, deskripsi, foto_path
     FROM hewan WHERE status_hewan = 'Siap Diadopsi' ORDER BY id_hewan DESC"
)->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = postValue($key);
    }
    $idHewan = filter_var($_POST['id_hewan'] ?? null, FILTER_VALIDATE_INT);
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if (!$idHewan || $values['nama_pemohon'] === '' || mb_strlen($values['nama_pemohon']) > 100
        || !filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 150
        || $values['no_telepon'] === '' || mb_strlen($values['no_telepon']) > 20
        || $values['alamat'] === '' || $values['alasan_adopsi'] === ''
        || strlen($values['alamat']) > 65535 || strlen($values['alasan_adopsi']) > 65535
        || strlen($values['alasan_umum_adopsi']) > 65535) {
        $errors[] = 'Periksa pilihan hewan, nama, email, telepon, alamat, dan alasan pengajuan.';
    }

    if ($errors === []) {
        try {
            $pdo->beginTransaction();
            $petCheck = $pdo->prepare("SELECT id_hewan FROM hewan WHERE id_hewan = :id AND status_hewan = 'Siap Diadopsi' FOR UPDATE");
            $petCheck->execute([':id' => $idHewan]);
            if ($petCheck->fetchColumn() === false) {
                $pdo->rollBack();
                $errors[] = 'Hewan tersebut sudah tidak tersedia untuk pengajuan adopsi.';
            } else {
                $applicant = $pdo->prepare(
                    'INSERT INTO pemohon_adopsi (nama_pemohon, email, no_telepon, alamat, alasan_umum_adopsi)
                     VALUES (:nama, :email, :telepon, :alamat, :alasan)'
                );
                $applicant->execute([
                    ':nama' => $values['nama_pemohon'],
                    ':email' => $values['email'],
                    ':telepon' => $values['no_telepon'],
                    ':alamat' => $values['alamat'],
                    ':alasan' => $values['alasan_umum_adopsi'] ?: null,
                ]);
                $idPemohon = (int) $pdo->lastInsertId();
                $application = $pdo->prepare(
                    'INSERT INTO adopsi (id_hewan, id_pemohon, alasan_adopsi)
                     VALUES (:hewan, :pemohon, :alasan)'
                );
                $application->execute([
                    ':hewan' => $idHewan,
                    ':pemohon' => $idPemohon,
                    ':alasan' => $values['alasan_adopsi'],
                ]);
                $idAdopsi = (int) $pdo->lastInsertId();
                $status = $pdo->prepare('SELECT status_adopsi FROM adopsi WHERE id_adopsi = :id');
                $status->execute([':id' => $idAdopsi]);
                $history = $pdo->prepare(
                    'INSERT INTO riwayat_status (id_adopsi, status_baru, catatan)
                     VALUES (:adopsi, :status, :catatan)'
                );
                $history->execute([
                    ':adopsi' => $idAdopsi,
                    ':status' => $status->fetchColumn(),
                    ':catatan' => 'Pengajuan adopsi dibuat melalui portal masyarakat.',
                ]);
                $pdo->commit();
                setFlash('success', 'Pengajuan adopsi berhasil dikirim. Tim akan meninjau pengajuan Anda.');
                redirectTo('adopsi.php');
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            logDatabaseError($exception);
            $errors[] = 'Pengajuan belum berhasil dikirim. Periksa kembali data dan coba lagi.';
        }
    }
}

$pageTitle = 'Adopsi hewan';
$pageEyebrow = 'Kenali calon sahabatmu';
$activePage = 'adopsi';
$flash = takeFlash();
require __DIR__ . '/includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="panel adoption-gallery">
    <div class="section-heading">
        <div><p class="section-kicker">Ruang adopsi penuh kasih</p><h2>Hewan yang siap diadopsi</h2></div>
        <p>Kenali mereka dan ajukan adopsi dengan penuh tanggung jawab.</p>
    </div>
    <?php if ($hewanSiapAdopsi === []): ?>
        <p class="empty">Belum ada hewan yang siap diadopsi saat ini.</p>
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
                        <?php if ($hewan['deskripsi']): ?><p><?= h($hewan['deskripsi']) ?></p><?php endif; ?>
                        <a class="button button-secondary" href="#formulir-adopsi">Ajukan adopsi</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<section class="panel adoption-form" id="formulir-adopsi">
    <div class="section-heading">
        <div><p class="section-kicker">Langkah berikutnya</p><h2>Formulir pengajuan adopsi</h2></div>
    </div>
    <?php if ($hewanSiapAdopsi === []): ?>
        <p class="empty">Formulir pengajuan tersedia kembali setelah ada hewan yang siap diadopsi.</p>
    <?php else: ?>
        <form method="post">
            <?= csrfField() ?>
            <div class="field"><label>Hewan yang diajukan *
                <select name="id_hewan" required><option value="">Pilih hewan</option>
                    <?php foreach ($hewanSiapAdopsi as $hewan): ?>
                        <option value="<?= h($hewan['id_hewan']) ?>" <?= (string) ($_POST['id_hewan'] ?? '') === (string) $hewan['id_hewan'] ? 'selected' : '' ?>>
                            #<?= h($hewan['id_hewan']) ?> — <?= h($hewan['nama_hewan'] ?: $hewan['jenis_hewan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select></label></div>
            <div class="field-grid">
                <div class="field"><label>Nama pemohon *
                    <input name="nama_pemohon" maxlength="100" required value="<?= h($values['nama_pemohon']) ?>"></label></div>
                <div class="field"><label>Email *
                    <input name="email" type="email" maxlength="150" required value="<?= h($values['email']) ?>"></label></div>
                <div class="field"><label>Nomor telepon *
                    <input name="no_telepon" type="tel" maxlength="20" required value="<?= h($values['no_telepon']) ?>"></label></div>
            </div>
            <div class="field"><label>Alamat pemohon *
                <textarea name="alamat" required><?= h($values['alamat']) ?></textarea></label></div>
            <div class="field"><label>Alasan umum adopsi
                <textarea name="alasan_umum_adopsi"><?= h($values['alasan_umum_adopsi']) ?></textarea></label></div>
            <div class="field"><label>Alasan mengajukan adopsi *
                <textarea name="alasan_adopsi" required><?= h($values['alasan_adopsi']) ?></textarea></label></div>
            <button type="submit">Kirim pengajuan</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
