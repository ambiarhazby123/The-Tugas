<?php
declare(strict_types=1);
require_once __DIR__ . '/view.php';

$keyword = $_GET['q'] ?? '';
$keyword = is_string($keyword) && mb_check_encoding($keyword, 'UTF-8') ? mb_substr(trim($keyword), 0, 255, 'UTF-8') : '';
$type = $_GET['type'] ?? 'all';
$type = is_string($type) && isset(CATEGORIES[$type]) ? $type : 'all';

$sql = 'SELECT * FROM multimedia WHERE 1 = 1';
$params = [];
if ($keyword !== '') {
    $sql .= ' AND (INSTR(title, ?) > 0 OR INSTR(description, ?) > 0)';
    $params = [$keyword, $keyword];
}
if ($type !== 'all') {
    $sql .= ' AND file_type LIKE ?';
    $params[] = CATEGORIES[$type][1];
}
$mediaRows = db()->execute_query($sql . ' ORDER BY uploaded_at DESC, id DESC', $params);

$filterUrl = static function (string $targetType) use ($keyword): string {
    $query = [];
    if ($keyword !== '') {
        $query['q'] = $keyword;
    }
    if ($targetType !== 'all') {
        $query['type'] = $targetType;
    }
    return 'list.php' . ($query !== [] ? '?' . http_build_query($query) : '');
};

page_start('gallery', 'Galeri');
?>
<div class="page-heading gallery-heading">
    <div>
        <h1>Galeri <em>arsip</em></h1>
        <p>Telusuri, saring berdasarkan format, dan pratinjau seluruh koleksi di Monolith.</p>
    </div>
    <span class="result-pill"><?= $mediaRows->num_rows ?> berkas</span>
</div>

<section class="gallery-controls" aria-label="Pencarian dan filter galeri">
    <div class="filter-chips" role="navigation" aria-label="Filter kategori">
        <a class="filter-chip<?= $type === 'all' ? ' is-active' : '' ?>" href="<?= e($filterUrl('all')) ?>">Semua</a>
        <?php foreach (CATEGORIES as $key => [$label]): ?>
            <a class="filter-chip<?= $type === $key ? ' is-active' : '' ?>" href="<?= e($filterUrl($key)) ?>">
                <?= icon($key) ?><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form action="list.php" method="get" class="gallery-search" role="search">
        <?php if ($type !== 'all'): ?>
            <input type="hidden" name="type" value="<?= e($type) ?>">
        <?php endif; ?>
        <label class="search-field">
            <?= icon('search') ?>
            <input type="search" name="q" value="<?= e($keyword) ?>" maxlength="255" placeholder="Cari judul atau deskripsi..." aria-label="Cari judul atau deskripsi">
        </label>
        <button class="button subtle" type="submit">Cari</button>
        <?php if ($keyword !== '' || $type !== 'all'): ?>
            <a class="button ghost" href="list.php">Reset</a>
        <?php endif; ?>
    </form>
</section>

<?php if ($mediaRows->num_rows): ?>
    <div class="media-grid">
        <?php foreach ($mediaRows as $media) { media_card($media); } ?>
    </div>
    <?php media_dialogs(); ?>
<?php else: ?>
    <?php empty_state($keyword !== '' || $type !== 'all'); ?>
<?php endif; ?>
<?php page_end(); ?>
