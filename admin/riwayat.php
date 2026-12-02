<?php
require __DIR__ . '/bootstrap.php';

$riwayat = $pdo->query(
    'SELECT r.id_riwayat, r.id_laporan, r.id_rescue, r.id_hewan, r.id_adopsi,
            r.status_sebelumnya, r.status_baru, r.waktu_perubahan, r.catatan,
            l.nama_pelapor, h.nama_hewan, h.jenis_hewan, a.id_adopsi AS nomor_adopsi
     FROM riwayat_status r
     LEFT JOIN laporan l ON l.id_laporan = r.id_laporan
     LEFT JOIN hewan h ON h.id_hewan = r.id_hewan
     LEFT JOIN adopsi a ON a.id_adopsi = r.id_adopsi
     ORDER BY r.waktu_perubahan DESC, r.id_riwayat DESC'
)->fetchAll();
$pageTitle = 'Riwayat status';
$activePage = 'riwayat';
require __DIR__ . '/../includes/header.php';
?>
<section class="panel">
    <p>Riwayat ini mencatat status awal dan perubahan status laporan, rescue, hewan, serta pengajuan adopsi.</p>
    <?php if ($riwayat === []): ?><p class="empty">Belum ada riwayat status.</p><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Objek terkait</th><th>Perubahan</th><th>Catatan</th></tr></thead>
        <tbody><?php foreach ($riwayat as $baris): ?>
            <tr>
                <td><?= h($baris['waktu_perubahan']) ?></td>
                <td>
                    <?php if ($baris['id_laporan'] !== null): ?>Laporan #<?= h($baris['id_laporan']) ?><?= $baris['nama_pelapor'] ? ' · ' . h($baris['nama_pelapor']) : '' ?><br><?php endif; ?>
                    <?php if ($baris['id_rescue'] !== null): ?>Rescue #<?= h($baris['id_rescue']) ?><br><?php endif; ?>
                    <?php if ($baris['id_hewan'] !== null): ?>Hewan #<?= h($baris['id_hewan']) ?> · <?= h($baris['nama_hewan'] ?: $baris['jenis_hewan']) ?><br><?php endif; ?>
                    <?php if ($baris['id_adopsi'] !== null): ?>Adopsi #<?= h($baris['id_adopsi']) ?><?php endif; ?>
                </td>
                <td><?= h($baris['status_sebelumnya'] ?: '—') ?> → <strong><?= h($baris['status_baru']) ?></strong></td>
                <td><?= h($baris['catatan'] ?: '—') ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
