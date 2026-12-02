<?php
declare(strict_types=1);

function acquireAdminSetupLock(): mixed
{
    $projectPath = realpath(__DIR__ . '/..');
    if ($projectPath === false) {
        return false;
    }

    $lockPath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
        . DIRECTORY_SEPARATOR
        . 'lampung-animal-care-admin-setup-'
        . hash('sha256', $projectPath)
        . '.lock';
    $lock = fopen($lockPath, 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) {
            fclose($lock);
        }

        return false;
    }

    return $lock;
}

function saveAdminUserIds(array $adminIds): bool
{
    $adminIds = array_values(array_unique(array_filter(
        array_map('intval', $adminIds),
        static fn (int $id): bool => $id > 0
    )));
    $allowlistPath = __DIR__ . '/../Config/admin_allowlist.php';
    $temporaryPath = tempnam(dirname($allowlistPath), 'admin-allowlist-');
    if ($temporaryPath === false) {
        return false;
    }

    $contents = "<?php\nreturn " . var_export($adminIds, true) . ";\n";
    if (file_put_contents($temporaryPath, $contents, LOCK_EX) === false
        || !chmod($temporaryPath, 0644)
        || !rename($temporaryPath, $allowlistPath)) {
        if (is_file($temporaryPath)) {
            unlink($temporaryPath);
        }

        return false;
    }

    if (function_exists('opcache_invalidate')) {
        opcache_invalidate($allowlistPath, true);
    }

    return true;
}
