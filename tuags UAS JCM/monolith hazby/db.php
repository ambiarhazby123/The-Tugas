<?php
declare(strict_types=1);

const MAX_UPLOAD_BYTES = 20 * 1024 * 1024;
const MAX_DESCRIPTION_LENGTH = 4000;
const STORAGE_PREFIX = 'uploads/monolith/';

function db(): mysqli
{
    static $connection;
    if ($connection === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $password = getenv('MONOLITH_DB_PASSWORD');
        $connection = new mysqli(
            getenv('MONOLITH_DB_HOST') ?: '127.0.0.1',
            getenv('MONOLITH_DB_USER') ?: 'root',
            $password === false ? '' : $password,
            'monolith_archive',
            (int) (getenv('MONOLITH_DB_PORT') ?: 3307)
        );
        $connection->set_charset('utf8mb4');
        $connection->query("SET time_zone = '+07:00'");
    }

    return $connection;
}

function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function session_ready(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        // Cookie paths must match the URL as sent by the browser, including %20.
        $requestPath = explode('?', $_SERVER['REQUEST_URI'], 2)[0];
        $path = substr($requestPath, 0, strrpos($requestPath, '/') + 1);
        session_name('MONOLITHARCHIVE');
        session_set_cookie_params([
            'path' => $path,
            'httponly' => true,
            'samesite' => 'Strict',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
}

function csrf_token(): string
{
    session_ready();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function redirect_with(string $url, string $type, string $message, array $draft = []): never
{
    session_ready();
    $_SESSION['notice'] = ['type' => $type, 'message' => $message];
    unset($_SESSION['draft']);
    if ($draft !== []) {
        $_SESSION['draft'] = ['url' => $url, 'fields' => $draft];
    }
    header('Location: ' . $url, true, 303);
    exit;
}

function upload_limit_bytes(): int
{
    $phpLimit = ini_parse_quantity((string) ini_get('upload_max_filesize'));
    return $phpLimit > 0 ? min($phpLimit, MAX_UPLOAD_BYTES) : MAX_UPLOAD_BYTES;
}

function upload_size_label(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $unit = $bytes >= 1024 * 1024 ? 'MB' : 'KB';
    $divisor = $unit === 'MB' ? 1024 * 1024 : 1024;
    $number = number_format($bytes / $divisor, 2, ',', '');
    return rtrim(rtrim($number, '0'), ',') . ' ' . $unit;
}

function form_error_message(mixed $code): ?string
{
    return match ($code) {
        'session' => 'Sesi formulir tidak valid atau cookie diblokir. Muat ulang halaman, izinkan cookie untuk situs ini, lalu coba lagi.',
        'post-size' => 'Ukuran permintaan melebihi batas PHP XAMPP (' . upload_size_label(ini_parse_quantity((string) ini_get('post_max_size'))) . '). Pilih file yang lebih kecil dan coba lagi.',
        default => null,
    };
}

function require_post(string $returnTo): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . $returnTo, true, 303);
        exit;
    }

    $postLimit = ini_parse_quantity((string) ini_get('post_max_size'));
    if ($postLimit > 0 && $_POST === [] && $_FILES === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $postLimit) {
        $error = 'post-size';
    } else {
        $token = $_POST['csrf'] ?? null;
        if (is_string($token) && hash_equals(csrf_token(), $token)) {
            return;
        }
        $error = 'session';
    }

    // These errors must stay visible even when the browser cannot carry a session.
    $separator = str_contains($returnTo, '?') ? '&' : '?';
    header('Location: ' . $returnTo . $separator . 'form_error=' . $error, true, 303);
    exit;
}

