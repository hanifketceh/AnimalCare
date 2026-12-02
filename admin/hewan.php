<?php
require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/animal_photos.php';

$errors = [];
$statusHewanDiizinkan = [
    'Belum Diselamatkan',
    'Dalam Proses Rescue',
    'Sudah Diselamatkan',
    'Dalam Perawatan',
    'Siap Diadopsi',
    'Sudah Diadopsi',
];
$values = array_fill_keys(['id_laporan', 'nama_hewan', 'jenis_hewan', 'ras', 'jenis_kelamin', 'perkiraan_usia', 'deskripsi', 'tanggal_rescue'], '');
$laporanTersedia = $pdo->query('SELECT id_laporan, nama_pelapor, alamat_lokasi FROM laporan ORDER BY id_laporan DESC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (postValue('action') === 'hapus_foto') {
        $idHewan = filter_var($_POST['id_hewan'] ?? null, FILTER_VALIDATE_INT);
        if (!$idHewan) {
            $errors[] = 'Pilih hewan yang valid.';
        } else {
            try {
                $pdo->beginTransaction();
                $select = $pdo->prepare('SELECT foto_path FROM hewan WHERE id_hewan = :id FOR UPDATE');
                $select->execute([':id' => $idHewan]);
                $hewan = $select->fetch();
                if (!$hewan) {
                    $pdo->rollBack();
                    $errors[] = 'Hewan tidak ditemukan.';
                } elseif (!$hewan['foto_path']) {
                    $pdo->rollBack();
                    $errors[] = 'Hewan ini belum memiliki foto.';
                } else {
                    $update = $pdo->prepare('UPDATE hewan SET foto_path = NULL WHERE id_hewan = :id');
                    $update->execute([':id' => $idHewan]);
                    $pdo->commit();
                    $fotoTerhapus = deleteAnimalPhotoFile($hewan['foto_path']);
                    setFlash($fotoTerhapus ? 'success' : 'warning', $fotoTerhapus
                        ? 'Foto hewan berhasil dihapus.'
                        : 'Foto sudah dilepas dari data hewan, tetapi file lama tidak dapat dibersihkan.');
                    redirectTo('hewan.php');
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                logDatabaseError($exception);
                $errors[] = 'Foto hewan belum berhasil dihapus.';
            }
        }
    } elseif (postValue('action') === 'hapus_hewan') {
        $idHewan = filter_var($_POST['id_hewan'] ?? null, FILTER_VALIDATE_INT);
        if (!$idHewan) {
            $errors[] = 'Pilih hewan yang valid.';
        } else {
            try {
                $pdo->beginTransaction();
                $select = $pdo->prepare('SELECT foto_path FROM hewan WHERE id_hewan = :id FOR UPDATE');
                $select->execute([':id' => $idHewan]);
                $hewan = $select->fetch();
                if (!$hewan) {
                    $pdo->rollBack();
                    $errors[] = 'Hewan tidak ditemukan.';
                } else {
                    $used = $pdo->prepare('SELECT
                        EXISTS(SELECT 1 FROM adopsi WHERE id_hewan = :adopsi) OR
                        EXISTS(SELECT 1 FROM perawatan WHERE id_hewan = :perawatan)');
                    $used->execute([':adopsi' => $idHewan, ':perawatan' => $idHewan]);
                    if ((bool) $used->fetchColumn()) {
                        $pdo->rollBack();
                        $errors[] = 'Data hewan masih dipakai oleh pengajuan adopsi atau catatan perawatan.';
                    } else {
                        $delete = $pdo->prepare('DELETE FROM hewan WHERE id_hewan = :id');
                        $delete->execute([':id' => $idHewan]);
                        $pdo->commit();
                        $fotoTerhapus = deleteAnimalPhotoFile($hewan['foto_path']);
                        setFlash($fotoTerhapus ? 'success' : 'warning', $fotoTerhapus
                            ? 'Data hewan yang tidak terpakai berhasil dihapus.'
                            : 'Data hewan dihapus, tetapi file fotonya tidak dapat dibersihkan.');
                        redirectTo('hewan.php');
                    }
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                logDatabaseError($exception);
                $errors[] = 'Data hewan tidak dapat dihapus. Data ini mungkin masih terhubung ke riwayat atau laporan.';
            }
        }
    } elseif (postValue('action') === 'ubah_foto') {
        $idHewan = filter_var($_POST['id_hewan'] ?? null, FILTER_VALIDATE_INT);
        if (!$idHewan) {
            $errors[] = 'Pilih hewan yang valid.';
        } else {
            $fotoPathBaru = null;
            try {
                $fotoPathBaru = storeAnimalPhoto($_FILES['foto_hewan'] ?? null);
                if ($fotoPathBaru === null) {
                    $errors[] = 'Pilih foto hewan yang ingin diunggah.';
                } else {
                    $pdo->beginTransaction();
                    $select = $pdo->prepare('SELECT foto_path FROM hewan WHERE id_hewan = :id FOR UPDATE');
                    $select->execute([':id' => $idHewan]);
                    $hewan = $select->fetch();
                    if (!$hewan) {
                        $pdo->rollBack();
                        $errors[] = 'Hewan tidak ditemukan.';
                    } else {
                        $update = $pdo->prepare('UPDATE hewan SET foto_path = :foto WHERE id_hewan = :id');
                        $update->execute([':foto' => $fotoPathBaru, ':id' => $idHewan]);
                        $pdo->commit();
                        $fotoLamaTerhapus = deleteAnimalPhotoFile($hewan['foto_path']);
                        setFlash(
                            $fotoLamaTerhapus ? 'success' : 'warning',
                            $fotoLamaTerhapus
                                ? 'Foto hewan berhasil diperbarui.'
                                : 'Foto hewan diperbarui, tetapi file foto lama tidak dapat dibersihkan.'
                        );
                        redirectTo('hewan.php');
                    }
                }
            } catch (InvalidArgumentException $exception) {
                $errors[] = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                logDatabaseError($exception);
                $errors[] = 'Foto hewan belum berhasil diperbarui.';
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Lampung Animal Care animal photo upload failed: ' . $exception->getMessage());
                $errors[] = 'Foto hewan belum berhasil disimpan. Periksa izin folder upload lalu coba lagi.';
            }

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($fotoPathBaru !== null && $errors !== []) {
                deleteAnimalPhotoFile($fotoPathBaru);
            }
        }
    } elseif (postValue('action') === 'ubah_status') {
        $idHewan = filter_var($_POST['id_hewan'] ?? null, FILTER_VALIDATE_INT);
        $statusBaru = postValue('status_baru');
        if (!$idHewan) {
            $errors[] = 'Pilih hewan yang valid.';
        } elseif (!in_array($statusBaru, $statusHewanDiizinkan, true)) {
            $errors[] = 'Pilih status hewan dari daftar yang tersedia.';
        } else {
            try {
                $pdo->beginTransaction();
                $select = $pdo->prepare('SELECT status_hewan FROM hewan WHERE id_hewan = :id FOR UPDATE');
                $select->execute([':id' => $idHewan]);
                $hewan = $select->fetch();
                if (!$hewan) {
                    $pdo->rollBack();
                    $errors[] = 'Hewan tidak ditemukan.';
                } elseif ($hewan['status_hewan'] === $statusBaru) {
                    $pdo->rollBack();
                    $errors[] = 'Status baru sama dengan status hewan saat ini.';
                } else {
                    $update = $pdo->prepare('UPDATE hewan SET status_hewan = :status WHERE id_hewan = :id');
                    $update->execute([':status' => $statusBaru, ':id' => $idHewan]);
                    $history = $pdo->prepare(
                        'INSERT INTO riwayat_status (id_hewan, status_sebelumnya, status_baru, catatan)
                         VALUES (:hewan, :lama, :baru, :catatan)'
                    );
                    $history->execute([
                        ':hewan' => $idHewan,
                        ':lama' => $hewan['status_hewan'],
                        ':baru' => $statusBaru,
                        ':catatan' => 'Status hewan diperbarui.',
                    ]);
                    $pdo->commit();
                    setFlash('success', 'Status hewan berhasil diperbarui dan dicatat.');
                    redirectTo('hewan.php');
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                logDatabaseError($exception);
                $errors[] = 'Status hewan belum berhasil diperbarui.';
            }
        }
    } elseif (postValue('action') === '') {
        foreach ($values as $key => $_) {
            $values[$key] = postValue($key);
        }
        $idLaporan = filter_var($values['id_laporan'], FILTER_VALIDATE_INT);
        if ($values['jenis_hewan'] === '' || mb_strlen($values['jenis_hewan']) > 50) {
            $errors[] = 'Jenis hewan wajib diisi (maksimal 50 karakter).';
        }
        foreach (['nama_hewan' => 100, 'ras' => 100, 'jenis_kelamin' => 20, 'perkiraan_usia' => 50] as $key => $max) {
            if (mb_strlen($values[$key]) > $max) {
                $errors[] = 'Kolom ' . str_replace('_', ' ', $key) . ' melebihi batas panjang.';
            }
        }
        if (!$idLaporan) {
            $errors[] = 'Pilih laporan rescue terkait. Setiap hewan wajib terhubung ke laporan.';
        }
        if (strlen($values['deskripsi']) > 65535) {
            $errors[] = 'Deskripsi hewan melebihi kapasitas kolom database.';
        }
        if ($values['tanggal_rescue'] !== '') {
            $date = DateTime::createFromFormat('Y-m-d', $values['tanggal_rescue']);
            if (!$date || $date->format('Y-m-d') !== $values['tanggal_rescue']) {
                $errors[] = 'Tanggal rescue tidak valid.';
            }
        }
        if ($values['id_laporan'] !== '' && !$idLaporan) {
            $errors[] = 'Pilih laporan rescue yang valid.';
        }
        $fotoPathBaru = null;
        if ($errors === []) {
            try {
                $fotoPathBaru = storeAnimalPhoto($_FILES['foto_hewan'] ?? null);
                $pdo->beginTransaction();
                $insert = $pdo->prepare(
                    'INSERT INTO hewan
                        (id_laporan, nama_hewan, jenis_hewan, ras, jenis_kelamin, perkiraan_usia, deskripsi, tanggal_rescue, foto_path)
                     VALUES (:laporan, :nama, :jenis, :ras, :kelamin, :usia, :deskripsi, :tanggal, :foto)'
                );
                $insert->execute([
                    ':laporan' => $idLaporan,
                    ':nama' => $values['nama_hewan'] ?: null,
                    ':jenis' => $values['jenis_hewan'],
                    ':ras' => $values['ras'] ?: null,
                    ':kelamin' => $values['jenis_kelamin'] ?: null,
                    ':usia' => $values['perkiraan_usia'] ?: null,
                    ':deskripsi' => $values['deskripsi'] ?: null,
                    ':tanggal' => $values['tanggal_rescue'] ?: null,
                    ':foto' => $fotoPathBaru,
                ]);
                $idHewan = (int) $pdo->lastInsertId();
                $statusStmt = $pdo->prepare('SELECT status_hewan FROM hewan WHERE id_hewan = :id');
                $statusStmt->execute([':id' => $idHewan]);
                $history = $pdo->prepare(
                    'INSERT INTO riwayat_status (id_hewan, status_baru, catatan)
                     VALUES (:hewan, :status, :catatan)'
                );
                $history->execute([
                    ':hewan' => $idHewan,
                    ':status' => $statusStmt->fetchColumn(),
                    ':catatan' => 'Data hewan dibuat.',
                ]);
                $pdo->commit();
                setFlash('success', 'Data hewan berhasil ditambahkan.');
                redirectTo('hewan.php');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($fotoPathBaru !== null) {
                    deleteAnimalPhotoFile($fotoPathBaru);
                }
                logDatabaseError($exception);
                $errors[] = 'Data hewan belum berhasil disimpan. Pastikan laporan yang dipilih masih tersedia.';
            } catch (InvalidArgumentException $exception) {
                $errors[] = $exception->getMessage();
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($fotoPathBaru !== null) {
                    deleteAnimalPhotoFile($fotoPathBaru);
                }
                error_log('Lampung Animal Care animal creation failed: ' . $exception->getMessage());
                $errors[] = 'Data hewan belum berhasil disimpan. Periksa izin folder upload lalu coba lagi.';
            }
        }
    } else {
        $errors[] = 'Aksi formulir tidak dikenali.';
    }
}

$daftarHewan = $pdo->query(
    'SELECT h.id_hewan, h.id_laporan, h.nama_hewan, h.jenis_hewan, h.ras, h.jenis_kelamin,
            h.perkiraan_usia, h.deskripsi, h.tanggal_rescue, h.status_hewan, h.foto_path
     FROM hewan h ORDER BY h.id_hewan DESC'
)->fetchAll();
$hewanAktif = array_filter($daftarHewan, static fn (array $hewan): bool => $hewan['status_hewan'] !== 'Sudah Diadopsi');
$hewanDiadopsi = array_filter($daftarHewan, static fn (array $hewan): bool => $hewan['status_hewan'] === 'Sudah Diadopsi');
$flash = takeFlash();
$pageTitle = 'Data hewan';
$activePage = 'hewan';
require __DIR__ . '/../includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<div class="grid">
    <section class="panel">
        <h2>Tambahkan hewan</h2>
        <?php if ($laporanTersedia === []): ?><p class="empty">Buat laporan rescue terlebih dahulu agar hewan dapat dihubungkan dengan laporan.</p><?php else: ?>
        <form method="post" enctype="multipart/form-data">
            <?= csrfField() ?>
            <div class="field"><label>Laporan terkait
                <select name="id_laporan" required><option value="">Pilih laporan</option>
                    <?php foreach ($laporanTersedia as $laporan): ?>
                        <option value="<?= h($laporan['id_laporan']) ?>" <?= $values['id_laporan'] === (string) $laporan['id_laporan'] ? 'selected' : '' ?>>
                            #<?= h($laporan['id_laporan']) ?> — <?= h($laporan['nama_pelapor']) ?> · <?= h($laporan['alamat_lokasi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select></label></div>
            <div class="field-grid">
                <div class="field"><label>Nama hewan
                    <input name="nama_hewan" maxlength="100" value="<?= h($values['nama_hewan']) ?>"></label></div>
                <div class="field"><label>Jenis hewan *
                    <input name="jenis_hewan" maxlength="50" required value="<?= h($values['jenis_hewan']) ?>"></label></div>
                <div class="field"><label>Ras
                    <input name="ras" maxlength="100" value="<?= h($values['ras']) ?>"></label></div>
                <div class="field"><label>Jenis kelamin
                    <input name="jenis_kelamin" maxlength="20" value="<?= h($values['jenis_kelamin']) ?>"></label></div>
                <div class="field"><label>Perkiraan usia
                    <input name="perkiraan_usia" maxlength="50" value="<?= h($values['perkiraan_usia']) ?>"></label></div>
                <div class="field"><label>Tanggal rescue
                    <input name="tanggal_rescue" type="date" value="<?= h($values['tanggal_rescue']) ?>"></label></div>
            </div>
            <div class="field"><label>Deskripsi
                <textarea name="deskripsi"><?= h($values['deskripsi']) ?></textarea></label></div>
            <div class="field"><label>Foto utama hewan
                <input type="file" name="foto_hewan" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
                <span class="field-hint">Opsional · JPEG, PNG, atau WebP · Maksimal 5 MB.</span></label></div>
            <button type="submit">Simpan hewan</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <?php foreach ([
            ['judul' => 'Daftar hewan', 'data' => $hewanAktif, 'kosong' => 'Belum ada hewan aktif.'],
            ['judul' => 'Arsip hewan diadopsi', 'data' => $hewanDiadopsi, 'kosong' => 'Belum ada hewan yang diadopsi.'],
        ] as $kelompok): ?>
            <h2><?= h($kelompok['judul']) ?></h2>
            <?php if ($kelompok['data'] === []): ?><p class="empty"><?= h($kelompok['kosong']) ?></p><?php else: ?>
                <div class="table-wrap"><table>
                    <thead><tr><th>Hewan</th><th>Foto utama</th><th>Laporan</th><th>Detail</th><th>Status</th></tr></thead>
                    <tbody><?php foreach ($kelompok['data'] as $hewan): ?>
                        <tr>
                            <td>#<?= h($hewan['id_hewan']) ?> <?= h($hewan['nama_hewan'] ?: 'Tanpa nama') ?><br><span class="hint"><?= h($hewan['jenis_hewan']) ?><?= $hewan['ras'] ? ' · ' . h($hewan['ras']) : '' ?></span></td>
                            <td>
                                <?php if ($hewan['foto_path']): ?>
                                    <img class="admin-animal-thumb" src="../<?= h($hewan['foto_path']) ?>" alt="Foto <?= h($hewan['nama_hewan'] ?: $hewan['jenis_hewan']) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="admin-animal-thumb admin-photo-empty">Belum ada foto</span>
                                <?php endif; ?>
                                <form class="animal-photo-form" method="post" enctype="multipart/form-data">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="ubah_foto">
                                    <input type="hidden" name="id_hewan" value="<?= h($hewan['id_hewan']) ?>">
                                    <div class="field">
                                        <label class="hint" for="foto-hewan-<?= h($hewan['id_hewan']) ?>">Unggah atau ganti foto
                                            <input id="foto-hewan-<?= h($hewan['id_hewan']) ?>" type="file" name="foto_hewan" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" required>
                                        </label>
                                        <span class="field-hint">JPEG, PNG, atau WebP · Maks. 5 MB.</span>
                                    </div>
                                    <button type="submit">Simpan foto</button>
                                </form>
                                <?php if ($hewan['foto_path']): ?>
                                    <form method="post" onsubmit="return confirm('Hapus foto hewan ini?');">
                                        <?= csrfField() ?><input type="hidden" name="action" value="hapus_foto">
                                        <input type="hidden" name="id_hewan" value="<?= h($hewan['id_hewan']) ?>">
                                        <button type="submit">Hapus foto</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td>#<?= h($hewan['id_laporan']) ?></td>
                            <td><?= h($hewan['deskripsi'] ?: '—') ?><br><span class="hint"><?= h($hewan['tanggal_rescue'] ?: '') ?></span></td>
                            <td><span class="tag"><?= h($hewan['status_hewan']) ?></span>
                                <form class="status-form" method="post" style="margin-top:10px">
                                    <?= csrfField() ?><input type="hidden" name="action" value="ubah_status"><input type="hidden" name="id_hewan" value="<?= h($hewan['id_hewan']) ?>">
                                    <div class="field"><label class="hint" for="status-hewan-<?= h($hewan['id_hewan']) ?>">Status baru
                                        <select id="status-hewan-<?= h($hewan['id_hewan']) ?>" name="status_baru" required>
                                            <option value="">Pilih status</option>
                                            <?php foreach ($statusHewanDiizinkan as $statusPilihan): ?>
                                                <option value="<?= h($statusPilihan) ?>"><?= h($statusPilihan) ?></option>
                                            <?php endforeach; ?>
                                        </select></label></div><button type="submit">Simpan status</button>
                                </form>
                                <form method="post" onsubmit="return confirm('Hapus data hewan #<?= h($hewan['id_hewan']) ?> secara permanen?');">
                                    <?= csrfField() ?><input type="hidden" name="action" value="hapus_hewan">
                                    <input type="hidden" name="id_hewan" value="<?= h($hewan['id_hewan']) ?>">
                                    <button type="submit">Hapus data</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?></tbody>
                </table></div>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
