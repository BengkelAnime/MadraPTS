<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\BackupService;
use App\Bootstrap;
use App\Database;

class BackupController
{
    public static function list(): void
    {
        Auth::requireProktorOnly();
        $rows = Database::fetchAll('SELECT * FROM backup_log ORDER BY id DESC');
        foreach ($rows as &$r) {
            $r['exists'] = is_file(BACKUP_DIR . DIRECTORY_SEPARATOR . basename($r['filename']));
        }
        unset($r);
        Bootstrap::jsonOk($rows);
    }

    public static function create(): void
    {
        $me = Auth::requireProktorOnly();
        $res = BackupService::createBackup($me['nama']);
        Bootstrap::jsonOk($res, 'Backup data berhasil dibuat.');
    }

    public static function download(): void
    {
        Auth::requireProktorOnly();
        $file = basename((string)($_GET['filename'] ?? ''));
        $full = BACKUP_DIR . DIRECTORY_SEPARATOR . $file;
        if ($file === '' || !is_file($full)) {
            Bootstrap::jsonErr('File backup tidak ditemukan.', 404);
        }
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($full));
        readfile($full);
        exit;
    }

    public static function restore(): void
    {
        Auth::requireProktorOnly();
        if (!empty($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string)$_FILES['file']['name'], PATHINFO_EXTENSION));
            if ($ext !== 'zip') {
                Bootstrap::jsonErr('File restore wajib berformat .zip.', 422);
            }
            $res = BackupService::restoreFromZip($_FILES['file']['tmp_name']);
            Bootstrap::jsonOk($res, 'Data berhasil dipulihkan dari file backup yang diunggah.');
        }

        $in = Bootstrap::getInput();
        $file = basename((string)($in['filename'] ?? ''));
        $full = BACKUP_DIR . DIRECTORY_SEPARATOR . $file;
        if ($file === '' || !is_file($full)) {
            Bootstrap::jsonErr('Pilih file backup atau unggah arsip .zip terlebih dahulu.', 422);
        }
        $res = BackupService::restoreFromZip($full);
        Bootstrap::jsonOk($res, 'Data berhasil dipulihkan dari backup server.');
    }

    public static function delete(): void
    {
        Auth::requireProktorOnly();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $row = Database::fetchOne('SELECT filename FROM backup_log WHERE id = ?', [$id]);
        if ($row) {
            $full = BACKUP_DIR . DIRECTORY_SEPARATOR . basename($row['filename']);
            if (is_file($full)) {
                @unlink($full);
            }
            Database::execute('DELETE FROM backup_log WHERE id = ?', [$id]);
        }
        Bootstrap::jsonOk(null, 'File backup berhasil dihapus.');
    }
}
