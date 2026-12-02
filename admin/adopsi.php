<?php
require __DIR__ . '/bootstrap.php';

$errors = [];
$statusAdopsiDiizinkan = ['Menunggu Verifikasi', 'Disetujui', 'Ditolak'];
$hewanTersedia = $pdo->query('SELECT id_hewan, nama_hewan, jenis_hewan FROM hewan ORDER BY id_hewan DESC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postValue('action');
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($action === 'ajukan') {
        $idHewan = filter_var($_POST['id_hewan'] ?? null, FILTER_VALIDATE_INT);
        $nama = postValue('nama_pemohon');
        $email = postValue('email');
        $telepon = postValue('no_telepon');
        $alamat = postValue('alamat');
        $alasanUmum = postValue('alasan_umum_adopsi');
        $alasan = postValue('alasan_adopsi');
        if (!$idHewan || $nama === '' || mb_strlen($nama) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || mb_strlen($email) > 150 || $telepon === '' || mb_strlen($telepon) > 20 || $alamat === ''
            || $alasan === '' || strlen($alamat) > 65535 || strlen($alasan) > 65535 || strlen($alasanUmum) > 65535) {
            $errors[] = 'Periksa hewan, nama, email, telepon, alamat, dan alasan pengajuan.';
        } else {
            try {
                $pdo->beginTransaction();
                $applicant = $pdo->prepare(
                    'INSERT INTO pemohon_adopsi (nama_pemohon, email, no_telepon, alamat, alasan_umum_adopsi)
                     VALUES (:nama, :email, :telepon, :alamat, :alasan)'
                );
                $applicant->execute([
                    ':nama' => $nama,
                    ':email' => $email,
                    ':telepon' => $telepon,
                    ':alamat' => $alamat,
                    ':alasan' => $alasanUmum ?: null,
                ]);
                $idPemohon = (int) $pdo->lastInsertId();
                $application = $pdo->prepare('INSERT INTO adopsi (id_hewan, id_pemohon, alasan_adopsi) VALUES (:hewan, :pemohon, :alasan)');
                $application->execute([':hewan' => $idHewan, ':pemohon' => $idPemohon, ':alasan' => $alasan]);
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
                    ':catatan' => 'Pengajuan adopsi dibuat.',
                ]);
                $pdo->commit();
                setFlash('success', 'Pengajuan adopsi berhasil dicatat.');
                redirectTo('adopsi.php');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                logDatabaseError($exception);
                $errors[] = 'Pengajuan belum berhasil disimpan. Pastikan data hewan valid dan coba lagi.';
            }
        }
    } elseif ($action === 'ubah_status') {
        $idAdopsi = filter_var($_POST['id_adopsi'] ?? null, FILTER_VALIDATE_INT);
        $statusBaru = postValue('status_baru');
        if (!$idAdopsi) {
            $errors[] = 'Pilih pengajuan yang valid.';
        } elseif (!in_array($statusBaru, $statusAdopsiDiizinkan, true)) {
            $errors[] = 'Pilih status adopsi dari daftar yang tersedia.';
        } else {
            try {
                $pdo->beginTransaction();
                $select = $pdo->prepare('SELECT id_hewan, status_adopsi FROM adopsi WHERE id_adopsi = :id FOR UPDATE');
                $select->execute([':id' => $idAdopsi]);
                $adopsi = $select->fetch();
                if (!$adopsi) {
                    $pdo->rollBack();
                    $errors[] = 'Pengajuan adopsi tidak ditemukan.';
                } elseif ($adopsi['status_adopsi'] === $statusBaru) {
                    $pdo->rollBack();
                    $errors[] = 'Status baru sama dengan status pengajuan saat ini.';
                } else {
                    $update = $pdo->prepare('UPDATE adopsi SET status_adopsi = :status WHERE id_adopsi = :id');
                    $update->execute([':status' => $statusBaru, ':id' => $idAdopsi]);
                    $history = $pdo->prepare(
                        'INSERT INTO riwayat_status (id_adopsi, status_sebelumnya, status_baru, catatan)
                         VALUES (:adopsi, :lama, :baru, :catatan)'
                    );
                    $history->execute([
                        ':adopsi' => $idAdopsi,
                        ':lama' => $adopsi['status_adopsi'],
                        ':baru' => $statusBaru,
                        ':catatan' => 'Status pengajuan adopsi diperbarui.',
                    ]);
                    $pdo->commit();
                    setFlash('success', 'Status pengajuan berhasil diperbarui dan dicatat.');
                    redirectTo('adopsi.php');
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                logDatabaseError($exception);
                $errors[] = 'Status pengajuan belum berhasil diperbarui.';
            }
        }
    } else {
        $errors[] = 'Aksi formulir tidak dikenali.';
    }
}

