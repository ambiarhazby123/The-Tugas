<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$id = media_id(INPUT_POST);
$returnTo = $id ? 'edit.php?id=' . $id : 'list.php';
require_post($returnTo);
if (!$id) {
    redirect_with('list.php', 'error', 'Media tidak ditemukan.');
}

$fields = text_fields();
$upload = null;
$connection = null;
$transaction = false;

try {
    validate_text($fields);
    $connection = db();
    $upload = store_upload(false);
    $connection->begin_transaction();
    $transaction = true;
    $current = media_row($connection, $id, true);
    if ($current === null) {
        throw new OutOfBoundsException('Media tidak ditemukan.');
    }

    $connection->execute_query(
        'UPDATE multimedia SET title = ?, description = ?, file_path = ?, file_type = ? WHERE id = ?',
        [$fields['title'], $fields['description'], $upload['path'] ?? $current['file_path'],
            $upload['mime'] ?? $current['file_type'], $id]
    );
    $connection->commit();
} catch (Throwable $error) {
    if ($transaction) {
        $connection->rollback();
    }
    if ($upload !== null) {
        remove_upload($upload['path']);
    }
    if ($error instanceof OutOfBoundsException) {
        redirect_with('list.php', 'error', $error->getMessage());
    }
    if ($error instanceof DomainException) {
        redirect_with($returnTo, 'error', $error->getMessage(), $fields);
    }
    error_log('Monolith: ' . $error->getMessage());
    redirect_with($returnTo, 'error', 'Perubahan gagal disimpan. Silakan coba lagi.', $fields);
}

if ($upload !== null && !remove_upload($current['file_path'])) {
    redirect_with('list.php', 'warning', 'Media sudah diperbarui, tetapi file lama gagal dihapus.');
}
redirect_with('list.php', 'success', 'Perubahan media berhasil disimpan.');

