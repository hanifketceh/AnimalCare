<?php
require __DIR__ . '/bootstrap.php';

$errors = [];
$statusRescueDiizinkan = ['Dalam Proses', 'Selesai', 'Dibatalkan'];
$laporanTersedia = $pdo->query('SELECT id_laporan, nama_pelapor, alamat_lokasi FROM laporan ORDER BY id_laporan DESC')->fetchAll();
$relawanTersedia = $pdo->query('SELECT id_relawan, nama_relawan, status_relawan FROM relawan ORDER BY nama_relawan')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postValue('action');
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif ($action === 'tambah_relawan') {
        $nama = postValue('nama_relawan');
        $telepon = postValue('no_telepon');
        $keahlian = postValue('keahlian');
        $wilayah = postValue('wilayah_penugasan');
        if ($nama === '' || mb_strlen($nama) > 100 || $telepon === '' || mb_strlen($telepon) > 20
            || mb_strlen($keahlian) > 150 || mb_strlen($wilayah) > 150) {
            $errors[] = 'Nama dan nomor telepon wajib diisi; periksa juga batas panjang kolom relawan.';
        } else {
            try {
                $insert = $pdo->prepare(
                    'INSERT INTO relawan (nama_relawan, no_telepon, keahlian, wilayah_penugasan)
                     VALUES (:nama, :telepon, :keahlian, :wilayah)'
                );
                $insert->execute([
                    ':nama' => $nama,
                    ':telepon' => $telepon,
                    ':keahlian' => $keahlian ?: null,
                    ':wilayah' => $wilayah ?: null,
                ]);
                setFlash('success', 'Data relawan berhasil ditambahkan.');
                redirectTo('rescue.php');
            } catch (PDOException $exception) {
                logDatabaseError($exception);
                $errors[] = 'Relawan belum berhasil disimpan.';
            }
        }
    } elseif ($action === 'buat_rescue') {
        $idLaporan = filter_var($_POST['id_laporan'] ?? null, FILTER_VALIDATE_INT);
        $hasil = postValue('hasil_rescue');
        $catatan = postValue('catatan_rescue');
        $relawanIds = $_POST['relawan'] ?? [];
        if (!$idLaporan || !is_array($relawanIds)) {
            $errors[] = 'Pilih laporan yang valid dan periksa daftar relawan.';
        }
        if (strlen($hasil) > 65535 || strlen($catatan) > 65535) {
            $errors[] = 'Hasil atau catatan rescue melebihi kapasitas kolom database.';
        }
        $validatedRelawanIds = [];
        if (is_array($relawanIds)) {
            foreach ($relawanIds as $relawanId) {
                $validatedId = is_string($relawanId) || is_int($relawanId)
                    ? filter_var($relawanId, FILTER_VALIDATE_INT)
                    : false;
                if (!$validatedId) {
                    $errors[] = 'Pilihan relawan tidak valid. Muat ulang halaman lalu pilih kembali relawan.';
                    break;
                }
                $validatedRelawanIds[] = $validatedId;
            }
        }
        $relawanIds = array_values(array_unique($validatedRelawanIds));
        if ($errors === []) {
            try {
                $pdo->beginTransaction();
                $insert = $pdo->prepare('INSERT INTO rescue (id_laporan, hasil_rescue, catatan_rescue) VALUES (:laporan, :hasil, :catatan)');
                $insert->execute([
                    ':laporan' => $idLaporan,
                    ':hasil' => $hasil ?: null,
                    ':catatan' => $catatan ?: null,
                ]);
                $idRescue = (int) $pdo->lastInsertId();
                if ($relawanIds !== []) {
                    $placeholders = implode(',', array_fill(0, count($relawanIds), '?'));
                    $check = $pdo->prepare("SELECT id_relawan FROM relawan WHERE id_relawan IN ($placeholders)");
                    $check->execute($relawanIds);
                    if (count($check->fetchAll(PDO::FETCH_COLUMN)) !== count($relawanIds)) {
                        throw new DomainException('Satu atau lebih relawan yang dipilih tidak tersedia.');
                    }
                    $assignment = $pdo->prepare(
                        'INSERT INTO detail_rescue_relawan (id_rescue, id_relawan, peran_penugasan)
                         VALUES (:rescue, :relawan, :peran)'
                    );
                    foreach ($relawanIds as $idRelawan) {
                        $assignment->execute([':rescue' => $idRescue, ':relawan' => $idRelawan, ':peran' => null]);
                    }
                }
                $status = $pdo->prepare('SELECT status_rescue FROM rescue WHERE id_rescue = :id');
                $status->execute([':id' => $idRescue]);
                $history = $pdo->prepare(
                    'INSERT INTO riwayat_status (id_rescue, status_baru, catatan)
                     VALUES (:rescue, :status, :catatan)'
                );
                $history->execute([
                    ':rescue' => $idRescue,
                    ':status' => $status->fetchColumn(),
                    ':catatan' => 'Penugasan rescue dibuat.',
                ]);
                $pdo->commit();
                setFlash('success', 'Penugasan rescue berhasil disimpan.');
                redirectTo('rescue.php');
            } catch (DomainException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                logDatabaseError($exception);
                $errors[] = 'Penugasan rescue belum berhasil disimpan. Pastikan laporan dan relawan masih tersedia.';
            }
        }
    } elseif ($action === 'ubah_status') {
        $idRescue = filter_var($_POST['id_rescue'] ?? null, FILTER_VALIDATE_INT);
        $statusBaru = postValue('status_baru');
        if (!$idRescue) {
            $errors[] = 'Pilih rescue yang valid.';
        } elseif (!in_array($statusBaru, $statusRescueDiizinkan, true)) {
            $errors[] = 'Pilih status rescue dari daftar yang tersedia.';
        } else {
            try {
                $pdo->beginTransaction();
                $select = $pdo->prepare('SELECT id_laporan, status_rescue FROM rescue WHERE id_rescue = :id FOR UPDATE');
                $select->execute([':id' => $idRescue]);
                $rescue = $select->fetch();
                if (!$rescue) {
                    $pdo->rollBack();
                    $errors[] = 'Penugasan rescue tidak ditemukan.';
                } elseif ($rescue['status_rescue'] === $statusBaru) {
                    $pdo->rollBack();
                    $errors[] = 'Status baru sama dengan status rescue saat ini.';
                } else {
                    $update = $pdo->prepare('UPDATE rescue SET status_rescue = :status WHERE id_rescue = :id');
                    $update->execute([':status' => $statusBaru, ':id' => $idRescue]);
                    $history = $pdo->prepare(
                        'INSERT INTO riwayat_status (id_rescue, status_sebelumnya, status_baru, catatan)
                         VALUES (:rescue, :lama, :baru, :catatan)'
                    );
                    $history->execute([
                        ':rescue' => $idRescue,
                        ':lama' => $rescue['status_rescue'],
                        ':baru' => $statusBaru,
                        ':catatan' => 'Status rescue diperbarui.',
                    ]);
                    $pdo->commit();
                    setFlash('success', 'Status rescue berhasil diperbarui dan dicatat.');
                    redirectTo('rescue.php');
                }
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                logDatabaseError($exception);
                $errors[] = 'Status rescue belum berhasil diperbarui.';
            }
        }
    } else {
        $errors[] = 'Aksi formulir tidak dikenali.';
    }
}

