<?php
declare(strict_types=1);

function getAdminUserIds(): array
{
    $allowlistPath = __DIR__ . '/../Config/admin_allowlist.php';
    if (function_exists('opcache_invalidate')) {
        opcache_invalidate($allowlistPath, true);
    }
    $adminIds = require $allowlistPath;

    return is_array($adminIds)
        ? array_values(array_filter($adminIds, static fn (mixed $id): bool => is_int($id) && $id > 0))
        : [];
}

function hasAdminAccount(PDO $pdo): bool
{
    $adminIds = getAdminUserIds();
    if ($adminIds === []) {
        return false;
    }

    $placeholders = implode(',', array_fill(0, count($adminIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT id_pengguna FROM pengguna
         WHERE status_akun = 'Aktif' AND id_pengguna IN ($placeholders)
         LIMIT 1"
    );
    $stmt->execute($adminIds);

    return $stmt->fetchColumn() !== false;
}

function isAdminAuthenticated(): bool
{
    $userId = filter_var($_SESSION['admin_user_id'] ?? null, FILTER_VALIDATE_INT);

    return $userId !== false
        && in_array($userId, getAdminUserIds(), true);
}

function requireAdmin(): void
{
    if (!isAdminAuthenticated()) {
        redirectTo('login.php');
    }
}
