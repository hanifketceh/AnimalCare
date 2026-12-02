<?php
require __DIR__ . '/bootstrap.php';

$errors = [];
$statusLaporanDiizinkan = [
    'Menunggu Verifikasi',
    'Terverifikasi',
    'Ditolak',
    'Dalam Penanganan',
    'Selesai',
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['id_laporan'] ?? null, FILTER_VALIDATE_INT);
    $status = postValue('status_baru');
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!$id) {
        $errors[] = 'Pilih laporan yang valid.';
    } elseif (!in_array($status, $statusLaporanDiizinkan, true)) {
        $errors[] = 'Pilih status laporan dari daftar yang tersedia.';
    } else {
        try {
            $pdo->beginTransaction();
            $select = $pdo->prepare('SELECT status_laporan FROM laporan WHERE id_laporan = :id FOR UPDATE');
            $select->execute([':id' => $id]);
            $oldStatus = $select->fetchColumn();
            if ($oldStatus === false) {
                $pdo->rollBack();
                $errors[] = 'Laporan tidak ditemukan.';
            } elseif ($oldStatus === $status) {
                $pdo->rollBack();
                $errors[] = 'Status baru sama dengan status laporan saat ini.';
            } else {
                $update = $pdo->prepare('UPDATE laporan SET status_laporan = :status WHERE id_laporan = :id');
                $update->execute([':status' => $status, ':id' => $id]);
                $history = $pdo->prepare(
                    'INSERT INTO riwayat_status (id_laporan, status_sebelumnya, status_baru, catatan)
                     VALUES (:id, :lama, :baru, :catatan)'
                );
                $history->execute([':id' => $id, ':lama' => $oldStatus, ':baru' => $status, ':catatan' => 'Status laporan diperbarui.']);
                $pdo->commit();
                setFlash('success', 'Status laporan berhasil diperbarui dan dicatat.');
                redirectTo('daftar_laporan.php');
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            logDatabaseError($exception);
            $errors[] = 'Status laporan belum berhasil diperbarui.';
        }
    }
}

$daftarLaporan = $pdo->query(
    'SELECT id_laporan, nama_pelapor, no_telepon_pelapor, tanggal_laporan,
            alamat_lokasi, kecamatan, kabupaten_kota, status_laporan
     FROM laporan ORDER BY id_laporan DESC'
)->fetchAll();
$flash = takeFlash();
$pageTitle = 'Daftar laporan rescue';
$activePage = 'laporan';
require __DIR__ . '/../includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="panel">
    <div class="button-row" style="justify-content:space-between;margin-bottom:16px">
        <p>Daftar laporan yang tersimpan. Perubahan status otomatis masuk ke riwayat.</p>
        <a class="button" href="../laporan.php">Buat laporan</a>
    </div>
    <?php if ($daftarLaporan === []): ?><p class="empty">Belum ada laporan rescue.</p><?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>ID / Tanggal</th><th>Pelapor</th><th>Lokasi</th><th>Status saat ini</th><th>Ubah status</th></tr></thead>
            <tbody><?php foreach ($daftarLaporan as $laporan): ?>
                <tr>
                    <td>#<?= h($laporan['id_laporan']) ?><br><span class="hint"><?= h($laporan['tanggal_laporan']) ?></span></td>
                    <td><?= h($laporan['nama_pelapor']) ?><br><span class="hint"><?= h($laporan['no_telepon_pelapor']) ?></span></td>
                    <td><?= h($laporan['alamat_lokasi']) ?><br><span class="hint"><?= h(trim(($laporan['kecamatan'] ?? '') . ' ' . ($laporan['kabupaten_kota'] ?? ''))) ?></span></td>
                    <td><span class="tag"><?= h($laporan['status_laporan']) ?></span></td>
                    <td><form class="status-form" method="post">
                        <?= csrfField() ?><input type="hidden" name="id_laporan" value="<?= h($laporan['id_laporan']) ?>">
                        <div class="field"><label class="hint" for="status-<?= h($laporan['id_laporan']) ?>">Status baru
                            <select id="status-<?= h($laporan['id_laporan']) ?>" name="status_baru" required>
                                <option value="">Pilih status</option>
                                <?php foreach ($statusLaporanDiizinkan as $statusPilihan): ?>
                                    <option value="<?= h($statusPilihan) ?>"><?= h($statusPilihan) ?></option>
                                <?php endforeach; ?>
                            </select></label></div>
                        <button type="submit">Simpan status</button>
                    </form></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>