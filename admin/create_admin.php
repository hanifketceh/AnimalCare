<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/../includes/admin_setup.php';

$errors = [];
$name = '';
$email = '';
$setupLock = false;
$adminIdsBeforeChange = getAdminUserIds();
$allowlistChanged = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = postValue('nama');
    $email = postValue('email');
    $password = $_POST['password'] ?? null;
    $passwordConfirmation = $_POST['password_confirmation'] ?? null;

    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if (mb_strlen($name) > 100) {
        $errors[] = 'Nama maksimal 100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'Masukkan alamat email yang valid, maksimal 150 karakter.';
    }

    if ($errors === []) {
        $setupLock = acquireAdminSetupLock();
        if ($setupLock === false) {
            $errors[] = 'Proses pembuatan admin sedang dikunci. Coba lagi.';
        } else {
            try {
                $pdo->beginTransaction();
                $lookup = $pdo->prepare(
                    'SELECT id_pengguna, nama, password_hash, status_akun
                     FROM pengguna WHERE email = :email'
                );
                $lookup->execute([':email' => $email]);
                $existingUser = $lookup->fetch();

                if ($existingUser) {
                    if ($existingUser['status_akun'] !== 'Aktif') {
                        throw new DomainException('Akun pengguna ini tidak aktif.');
                    }
                    $userId = (int) $existingUser['id_pengguna'];
                    $name = $existingUser['nama'];
                } else {
                    if ($name === '') {
                        throw new DomainException('Nama wajib diisi untuk membuat akun admin baru.');
                    }
                    if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
                        throw new DomainException('Kata sandi baru harus minimal 12 karakter dan maksimal 72 byte.');
                    }
                    if (!is_string($passwordConfirmation) || !hash_equals($password, $passwordConfirmation)) {
                        throw new DomainException('Konfirmasi kata sandi tidak cocok.');
                    }
                    $insert = $pdo->prepare(
                        "INSERT INTO pengguna (nama, email, password_hash, status_akun)
                         VALUES (:nama, :email, :password_hash, 'Aktif')"
                    );
                    $insert->execute([
                        ':nama' => $name,
                        ':email' => $email,
                        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                    $userId = (int) $pdo->lastInsertId();
                }

                $adminIds = array_values(array_unique([...$adminIdsBeforeChange, $userId]));
                if (!in_array($userId, $adminIdsBeforeChange, true) && !saveAdminUserIds($adminIds)) {
                    throw new RuntimeException('Daftar admin tidak dapat diperbarui.');
                }
                $allowlistChanged = !in_array($userId, $adminIdsBeforeChange, true);
                $pdo->commit();
                setFlash('success', 'Akun ' . $name . ' berhasil ditambahkan sebagai admin.');
                redirectTo('create_admin.php');
            } catch (DomainException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $exception->getMessage();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($allowlistChanged && !saveAdminUserIds($adminIdsBeforeChange)) {
                    error_log('Lampung Animal Care could not restore the admin allowlist.');
                }
                logDatabaseError($exception);
                $errors[] = 'Akun admin belum berhasil dibuat. Email mungkin sudah digunakan.';
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($allowlistChanged && !saveAdminUserIds($adminIdsBeforeChange)) {
                    error_log('Lampung Animal Care could not restore the admin allowlist.');
                }
                error_log('Lampung Animal Care admin creation failed: ' . $exception->getMessage());
                $errors[] = 'Daftar admin belum berhasil disimpan. Periksa izin tulis folder Config.';
            }
        }
    }
}

if (is_resource($setupLock)) {
    flock($setupLock, LOCK_UN);
    fclose($setupLock);
}

$adminIds = getAdminUserIds();
$adminUsers = [];
if ($adminIds !== []) {
    $placeholders = implode(',', array_fill(0, count($adminIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT id_pengguna, nama, email, status_akun
         FROM pengguna WHERE id_pengguna IN ($placeholders)
         ORDER BY nama"
    );
    $stmt->execute($adminIds);
    $adminUsers = $stmt->fetchAll();
}

$flash = takeFlash();
$pageTitle = 'Kelola admin';
$pageEyebrow = 'Akses dashboard';
$activePage = 'admin';
require __DIR__ . '/../includes/header.php';
?>
<?php showFlash($flash); ?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<div class="grid">
    <section class="panel">
        <h2>Tambah admin baru</h2>
        <p>Buat akun baru atau masukkan email pengguna aktif yang sudah terdaftar untuk memberinya akses admin.</p>
        <form method="post">
            <?= csrfField() ?>
            <div class="field"><label>Nama
                <input name="nama" maxlength="100" autocomplete="name" value="<?= h($name) ?>"></label></div>
            <div class="field"><label>Email *
                <input name="email" type="email" maxlength="150" autocomplete="email" required value="<?= h($email) ?>"></label></div>
            <div class="field-grid">
                <div class="field"><label>Kata sandi baru
                    <input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password">
                    <span class="field-hint">Wajib diisi jika membuat akun baru.</span></label></div>
                <div class="field"><label>Konfirmasi kata sandi
                    <input name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password"></label></div>
            </div>
            <button type="submit">Tambahkan admin</button>
        </form>
    </section>
    <section class="panel">
        <h2>Daftar admin</h2>
        <?php if ($adminUsers === []): ?>
            <p class="empty">Belum ada akun admin aktif.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Nama</th><th>Email</th><th>Status</th></tr></thead>
                <tbody><?php foreach ($adminUsers as $admin): ?>
                    <tr><td><?= h($admin['nama']) ?></td><td><?= h($admin['email']) ?></td><td><span class="tag"><?= h($admin['status_akun']) ?></span></td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
