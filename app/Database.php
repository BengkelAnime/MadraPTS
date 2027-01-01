<?php
declare(strict_types=1);

namespace App;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }
        $cfg = Bootstrap::config();
        $db = $cfg['db'] ?? null;
        if (!$db) {
            Bootstrap::jsonErr('Konfigurasi database belum ditemukan. Jalankan Setup Wizard terlebih dahulu.', 503);
        }
        self::$pdo = self::connect($db);
        return self::$pdo;
    }

    public static function connect(array $db): PDO
    {
        $host = trim((string)($db['host'] ?? 'localhost'));
        $port = (int)($db['port'] ?? 3306);
        $name = trim((string)($db['database'] ?? ''));
        $user = (string)($db['username'] ?? '');
        $pass = (string)($db['password'] ?? '');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public static function testConnection(array $db): array
    {
        try {
            $pdo = self::connect($db);
            $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
            $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
            return [
                'ok' => true,
                'version' => $version,
                'table_count' => count($tables),
            ];
        } catch (PDOException $e) {
            return [
                'ok' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Memecah skrip SQL menjadi statement terpisah dengan aman (quote-aware & comment-aware).
     * Aman terhadap karakter titik koma (;) dan baris baru di dalam string literal seperti catatan/deskripsi.
     */
    public static function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buf = '';
        $len = strlen($sql);
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inLineComment = false;
        $inBlockComment = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';

            if ($inLineComment) {
                if ($ch === "\n") {
                    $inLineComment = false;
                }
                continue;
            }
            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                }
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                    $inLineComment = true;
                    $i++;
                    continue;
                }
                if ($ch === '#' ) {
                    $inLineComment = true;
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
            }

            if ($ch === "'" && !$inDouble && !$inBacktick) {
                if ($inSingle && $next === "'") {
                    $buf .= "''";
                    $i++;
                    continue;
                }
                if ($i > 0 && $sql[$i - 1] === '\\') {
                    // Hitung backslash beruntun untuk memastikan apakah tanda kutip benar-benar di-escape
                    $bs = 0;
                    for ($k = $i - 1; $k >= 0 && $sql[$k] === '\\'; $k--) $bs++;
                    if ($bs % 2 === 1) {
                        $buf .= $ch;
                        continue;
                    }
                }
                $inSingle = !$inSingle;
                $buf .= $ch;
                continue;
            }

            if ($ch === '"' && !$inSingle && !$inBacktick) {
                if ($i > 0 && $sql[$i - 1] === '\\') {
                    $bs = 0;
                    for ($k = $i - 1; $k >= 0 && $sql[$k] === '\\'; $k--) $bs++;
                    if ($bs % 2 === 1) {
                        $buf .= $ch;
                        continue;
                    }
                }
                $inDouble = !$inDouble;
                $buf .= $ch;
                continue;
            }

            if ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
                $buf .= $ch;
                continue;
            }

            if ($ch === ';' && !$inSingle && !$inDouble && !$inBacktick) {
                $trimmed = trim($buf);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buf = '';
                continue;
            }

            $buf .= $ch;
        }

        $trimmed = trim($buf);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }
        return $statements;
    }

    public static function execSqlScript(PDO $pdo, string $sql): void
    {
        $statements = self::splitSqlStatements($sql);
        foreach ($statements as $stmt) {
            $pdo->exec($stmt);
        }
    }

    public static function runSchemaSql(PDO $pdo, string $sqlPath): void
    {
        if (!is_file($sqlPath)) {
            throw new \RuntimeException('File schema.sql tidak ditemukan.');
        }
        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new \RuntimeException('Gagal membaca schema.sql.');
        }
        self::execSqlScript($pdo, $sql);
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function fetchValue(string $sql, array $params = []): mixed
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public static function insert(string $sql, array $params = []): int
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return (int)self::pdo()->lastInsertId();
    }

    public static function begin(): void
    {
        self::pdo()->beginTransaction();
    }

    public static function commit(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->commit();
        }
    }

    public static function rollback(): void
    {
        if (self::pdo()->inTransaction()) {
            self::pdo()->rollBack();
        }
    }
}
