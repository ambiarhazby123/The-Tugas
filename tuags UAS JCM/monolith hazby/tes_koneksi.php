<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

db()->query('SELECT 1 FROM multimedia LIMIT 0');
header('Content-Type: text/plain; charset=UTF-8');
echo 'Monolith: koneksi database monolith_archive dan tabel multimedia berhasil.';
