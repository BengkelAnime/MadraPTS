<?php
declare(strict_types=1);

namespace App;

use PDO;
use ZipArchive;

/**
 * Backup & Restore Data lengkap (SQL dump + folder uploads + manifest SHA-256)
 * dalam format ZIP yang aman untuk shared hosting PHP 8.x.
 */
class BackupService
{
    public static function createBackup(string $createdBy): array
    {
        if (!class_exists(ZipArchive::class)) {
            Bootstrap::jsonErr('Ekstensi PHP ZipArchive tidak aktif di hosting ini.', 500);
        }
        if (!is_dir(BACKUP_DIR)) {
            mkdir(BACKUP_DIR, 0755, true);
        }

        $pdo = Database::pdo();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        $sql = "-- MadraPTS Database Backup\n-- Created: " . date('c') . "\n\n";
        $sql .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        $counts = [];
        foreach ($tables as $table) {
            if ($table === 'backup_log') continue;
            $create = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";
            $sql .= ($create[1] ?? '') . ";\n\n";

            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
            $counts[$table] = count($rows);
            if (!empty($rows)) {
                $cols = array_map(fn($c) => "`{$c}`", array_keys($rows[0]));
                $colList = implode(', ', $cols);
                foreach ($rows as $row) {
                    $vals = [];
                    foreach ($row as $v) {
                        if ($v === null) {
                            $vals[] = 'NULL';
                        } else {
                            $vals[] = $pdo->quote((string)$v);
                        }
                    }
                    $sql .= "INSERT INTO `{$table}` ({$colList}) VALUES (" . implode(', ', $vals) . ");\n";
                }
                $sql .= "\n";
            }
        }
        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        $sqlSha = hash('sha256', $sql);
        $manifest = [
            'app' => 'madrapts',
            'version' => '1.0.0',
            'created_at' => date('c'),
            'created_by' => $createdBy,
            'database_sql_sha256' => $sqlSha,
            'table_counts' => $counts,
        ];

        $filename = 'backup_madrapts_' . date('Ymd_His') . '.zip';
        $fullPath = BACKUP_DIR . DIRECTORY_SEPARATOR . $filename;

        $zip = new ZipArchive();
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            Bootstrap::jsonErr('Gagal membuat file arsip backup.', 500);
        }
        $zip->addFromString('database.sql', $sql);
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Sertakan folder storage/uploads (logo, foto, TTD)
        if (is_dir(UPLOAD_DIR)) {
            $iter = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(UPLOAD_DIR, \FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iter as $file) {
                if ($file->isFile()) {
                    $rel = 'uploads/' . str_replace('\\', '/', substr($file->getPathname(), strlen(UPLOAD_DIR) + 1));
                    $zip->addFile($file->getPathname(), $rel);
                }
            }
        }
        $zip->close();

        $size = filesize($fullPath) ?: 0;
        $zipSha = hash_file('sha256', $fullPath) ?: '';
        $logId = Database::insert(
            'INSERT INTO backup_log (filename, size_bytes, sha256, created_by) VALUES (?,?,?,?)',
            [$filename, $size, $zipSha, $createdBy]
        );

        return [
            'id' => $logId,
            'filename' => $filename,
            'size_bytes' => $size,
            'sha256' => $zipSha,
            'table_counts' => $counts,
        ];
    }

    public static function restoreFromZip(string $zipPath): array
    {
        if (!class_exists(ZipArchive::class)) {
            Bootstrap::jsonErr('Ekstensi PHP ZipArchive tidak aktif.', 500);
        }
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            Bootstrap::jsonErr('File backup ZIP rusak atau tidak dapat dibuka.', 422);
        }

        $manifestRaw = $zip->getFromName('manifest.json');
        $sqlRaw = $zip->getFromName('database.sql');
        if ($manifestRaw === false || $sqlRaw === false) {
            $zip->close();
            Bootstrap::jsonErr('File ZIP bukan arsip backup MadraPTS yang valid (manifest.json / database.sql tidak ditemukan).', 422);
        }

        $manifest = json_decode($manifestRaw, true);
        if (!is_array($manifest) || ($manifest['app'] ?? '') !== 'madrapts') {
            $zip->close();
            Bootstrap::jsonErr('Manifest backup tidak cocok dengan aplikasi MadraPTS.', 422);
        }

        $expectedSha = (string)($manifest['database_sql_sha256'] ?? '');
        if ($expectedSha !== '' && !hash_equals($expectedSha, hash('sha256', $sqlRaw))) {
            $zip->close();
            Bootstrap::jsonErr('Checksum integritas backup tidak cocok! File backup mungkin korup atau dimodifikasi.', 422);
        }

        $pdo = Database::pdo();
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            Database::execSqlScript($pdo, $sqlRaw);
        } finally {
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            } catch (\Throwable) {
                // ignore
            }
        }

        // Pulihkan file uploads dengan proteksi path traversal
        $restoredFiles = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (!is_string($name) || !str_starts_with($name, 'uploads/') || str_contains($name, '..')) {
                continue;
            }
            $rel = substr($name, strlen('uploads/'));
            if ($rel === '' || str_ends_with($rel, '/')) continue;
            $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $dir = dirname($dest);
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $bytes = $zip->getFromIndex($i);
            if ($bytes !== false) {
                file_put_contents($dest, $bytes);
                $restoredFiles++;
            }
        }
        $zip->close();

        return [
            'manifest' => $manifest,
            'restored_uploads' => $restoredFiles,
        ];
    }
}
