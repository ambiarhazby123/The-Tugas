<?php
declare(strict_types=1);
require_once __DIR__ . '/view.php';

$id = media_id(INPUT_GET);
$media = $id ? media_row(db(), $id) : null;
if ($media === null) {
    redirect_with('list.php', 'error', 'Media tidak ditemukan.');
}
page_start('gallery', 'Edit media');
media_form($media);
page_end();