$relawanTersedia = $pdo->query('SELECT id_relawan, nama_relawan, status_relawan FROM relawan ORDER BY nama_relawan')->fetchAll();
$daftarRelawan = $pdo->query('SELECT id_relawan, nama_relawan, no_telepon, keahlian, wilayah_penugasan, status_relawan FROM relawan ORDER BY nama_relawan')->fetchAll();
$daftarRescue = $pdo->query(
    'SELECT r.id_rescue, r.id_laporan, r.tanggal_penugasan, r.tanggal_pelaksanaan, r.status_rescue,
            r.hasil_rescue, GROUP_CONCAT(DISTINCT v.nama_relawan ORDER BY v.nama_relawan SEPARATOR ", ") AS nama_relawan
     FROM rescue r
     LEFT JOIN detail_rescue_relawan d ON d.id_rescue = r.id_rescue
     LEFT JOIN relawan v ON v.id_relawan = d.id_relawan
     GROUP BY r.id_rescue ORDER BY r.id_rescue DESC'
)->fetchAll();
$flash = takeFlash();
$pageTitle = 'Rescue & relawan';
$activePage = 'rescue';
require __DIR__ . '/../includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<div class="grid">
    <section class="panel">
        <h2>Buat penugasan rescue</h2>
        <?php if ($laporanTersedia === []): ?><p class="empty">Tambahkan laporan rescue terlebih dahulu.</p><?php else: ?>
        <form method="post">
            <?= csrfField() ?><input type="hidden" name="action" value="buat_rescue">
            <div class="field"><label>Laporan *
                <select name="id_laporan" required><option value="">Pilih laporan</option>
                    <?php foreach ($laporanTersedia as $laporan): ?><option value="<?= h($laporan['id_laporan']) ?>">
                        #<?= h($laporan['id_laporan']) ?> — <?= h($laporan['nama_pelapor']) ?> · <?= h($laporan['alamat_lokasi']) ?>
                    </option><?php endforeach; ?>
                </select></label></div>
            <div class="field"><label>Relawan yang ditugaskan <span class="hint">(boleh pilih lebih dari satu)</span>
                <select name="relawan[]" multiple size="5">
                    <?php foreach ($relawanTersedia as $relawan): ?><option value="<?= h($relawan['id_relawan']) ?>">
                        <?= h($relawan['nama_relawan']) ?> — <?= h($relawan['status_relawan']) ?>
                    </option><?php endforeach; ?>
                </select></label></div>
            <div class="field"><label>Hasil rescue
                <textarea name="hasil_rescue"></textarea></label></div>
            <div class="field"><label>Catatan rescue
                <textarea name="catatan_rescue"></textarea></label></div>
            <button type="submit">Simpan penugasan</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>Tambah relawan</h2>
        <form method="post">
            <?= csrfField() ?><input type="hidden" name="action" value="tambah_relawan">
            <div class="field-grid">
                <div class="field"><label>Nama relawan *
                    <input name="nama_relawan" maxlength="100" required></label></div>
                <div class="field"><label>Nomor telepon *
                    <input name="no_telepon" type="tel" maxlength="20" required></label></div>
                <div class="field"><label>Keahlian
                    <input name="keahlian" maxlength="150"></label></div>
                <div class="field"><label>Wilayah penugasan
                    <input name="wilayah_penugasan" maxlength="150"></label></div>
            </div>
            <button type="submit">Simpan relawan</button>
        </form>
    </section>
