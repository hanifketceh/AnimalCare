<?php
require __DIR__ . '/includes/bootstrap.php';

$errors = [];
$tujuanDiizinkan = ['Umum', 'Rescue', 'Perawatan', 'Adopsi'];
$jenisDiizinkan = ['Uang', 'Barang'];
$values = array_fill_keys([
    'nama_donatur',
    'kontak_donatur',
    'jenis_donasi',
    'nominal',
    'rincian_barang',
    'jumlah_barang',
    'satuan_barang',
    'tujuan',
    'catatan',
], '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($values as $key => $_) {
        $values[$key] = postValue($key);
    }

    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if ($values['nama_donatur'] === '' || mb_strlen($values['nama_donatur']) > 100) {
        $errors[] = 'Nama donatur wajib diisi dan maksimal 100 karakter.';
    }
    if (mb_strlen($values['kontak_donatur']) > 150) {
        $errors[] = 'Kontak maksimal 150 karakter.';
    }
    if (!in_array($values['jenis_donasi'], $jenisDiizinkan, true)) {
        $errors[] = 'Pilih jenis donasi yang tersedia.';
    }
    if (!in_array($values['tujuan'], $tujuanDiizinkan, true)) {
        $errors[] = 'Pilih tujuan donasi yang tersedia.';
    }
    if (strlen($values['catatan']) > 65535 || strlen($values['rincian_barang']) > 65535) {
        $errors[] = 'Catatan atau rincian barang melebihi kapasitas kolom.';
    }

    $nominal = null;
    $jumlahBarang = null;
    if ($values['jenis_donasi'] === 'Uang') {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $values['nominal'])
            || (float) $values['nominal'] <= 0) {
            $errors[] = 'Donasi uang wajib mencantumkan nominal lebih dari nol, maksimal dua angka desimal.';
        } else {
            $nominal = $values['nominal'];
        }
    } elseif ($values['jenis_donasi'] === 'Barang') {
        if ($values['rincian_barang'] === '') {
            $errors[] = 'Rincian barang wajib diisi untuk donasi barang.';
        }
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $values['jumlah_barang'])
            || (float) $values['jumlah_barang'] <= 0) {
            $errors[] = 'Jumlah barang wajib lebih dari nol, maksimal dua angka desimal.';
        } else {
            $jumlahBarang = $values['jumlah_barang'];
        }
        if ($values['satuan_barang'] === '' || mb_strlen($values['satuan_barang']) > 50) {
            $errors[] = 'Satuan barang wajib diisi dan maksimal 50 karakter.';
        }
    }

    if ($errors === []) {
        try {
            $insert = $pdo->prepare(
                'INSERT INTO donasi
                    (nama_donatur, kontak_donatur, jenis_donasi, nominal, rincian_barang,
                     jumlah_barang, satuan_barang, tujuan, catatan)
                 VALUES
                    (:nama, :kontak, :jenis, :nominal, :rincian, :jumlah, :satuan, :tujuan, :catatan)'
            );
            $insert->execute([
                ':nama' => $values['nama_donatur'],
                ':kontak' => $values['kontak_donatur'] ?: null,
                ':jenis' => $values['jenis_donasi'],
                ':nominal' => $nominal,
                ':rincian' => $values['jenis_donasi'] === 'Barang' ? $values['rincian_barang'] : null,
                ':jumlah' => $jumlahBarang,
                ':satuan' => $values['jenis_donasi'] === 'Barang' ? $values['satuan_barang'] : null,
                ':tujuan' => $values['tujuan'],
                ':catatan' => $values['catatan'] ?: null,
            ]);
            setFlash('success', 'Terima kasih. Donasi Anda sudah dicatat dan menunggu konfirmasi tim.');
            redirectTo('donasi.php');
        } catch (PDOException $exception) {
            logDatabaseError($exception);
            $errors[] = 'Donasi belum berhasil dicatat. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Donasi';
$pageEyebrow = 'Pencatatan donasi shelter';
$activePage = 'donasi';
$flash = takeFlash();
require __DIR__ . '/includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<div class="section-heading">
    <div><p class="section-kicker">Dukungan untuk setiap langkah penyelamatan</p><h2>Pencatatan donasi shelter</h2></div>
    <p>Donasi membantu kebutuhan umum, rescue, perawatan, dan adopsi.</p>
</div>
<div class="donation-layout">
    <section class="panel form-panel">
        <div class="form-section-title"><span>1</span><h3>Informasi donatur</h3></div>
        <form method="post">
            <?= csrfField() ?>
            <div class="field-grid">
                <div class="field"><label>Nama donatur *
                    <input name="nama_donatur" maxlength="100" required value="<?= h($values['nama_donatur']) ?>"></label></div>
                <div class="field"><label>Kontak (opsional)
                    <input name="kontak_donatur" maxlength="150" value="<?= h($values['kontak_donatur']) ?>"></label></div>
                <div class="field"><label>Jenis donasi *
                    <select name="jenis_donasi" required>
                        <option value="">Pilih jenis donasi</option>
                        <?php foreach ($jenisDiizinkan as $jenis): ?>
                            <option value="<?= h($jenis) ?>" <?= $values['jenis_donasi'] === $jenis ? 'selected' : '' ?>><?= h($jenis) ?></option>
                        <?php endforeach; ?>
                    </select></label></div>
                <div class="field"><label>Tujuan donasi *
                    <select name="tujuan" required>
                        <option value="">Pilih tujuan</option>
                        <?php foreach ($tujuanDiizinkan as $tujuan): ?>
                            <option value="<?= h($tujuan) ?>" <?= $values['tujuan'] === $tujuan ? 'selected' : '' ?>><?= h($tujuan) ?></option>
                        <?php endforeach; ?>
                    </select></label></div>
            </div>
            <div class="form-section-title"><span>2</span><h3>Rincian dukungan</h3></div>
            <div class="field-grid">
                <div class="field"><label>Nominal uang (Rp; isi untuk donasi uang)
                    <input name="nominal" type="number" min="0.01" step="0.01" value="<?= h($values['nominal']) ?>"></label></div>
                <div class="field"><label>Rincian barang (isi untuk donasi barang)
                    <textarea name="rincian_barang"><?= h($values['rincian_barang']) ?></textarea></label></div>
                <div class="field"><label>Jumlah barang
                    <input name="jumlah_barang" type="number" min="0.01" step="0.01" value="<?= h($values['jumlah_barang']) ?>"></label></div>
                <div class="field"><label>Satuan barang
                    <input name="satuan_barang" maxlength="50" value="<?= h($values['satuan_barang']) ?>"></label></div>
            </div>
            <div class="field"><label>Catatan (opsional)
                <textarea name="catatan"><?= h($values['catatan']) ?></textarea></label></div>
            <button type="submit">Catat donasi</button>
        </form>
    </section>
    <aside class="info-stack">
        <article class="info-card">
            <img class="info-image" src="assets/images/donation-care.jpg" alt="Relawan merawat anak-anak kucing">
            <p class="section-kicker">Bersama merawat</p>
            <h3>Setiap dukungan berarti</h3>
            <p>Bantuan dapat diarahkan untuk kebutuhan umum, rescue, perawatan, atau adopsi.</p>
        </article>
        <article class="info-card">
            <span class="tag tag-warm">Pencatatan, bukan pembayaran</span>
            <h3>Bagaimana donasi dicatat?</h3>
            <ul class="check-list">
                <li>Pilih apakah dukungan berupa uang atau barang.</li>
                <li>Tentukan tujuan agar tim dapat menindaklanjuti.</li>
                <li>Tim akan menghubungi Anda bila diperlukan untuk konfirmasi.</li>
            </ul>
        </article>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
