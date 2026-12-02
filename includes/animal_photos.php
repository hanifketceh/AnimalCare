<?php
declare(strict_types=1);

function storeAnimalPhoto(?array $upload): ?string
{
    if ($upload === null || ($upload['error'] ?? null) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $uploadError = $upload['error'] ?? null;
    if (!is_int($uploadError) || $uploadError !== UPLOAD_ERR_OK) {
        $message = match ($uploadError) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran foto melebihi batas 5 MB.',
            UPLOAD_ERR_PARTIAL => 'Foto hanya terunggah sebagian. Coba pilih ulang file.',
            default => 'Foto gagal diunggah. Coba pilih ulang file.',
        };
        throw new InvalidArgumentException($message);
    }

    $temporaryPath = $upload['tmp_name'] ?? null;
    if (!is_string($temporaryPath) || $temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        throw new InvalidArgumentException('File foto tidak valid. Pilih file gambar lalu coba lagi.');
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false) {
        throw new RuntimeException('Ukuran foto yang diunggah tidak dapat dibaca.');
    }
    if ($fileSize === 0) {
        throw new InvalidArgumentException('File foto kosong. Pilih file gambar lain.');
    }
    if ($fileSize > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ukuran foto maksimal 5 MB.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!is_string($mimeType) || !isset($extensions[$mimeType])) {
        throw new InvalidArgumentException('Format foto harus JPEG, PNG, atau WebP.');
    }

    $uploadDirectory = dirname(__DIR__) . '/uploads/hewan';
    if (!is_dir($uploadDirectory)
        && !mkdir($uploadDirectory, 0755, true)
        && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Folder upload foto hewan tidak dapat dibuat.');
    }

    try {
        $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    } catch (Throwable $exception) {
        throw new RuntimeException('Nama file foto acak tidak dapat dibuat.', 0, $exception);
    }

    $destination = $uploadDirectory . '/' . $fileName;
    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('File foto tidak dapat disimpan ke folder upload.');
    }

    return 'uploads/hewan/' . $fileName;
}

function deleteAnimalPhotoFile(?string $relativePath): bool
{
    if ($relativePath === null || !preg_match(
        '~\Auploads/hewan/[a-f0-9]{32}\.(?:jpg|png|webp)\z~',
        $relativePath
    )) {
        return true;
    }

    $filePath = dirname(__DIR__) . '/' . $relativePath;
    if (!is_file($filePath)) {
        return true;
    }

    if (!unlink($filePath)) {
        error_log('Lampung Animal Care could not remove an unused animal photo: ' . $relativePath);
        return false;
    }

    return true;
}
