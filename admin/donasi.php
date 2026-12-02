<?php
require __DIR__ . '/bootstrap.php';

$errors = [];
$statusDonasiDiizinkan = ['Menunggu Konfirmasi', 'Terkonfirmasi', 'Ditolak'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postValue('action');
    $idDonasi = filter_var($_POST['id_donasi'] ?? null, FILTER_VALIDATE_INT);
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!$idDonasi) {
        $errors[] = 'Pilih donasi yang valid.';
    } elseif ($action === 'hapus') {
        try {
            $pdo->beginTransaction();
            $select = $pdo->prepare('SELECT status_konfirmasi FROM donasi WHERE id_donasi = :id FOR UPDATE');
            $select->execute([':id' => $idDonasi]);
            $donasiDitemukan = $select->fetch();
            if (!$donasiDitemukan) {
                $pdo->rollBack();
                $errors[] = 'Donasi tidak ditemukan.';
            } elseif (!in_array($donasiDitemukan['status_konfirmasi'], ['Terkonfirmasi', 'Ditolak'], true)) {
                $pdo->rollBack();
                $errors[] = 'Hanya donasi yang sudah terkonfirmasi atau ditolak yang dapat dihapus.';
            } else {
                $delete = $pdo->prepare(
                    'DELETE FROM donasi WHERE id_donasi = :id AND status_konfirmasi = :status'
                );
                $delete->execute([
                    ':id' => $idDonasi,
                    ':status' => $donasiDitemukan['status_konfirmasi'],
                ]);
                if ($delete->rowCount() !== 1) {
                    $pdo->rollBack();
                    $errors[] = 'Donasi tidak dapat dihapus. Muat ulang halaman lalu coba lagi.';
                } else {
                    $pdo->commit();
                    setFlash('success', 'Donasi berhasil dihapus secara permanen.');
                    redirectTo('donasi.php');
                }
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            logDatabaseError($exception);
            $errors[] = 'Donasi belum berhasil dihapus.';
        }
    } elseif ($action === '' || $action === 'ubah_status') {
        $status = postValue('status_konfirmasi');
        if (!in_array($status, $statusDonasiDiizinkan, true)) {
            $errors[] = 'Pilih status konfirmasi dari daftar yang tersedia.';
        } else {
            try {
                $update = $pdo->prepare('UPDATE donasi SET status_konfirmasi = :status WHERE id_donasi = :id');
                $update->execute([':status' => $status, ':id' => $idDonasi]);
                if ($update->rowCount() === 0) {
                    $check = $pdo->prepare('SELECT id_donasi FROM donasi WHERE id_donasi = :id');
                    $check->execute([':id' => $idDonasi]);
                    if ($check->fetchColumn() === false) {
                        $errors[] = 'Donasi tidak ditemukan.';
                    } else {
                        setFlash('success', 'Status konfirmasi donasi tidak berubah.');
                        redirectTo('donasi.php');
                    }
                } else {
                    setFlash('success', 'Status konfirmasi donasi berhasil diperbarui.');
                    redirectTo('donasi.php');
                }
            } catch (PDOException $exception) {
                logDatabaseError($exception);
                $errors[] = 'Status konfirmasi donasi belum berhasil diperbarui.';
            }
        }
    } else {
        $errors[] = 'Aksi formulir tidak dikenali.';
    }
}

$donasi = $pdo->query(
    'SELECT id_donasi, nama_donatur, kontak_donatur, jenis_donasi, nominal, rincian_barang,
            jumlah_barang, satuan_barang, tujuan, waktu_donasi, status_konfirmasi, catatan
     FROM donasi ORDER BY waktu_donasi DESC, id_donasi DESC'
)->fetchAll();
$flash = takeFlash();
$pageTitle = 'Pengelolaan donasi';
$activePage = 'donasi';
require __DIR__ . '/../includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="panel">
    <p>Informasi donatur dan catatan ini hanya dapat dilihat oleh admin.</p>
    <?php if ($donasi === []): ?><p class="empty">Belum ada donasi yang tercatat.</p><?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Waktu / Donatur</th><th>Kontak</th><th>Jenis / Nilai</th><th>Tujuan</th><th>Catatan</th><th>Konfirmasi</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($donasi as $baris): ?>
                <tr>
                    <td>#<?= h($baris['id_donasi']) ?><br><?= h($baris['waktu_donasi']) ?><br><?= h($baris['nama_donatur']) ?></td>
                    <td><?= h($baris['kontak_donatur'] ?: '—') ?></td>
                    <td>
                        <?php if ($baris['jenis_donasi'] === 'Uang'): ?>
                            Uang · Rp <?= h(number_format((float) $baris['nominal'], 2, ',', '.')) ?>
                        <?php else: ?>
                            Barang · <?= h($baris['rincian_barang']) ?><br>
                            <?= h($baris['jumlah_barang']) ?> <?= h($baris['satuan_barang']) ?>
                        <?php endif; ?>
                    </td>
                    <td><?= h($baris['tujuan']) ?></td>
                    <td><?= h($baris['catatan'] ?: '—') ?></td>
                    <td>
                        <form class="status-form" method="post">
                            <?= csrfField() ?><input type="hidden" name="id_donasi" value="<?= h($baris['id_donasi']) ?>">
                            <label class="hint" for="donasi-status-<?= h($baris['id_donasi']) ?>">Status saat ini: <?= h($baris['status_konfirmasi']) ?>
                                <select id="donasi-status-<?= h($baris['id_donasi']) ?>" name="status_konfirmasi" required>
                                    <?php foreach ($statusDonasiDiizinkan as $status): ?>
                                        <option value="<?= h($status) ?>" <?= $baris['status_konfirmasi'] === $status ? 'selected' : '' ?>><?= h($status) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <button type="submit">Simpan status</button>
                        </form>
                    </td>
                    <td>
                        <?php if (in_array($baris['status_konfirmasi'], ['Terkonfirmasi', 'Ditolak'], true)): ?>
                            <form method="post" onsubmit="return confirm('Hapus permanen donasi #<?= h($baris['id_donasi']) ?>? Data yang dihapus tidak dapat dipulihkan.');">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id_donasi" value="<?= h($baris['id_donasi']) ?>">
                                <button type="submit">Hapus permanen</button>
                            </form>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
