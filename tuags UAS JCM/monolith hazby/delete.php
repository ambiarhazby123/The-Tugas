<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

require_post('list.php');
$id = media_id(INPUT_POST);
if (!$id) {
    redirect_with('list.php', 'error', 'Media tidak ditemukan.');
}

$connection = null;
$transaction = false;
try {
    $connection = db();
    $connection->begin_transaction();
    $transaction = true;
    $current = media_row($connection, $id, true);
    if ($current === null) {
        throw new OutOfBoundsException('Media sudah tidak ada di galeri.');
    }
    $connection->execute_query('DELETE FROM multimedia WHERE id = ?', [$id]);
    $connection->commit();
} catch (Throwable $error) {
    if ($transaction) {
        $connection->rollback();
    }
    if ($error instanceof OutOfBoundsException) {
        redirect_with('list.php', 'error', $error->getMessage());
    }
    error_log('Monolith: ' . $error->getMessage());
    redirect_with('list.php', 'error', 'Media gagal dihapus. Silakan coba lagi.');
}

if (!remove_upload($current['file_path'])) {
    redirect_with('list.php', 'warning', 'Media sudah dihapus dari galeri, tetapi file gagal dibersihkan.');
}
redirect_with('list.php', 'success', 'Media berhasil dihapus.');

