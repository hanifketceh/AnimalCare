<?php
require __DIR__ . '/bootstrap.php';

$errors = [];
$hewanTersedia = $pdo->query('SELECT id_hewan, nama_hewan, jenis_hewan FROM hewan ORDER BY id_hewan DESC')->fetchAll();
$jenisPerawatan = $pdo->query('SELECT id_jenis_perawatan, nama_jenis_perawatan FROM jenis_perawatan ORDER BY nama_jenis_perawatan')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idHewan = filter_var($_POST['id_hewan'] ?? null, FILTER_VALIDATE_INT);
    $idJenis = filter_var($_POST['id_jenis_perawatan'] ?? null, FILTER_VALIDATE_INT);
    $tindakan = postValue('deskripsi_tindakan');
    $kondisi = postValue('kondisi_hewan');
    $catatan = postValue('catatan');
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if (!$idHewan || !$idJenis || $tindakan === '') {
        $errors[] = 'Hewan, jenis perawatan, dan deskripsi tindakan wajib dipilih atau diisi.';
    }
    if (strlen($tindakan) > 65535 || strlen($kondisi) > 65535 || strlen($catatan) > 65535) {
        $errors[] = 'Salah satu catatan melebihi kapasitas kolom database.';
    }
    if ($errors === []) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO perawatan (id_hewan, id_jenis_perawatan, deskripsi_tindakan, kondisi_hewan, catatan)
                 VALUES (:hewan, :jenis, :tindakan, :kondisi, :catatan)'
            );
            $insert->execute([
                ':hewan' => $idHewan,
                ':jenis' => $idJenis,
                ':tindakan' => $tindakan,
                ':kondisi' => $kondisi ?: null,
                ':catatan' => $catatan ?: null,
            ]);
            setFlash('success', 'Catatan perawatan berhasil disimpan.');
            redirectTo('perawatan.php');
        } catch (PDOException $exception) {
            logDatabaseError($exception);
            $errors[] = 'Catatan perawatan belum berhasil disimpan. Pastikan hewan dan jenis perawatan masih tersedia.';
        }
    }
}

$riwayatPerawatan = $pdo->query(
    'SELECT p.id_perawatan, p.tanggal_perawatan, p.deskripsi_tindakan, p.kondisi_hewan, p.catatan,
            h.id_hewan, h.nama_hewan, h.jenis_hewan, j.nama_jenis_perawatan
     FROM perawatan p
     INNER JOIN hewan h ON h.id_hewan = p.id_hewan
     INNER JOIN jenis_perawatan j ON j.id_jenis_perawatan = p.id_jenis_perawatan
     ORDER BY p.tanggal_perawatan DESC, p.id_perawatan DESC'
)->fetchAll();
$flash = takeFlash();
$pageTitle = 'Catatan perawatan';
$activePage = 'perawatan';
require __DIR__ . '/../includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<div class="grid">
    <section class="panel">
        <h2>Catat perawatan</h2>
        <?php if ($hewanTersedia === [] || $jenisPerawatan === []): ?><p class="empty">Perawatan memerlukan data hewan dan jenis perawatan. Pastikan keduanya sudah tersedia.</p><?php else: ?>
        <form method="post">
            <?= csrfField() ?>
            <div class="field"><label>Hewan *
                <select name="id_hewan" required><option value="">Pilih hewan</option>
                    <?php foreach ($hewanTersedia as $hewan): ?><option value="<?= h($hewan['id_hewan']) ?>">#<?= h($hewan['id_hewan']) ?> — <?= h($hewan['nama_hewan'] ?: $hewan['jenis_hewan']) ?></option><?php endforeach; ?>
                </select></label></div>
            <div class="field"><label>Jenis perawatan *
                <select name="id_jenis_perawatan" required><option value="">Pilih jenis perawatan</option>
                    <?php foreach ($jenisPerawatan as $jenis): ?><option value="<?= h($jenis['id_jenis_perawatan']) ?>"><?= h($jenis['nama_jenis_perawatan']) ?></option><?php endforeach; ?>
                </select></label></div>
            <div class="field"><label>Tindakan yang dilakukan *
                <textarea name="deskripsi_tindakan" required></textarea></label></div>
            <div class="field"><label>Kondisi hewan
                <textarea name="kondisi_hewan"></textarea></label></div>
            <div class="field"><label>Catatan tambahan
                <textarea name="catatan"></textarea></label></div>
            <button type="submit">Simpan catatan</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Riwayat perawatan</h2>
        <?php if ($riwayatPerawatan === []): ?><p class="empty">Belum ada catatan perawatan.</p><?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Hewan</th><th>Jenis perawatan</th><th>Tindakan / kondisi</th></tr></thead>
            <tbody><?php foreach ($riwayatPerawatan as $catatan): ?><tr>
                <td><?= h($catatan['tanggal_perawatan']) ?></td>
                <td>#<?= h($catatan['id_hewan']) ?> <?= h($catatan['nama_hewan'] ?: $catatan['jenis_hewan']) ?></td>
                <td><?= h($catatan['nama_jenis_perawatan']) ?></td>
                <td><?= h($catatan['deskripsi_tindakan']) ?><br><span class="hint"><?= h($catatan['kondisi_hewan'] ?: '') ?></span>
                    <?php if ($catatan['catatan']): ?><br><span class="hint"><?= h($catatan['catatan']) ?></span><?php endif; ?>
                </td>
            </tr><?php endforeach; ?></tbody>
        </table></div><?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