</div>
<section class="panel">
    <h2>Penugasan rescue</h2>
    <?php if ($daftarRescue === []): ?><p class="empty">Belum ada penugasan rescue.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Rescue</th><th>Laporan</th><th>Penugasan</th><th>Relawan</th><th>Hasil</th><th>Status / perubahan</th></tr></thead>
        <tbody><?php foreach ($daftarRescue as $rescue): ?><tr>
            <td>#<?= h($rescue['id_rescue']) ?><br><span class="hint"><?= h($rescue['tanggal_penugasan']) ?></span></td>
            <td>#<?= h($rescue['id_laporan']) ?></td>
            <td><?= h($rescue['tanggal_pelaksanaan'] ?: 'Belum dicatat') ?></td>
            <td><?= h($rescue['nama_relawan'] ?: 'Belum ditugaskan') ?></td>
            <td><?= h($rescue['hasil_rescue'] ?: '—') ?></td>
            <td><span class="tag"><?= h($rescue['status_rescue']) ?></span>
                <form class="status-form" method="post" style="margin-top:10px">
                    <?= csrfField() ?><input type="hidden" name="action" value="ubah_status"><input type="hidden" name="id_rescue" value="<?= h($rescue['id_rescue']) ?>">
                    <div class="field"><label class="hint" for="status-rescue-<?= h($rescue['id_rescue']) ?>">Status baru
                        <select id="status-rescue-<?= h($rescue['id_rescue']) ?>" name="status_baru" required>
                            <option value="">Pilih status</option>
                            <?php foreach ($statusRescueDiizinkan as $statusPilihan): ?>
                                <option value="<?= h($statusPilihan) ?>"><?= h($statusPilihan) ?></option>
                            <?php endforeach; ?>
                        </select></label></div><button type="submit">Simpan status</button>
                </form>
            </td>
        </tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</section>
<section class="panel">
    <h2>Daftar relawan</h2>
    <?php if ($daftarRelawan === []): ?><p class="empty">Belum ada relawan.</p><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Nama</th><th>Telepon</th><th>Keahlian</th><th>Wilayah</th><th>Status</th></tr></thead>
        <tbody><?php foreach ($daftarRelawan as $relawan): ?><tr>
            <td><?= h($relawan['nama_relawan']) ?></td><td><?= h($relawan['no_telepon']) ?></td>
            <td><?= h($relawan['keahlian'] ?: '—') ?></td><td><?= h($relawan['wilayah_penugasan'] ?: '—') ?></td>
            <td><span class="tag"><?= h($relawan['status_relawan']) ?></span></td>
        </tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