function media_id(int $source): int
{
    return filter_input($source, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
}

function media_row(mysqli $connection, int $id, bool $lock = false): ?array
{
    $sql = 'SELECT * FROM multimedia WHERE id = ?';
    if ($lock) {
        $sql .= ' FOR UPDATE';
    }
    $statement = $connection->execute_query($sql, [$id]);
    return $statement->fetch_assoc();
}

function text_fields(): array
{
    $fields = [];
    foreach (['title', 'description'] as $field) {
        $value = $_POST[$field] ?? '';
        $fields[$field] = is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
    }
    return $fields;
}

function validate_text(array $fields): void
{
    if ($fields['title'] === '' || mb_strlen($fields['title'], 'UTF-8') > 255) {
        throw new DomainException('Judul wajib diisi dan maksimal 255 karakter.');
    }
    if (mb_strlen($fields['description'], 'UTF-8') > MAX_DESCRIPTION_LENGTH) {
        throw new DomainException('Deskripsi maksimal 4.000 karakter.');
    }
}

function store_upload(bool $required): ?array
{
    if (!ini_get('file_uploads') && $required) {
        throw new DomainException('Unggahan file dinonaktifkan di PHP XAMPP.');
    }

    $file = $_FILES['file'] ?? [];
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        if (!$required) {
            return null;
        }
        throw new DomainException('Pilih file yang ingin diunggah.');
    }
    $limit = upload_limit_bytes();
    $limitLabel = upload_size_label($limit);
    if ($error !== UPLOAD_ERR_OK) {
        $message = match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas ' . $limitLabel . '.',
            UPLOAD_ERR_PARTIAL => 'File hanya terkirim sebagian. Pilih kembali file dan ulangi unggahan.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'PHP XAMPP gagal menulis file sementara. Periksa folder sementara XAMPP.',
            UPLOAD_ERR_EXTENSION => 'Unggahan dihentikan oleh konfigurasi PHP XAMPP.',
            default => 'File gagal diterima. Pilih kembali file dan ulangi unggahan.',
        };
        if (in_array($error, [UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION], true)) {
            error_log('Monolith: PHP gagal menerima unggahan, kode ' . $error);
        }
        throw new DomainException($message);
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new DomainException('File sementara unggahan tidak tersedia. Pilih kembali file dan ulangi unggahan.');
    }
    if ($file['size'] < 1) {
        throw new DomainException('File kosong. Pilih file yang berisi data.');
    }
    if ($file['size'] > $limit) {
        throw new DomainException('Ukuran file melebihi batas ' . $limitLabel . '.');
    }

    $formats = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/gif' => ['gif'],
        'image/webp' => ['webp'],
        'video/mp4' => ['mp4'],
        'audio/mpeg' => ['mp3'],
        'audio/wav' => ['wav'],
        'application/pdf' => ['pdf'],
    ];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (in_array($mime, ['audio/x-wav', 'audio/vnd.wave', 'audio/wave'], true)) {
        $mime = 'audio/wav';
    }
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($formats[$mime]) || !in_array($extension, $formats[$mime], true)) {
        throw new DomainException('Isi file tidak sesuai dengan format yang didukung. Pilih file JPG, PNG, GIF, WebP, MP4, MP3, WAV, atau PDF yang valid.');
    }
    if (str_starts_with($mime, 'image/') && @getimagesize($file['tmp_name']) === false) {
        throw new DomainException('File gambar tidak dapat dibaca.');
    }

    $directory = __DIR__ . '/' . STORAGE_PREFIX;
    if ((!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) || is_link(rtrim($directory, '/'))) {
        error_log('Monolith: folder unggahan tidak tersedia: ' . $directory);
        throw new DomainException('Folder unggahan Monolith tidak tersedia. Periksa folder uploads/monolith.');
    }

    $path = STORAGE_PREFIX . bin2hex(random_bytes(16)) . '.' . $formats[$mime][0];
    if (!@move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) {
        error_log('Monolith: file tidak dapat disimpan ke ' . $directory);
        throw new DomainException('File tidak dapat ditulis ke folder uploads/monolith. Periksa izin tulis folder dan ruang penyimpanan.');
    }

    return ['path' => $path, 'mime' => $mime];
}

function upload_path(string $path): bool
{
    return preg_match('#\Auploads/monolith/[a-f0-9]{32}\.(?:jpg|png|gif|webp|mp4|mp3|wav|pdf)\z#', $path) === 1;
}

function remove_upload(string $path): bool
{
    if (!upload_path($path)) {
        return false;
    }

    $file = __DIR__ . '/' . $path;
    if (!is_link(dirname($file)) && (!file_exists($file) || @unlink($file))) {
        return true;
    }

    error_log('Monolith: gagal membersihkan ' . $path);
    return false;
}

set_exception_handler(static function (Throwable $error): void {
    error_log('Monolith: ' . $error->getMessage());
    http_response_code($error instanceof mysqli_sql_exception ? 503 : 500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Gangguan layanan · Monolith</title><link rel="stylesheet" href="style.css">';
    echo '<main class="error-page"><span class="error-badge">503 · Layanan</span><h1>Monolith sedang mengalami gangguan</h1>';
    echo '<p>Pastikan Apache dan MySQL XAMPP aktif, lalu coba muat ulang halaman ini.</p><a class="button primary" href="index.php">Kembali ke Dashboard</a></main></html>';
});
