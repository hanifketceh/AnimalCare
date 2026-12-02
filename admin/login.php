<?php
require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_auth.php';

if (isAdminAuthenticated()) {
    redirectTo('index.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = postValue('email');
    $password = $_POST['password'] ?? '';
    if (!validCsrf()) {
        $errors[] = 'Formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!is_string($password) || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email atau kata sandi tidak valid.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT id_pengguna, nama, password_hash
             FROM pengguna WHERE email = :email AND status_akun = 'Aktif'"
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();
        if ($user && in_array((int) $user['id_pengguna'], getAdminUserIds(), true)
            && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_user_id'] = (int) $user['id_pengguna'];
            $_SESSION['admin_user_name'] = $user['nama'];
            redirectTo('index.php');
        }
        $errors[] = 'Email atau kata sandi tidak valid, atau akun belum memiliki akses admin.';
    }
}

$pageTitle = 'Login admin';
$activePage = '';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($errors !== []): ?><ul class="error-list"><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<section class="panel" style="max-width:520px;margin-inline:auto">
    <p>Masuk dengan akun admin Anda. Setup admin pertama tersedia hanya dari komputer lokal jika belum ada akun admin.</p>
    <p><a href="setup.php">Buka setup admin pertama</a></p>
    <form method="post">
        <?= csrfField() ?>
        <div class="field"><label>Email
            <input name="email" type="email" maxlength="150" autocomplete="username" required></label></div>
        <div class="field"><label>Kata sandi
            <input name="password" type="password" autocomplete="current-password" required></label></div>
        <button type="submit">Masuk</button>
    </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
