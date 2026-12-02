<?php
$localAddresses = ['127.0.0.1', '::1', '::ffff:127.0.0.1'];
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', $localAddresses, true)) {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/admin_setup.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$errors = [];
$name = '';
$email = '';
$setupLock = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = postValue('nama');
    $email = postValue('email');
    $password = $_POST['password'] ?? null;
    $passwordConfirmation = $_POST['password_confirmation'] ?? null;

    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    }
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Nama wajib diisi dan maksimal 100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'Masukkan alamat email yang valid, maksimal 150 karakter.';
    }
    if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72) {
        $errors[] = 'Kata sandi harus minimal 12 karakter dan maksimal 72 byte.';
    }
    if (!is_string($passwordConfirmation) || !is_string($password)
        || !hash_equals($password, $passwordConfirmation)) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if ($errors === []) {
        $setupLock = acquireAdminSetupLock();
        if ($setupLock === false) {
            $errors[] = 'Setup admin sedang tidak dapat dikunci. Muat ulang halaman lalu coba lagi.';
        } elseif (hasAdminAccount($pdo)) {
            $errors[] = 'Setup sudah ditutup karena akun admin telah tersedia.';
        } else {
            $allowlistSaved = false;
            try {
                $pdo->beginTransaction();
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare(
                    "INSERT INTO pengguna (nama, email, password_hash, status_akun)
                     VALUES (:nama, :email, :password_hash, 'Aktif')"
                );
                $insert->execute([
                    ':nama' => $name,
                    ':email' => $email,
                    ':password_hash' => $passwordHash,
                ]);
                $adminId = (int) $pdo->lastInsertId();

                if (!saveAdminUserIds([$adminId])) {
                    throw new RuntimeException('Daftar admin tidak dapat diperbarui.');
                }
                $allowlistSaved = true;
                $pdo->commit();
                setFlash('success', 'Akun admin berhasil dibuat. Silakan masuk.');
                redirectTo('login.php');
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($allowlistSaved && !saveAdminUserIds([])) {
                    error_log('Lampung Animal Care admin setup could not restore the empty admin allowlist.');
                }
                logDatabaseError($exception);
                $errors[] = 'Akun belum berhasil dibuat. Email mungkin sudah digunakan; periksa lalu coba lagi.';
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($allowlistSaved && !saveAdminUserIds([])) {
                    error_log('Lampung Animal Care admin setup could not restore the empty admin allowlist.');
                }
                error_log('Lampung Animal Care admin setup failed: ' . $exception->getMessage());
                $errors[] = 'Setup belum berhasil disimpan. Periksa izin tulis folder Config dan coba lagi.';
            }
        }
    }
}

if (is_resource($setupLock)) {
    flock($setupLock, LOCK_UN);
    fclose($setupLock);
}

$setupAvailable = !hasAdminAccount($pdo);
if (!$setupAvailable) {
    http_response_code(403);
}
$pageTitle = 'Setup admin pertama';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="panel" style="max-width:620px;margin-inline:auto">
    <?php if (!$setupAvailable): ?>
        <p class="notice notice-info">Setup satu kali telah ditutup karena akun admin sudah tersedia.</p>
        <a class="button" href="login.php">Ke halaman login admin</a>
    <?php else: ?>
        <p>Halaman ini hanya dapat dibuka dari komputer lokal dan hanya aktif sebelum admin pertama dibuat. Buat kata sandi unik minimal 12 karakter.</p>
        <form method="post">
            <?= csrfField() ?>
            <div class="field"><label>Nama admin
                <input name="nama" maxlength="100" autocomplete="name" required value="<?= h($name) ?>"></label></div>
            <div class="field"><label>Email
                <input name="email" type="email" maxlength="150" autocomplete="email" required value="<?= h($email) ?>"></label></div>
            <div class="field"><label>Kata sandi
                <input name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label></div>
            <div class="field"><label>Konfirmasi kata sandi
                <input name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label></div>
            <button type="submit">Buat akun admin pertama</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
