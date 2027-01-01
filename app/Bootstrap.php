<?php
declare(strict_types=1);

namespace App;

define('APP_ROOT', dirname(__DIR__));
define('STORAGE_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
define('CONFIG_FILE', STORAGE_DIR . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php');
define('UPLOAD_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'uploads');
define('BACKUP_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'backups');
define('TEMPLATE_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'templates');

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $rel = substr($class, strlen($prefix));
    $file = APP_ROOT . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $rel) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

$vendorAutoload = APP_ROOT . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
}

class Bootstrap
{
    public static ?array $config = null;

    public static function init(): void
    {
        date_default_timezone_set('Asia/Jakarta');
        ini_set('display_errors', '0');
        error_reporting(E_ALL);

        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                || (($_SERVER['SERVER_PORT'] ?? '') == 443);

            session_name('RDMPTS_SESS');
            session_set_cookie_params([
                'lifetime' => 86400 * 7,
                'path' => self::basePath() . '/',
                'httponly' => true,
                'secure' => $isHttps,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function basePath(): string
    {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $scriptDir = rtrim($scriptDir, '/');
        return $scriptDir === '' ? '' : $scriptDir;
    }

    public static function isInstalled(): bool
    {
        if (!is_file(CONFIG_FILE)) {
            return false;
        }
        $cfg = self::config();
        return !empty($cfg['installed']) && !empty($cfg['db']['database']);
    }

    public static function config(): array
    {
        if (self::$config === null) {
            if (is_file(CONFIG_FILE)) {
                $loaded = require CONFIG_FILE;
                self::$config = is_array($loaded) ? $loaded : [];
            } else {
                self::$config = [];
            }
        }
        return self::$config;
    }

    public static function resetConfigCache(): void
    {
        self::$config = null;
    }

    public static function jsonOk(mixed $data = null, string $message = 'OK', int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function jsonErr(string $message, int $code = 400, mixed $errors = null): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        $payload = [
            'success' => false,
            'message' => $message,
        ];
        if ($errors !== null) {
            $payload['errors'] = $errors;
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function getInput(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            if ($raw === false || trim($raw) === '') {
                return [];
            }
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        return $_POST;
    }

    public static function safeUploadImage(string $field, string $subdir, string $prefix = 'img'): ?string
    {
        if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $file = $_FILES[$field];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            self::jsonErr('Upload gambar gagal (kode error: ' . $file['error'] . ').', 400);
        }
        if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
            self::jsonErr('Ukuran file gambar maksimal 3 MB.', 400);
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            self::jsonErr('Format gambar harus PNG, JPG, atau WEBP.', 400);
        }
        $dir = UPLOAD_DIR . DIRECTORY_SEPARATOR . $subdir;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $filename = $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
        $dest = $dir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            self::jsonErr('Gagal menyimpan file upload di server.', 500);
        }
        return 'storage/uploads/' . $subdir . '/' . $filename;
    }
}