$daftarAdopsi = $pdo->query(
    'SELECT a.id_adopsi, a.id_hewan, a.tanggal_pengajuan, a.alasan_adopsi, a.status_adopsi,
            p.nama_pemohon, p.email, p.no_telepon, p.alamat, h.nama_hewan, h.jenis_hewan
     FROM adopsi a
     INNER JOIN pemohon_adopsi p ON p.id_pemohon = a.id_pemohon
     INNER JOIN hewan h ON h.id_hewan = a.id_hewan
     ORDER BY a.tanggal_pengajuan DESC, a.id_adopsi DESC'
)->fetchAll();
$flash = takeFlash();
$pageTitle = 'Pengajuan adopsi';
$activePage = 'adopsi';
require __DIR__ . '/../includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<div class="grid">
    <section class="panel">
        <h2>Catat pengajuan</h2>
        <?php if ($hewanTersedia === []): ?><p class="empty">Tambahkan data hewan sebelum mencatat pengajuan adopsi.</p><?php else: ?>
        <form method="post">
            <?= csrfField() ?><input type="hidden" name="action" value="ajukan">
            <div class="field"><label>Hewan yang diajukan *
                <select name="id_hewan" required><option value="">Pilih hewan</option>
                    <?php foreach ($hewanTersedia as $hewan): ?><option value="<?= h($hewan['id_hewan']) ?>">#<?= h($hewan['id_hewan']) ?> — <?= h($hewan['nama_hewan'] ?: $hewan['jenis_hewan']) ?></option><?php endforeach; ?>
                </select></label></div>
            <div class="field-grid">
                <div class="field"><label>Nama pemohon *
                    <input name="nama_pemohon" maxlength="100" required></label></div>
                <div class="field"><label>Email *
                    <input name="email" type="email" maxlength="150" required></label></div>
                <div class="field"><label>Nomor telepon *
                    <input name="no_telepon" type="tel" maxlength="20" required></label></div>
            </div>
            <div class="field"><label>Alamat pemohon *
                <textarea name="alamat" required></textarea></label></div>
            <div class="field"><label>Alasan umum adopsi
                <textarea name="alasan_umum_adopsi"></textarea></label></div>
            <div class="field"><label>Alasan mengajukan adopsi *
                <textarea name="alasan_adopsi" required></textarea></label></div>
            <button type="submit">Simpan pengajuan</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Daftar pengajuan</h2>
        <?php if ($daftarAdopsi === []): ?><p class="empty">Belum ada pengajuan adopsi.</p><?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Pengajuan</th><th>Pemohon</th><th>Hewan</th><th>Alasan</th><th>Status / perubahan</th></tr></thead>
            <tbody><?php foreach ($daftarAdopsi as $adopsi): ?><tr>
                <td>#<?= h($adopsi['id_adopsi']) ?><br><span class="hint"><?= h($adopsi['tanggal_pengajuan']) ?></span></td>
                <td><?= h($adopsi['nama_pemohon']) ?><br><span class="hint"><?= h($adopsi['email']) ?> · <?= h($adopsi['no_telepon']) ?></span></td>
                <td>#<?= h($adopsi['id_hewan']) ?> <?= h($adopsi['nama_hewan'] ?: $adopsi['jenis_hewan']) ?></td>
                <td><?= h($adopsi['alasan_adopsi']) ?></td>
                <td><span class="tag"><?= h($adopsi['status_adopsi']) ?></span>
                    <form class="status-form" method="post" style="margin-top:10px">
                        <?= csrfField() ?><input type="hidden" name="action" value="ubah_status"><input type="hidden" name="id_adopsi" value="<?= h($adopsi['id_adopsi']) ?>">
                        <div class="field"><label class="hint" for="status-adopsi-<?= h($adopsi['id_adopsi']) ?>">Status baru
                            <select id="status-adopsi-<?= h($adopsi['id_adopsi']) ?>" name="status_baru" required>
                                <option value="">Pilih status</option>
                                <?php foreach ($statusAdopsiDiizinkan as $statusPilihan): ?>
                                    <option value="<?= h($statusPilihan) ?>"><?= h($statusPilihan) ?></option>
                                <?php endforeach; ?>
                            </select></label></div><button type="submit">Simpan status</button>
                    </form>
                </td>
            </tr><?php endforeach; ?></tbody>
        </table></div><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
