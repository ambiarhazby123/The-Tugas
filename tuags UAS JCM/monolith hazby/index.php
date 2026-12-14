<?php
declare(strict_types=1);
require_once __DIR__ . '/view.php';

$connection = db();
$stats = $connection->query(
    "SELECT COUNT(*) AS total,
        COUNT(CASE WHEN file_type LIKE 'image/%' THEN 1 END) AS image,
        COUNT(CASE WHEN file_type LIKE 'video/%' THEN 1 END) AS video,
        COUNT(CASE WHEN file_type LIKE 'audio/%' THEN 1 END) AS audio,
        COUNT(CASE WHEN file_type = 'application/pdf' THEN 1 END) AS pdf
     FROM multimedia"
)->fetch_assoc();
$recent = $connection->query('SELECT * FROM multimedia ORDER BY uploaded_at DESC, id DESC LIMIT 4');

$totalCount = (int) $stats['total'];
$categoryStats = [];
foreach (CATEGORIES as $key => [$label]) {
    $count = (int) $stats[$key];
    $percent = $totalCount > 0 ? round(($count / $totalCount) * 100, 1) : 0;
    $categoryStats[$key] = ['label' => $label, 'count' => $count, 'percent' => $percent];
}

page_start('dashboard', 'Dashboard');
?>
<section class="bento-grid" aria-label="Ringkasan Monolith">
    <div class="bento-tile bento-hero">
        <span class="eyebrow-pill">Digital Media Archive</span>
        <h1 id="dashboard-title">Arsip multimedia <em>terkurasi</em> dalam satu ruang.</h1>
        <p>Simpan, telusuri, dan pratinjau seluruh koleksi gambar, video, audio, serta dokumen PDF dalam satu ruang yang rapi dan cepat.</p>
        <div class="hero-actions">
            <a class="button primary" href="list.php">Jelajahi Galeri <?= icon('arrow') ?></a>
            <a class="button subtle" href="upload.php"><?= icon('plus') ?> Unggah Baru</a>
        </div>
    </div>

    <div class="bento-tile bento-overview">
        <div class="overview-top">
            <span class="stat-icon tone-total"><?= icon('total') ?></span>
            <a class="text-link" href="list.php">Semua berkas <?= icon('arrow-up-right') ?></a>
        </div>
        <div class="overview-metric">
            <span class="overview-label">Total koleksi tersimpan</span>
            <strong data-stat="total"><?= $totalCount ?></strong>
        </div>
        <div class="distribution" aria-label="Distribusi jenis media">
            <div class="distribution-bar" role="presentation">
                <?php if ($totalCount > 0): ?>
                    <?php foreach ($categoryStats as $key => $item): ?>
                        <?php if ($item['count'] > 0): ?>
                            <span class="bar-segment tone-<?= $key ?>" style="width: <?= $item['percent'] ?>%" title="<?= e($item['label']) ?>: <?= $item['count'] ?>"></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="bar-empty"></span>
                <?php endif; ?>
            </div>
            <div class="distribution-legend">
                <?php foreach ($categoryStats as $key => $item): ?>
                    <span class="legend-item"><i class="legend-dot tone-<?= $key ?>"></i><?= e($item['label']) ?> <strong><?= $item['count'] ?></strong></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php foreach ($categoryStats as $key => $item): ?>
        <a class="bento-tile bento-stat tone-<?= $key ?>" href="list.php?type=<?= $key ?>">
            <div class="stat-top">
                <span class="stat-icon tone-<?= $key ?>"><?= icon($key) ?></span>
                <span class="stat-arrow" aria-hidden="true"><?= icon('arrow-up-right') ?></span>
            </div>
            <div class="stat-body">
                <strong data-stat="<?= $key ?>"><?= $item['count'] ?></strong>
                <span class="stat-label"><?= e($item['label']) ?></span>
            </div>
        </a>
    <?php endforeach; ?>
</section>

<section class="dashboard-section" aria-labelledby="recent-title">
    <div class="section-heading">
        <div>
            <h2 id="recent-title">Baru ditambahkan</h2>
            <p class="section-subtitle">Empat berkas terakhir yang masuk ke dalam arsip.</p>
        </div>
        <a class="text-link" href="list.php">Lihat seluruh galeri <?= icon('arrow') ?></a>
    </div>
    <?php if ($recent->num_rows): ?>
        <div class="media-grid recent-grid">
            <?php foreach ($recent as $media) { media_card($media); } ?>
        </div>
        <?php media_dialogs(); ?>
    <?php else: ?>
        <?php empty_state(); ?>
    <?php endif; ?>
</section>
<?php page_end(); ?>
