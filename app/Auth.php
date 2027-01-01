<?php
declare(strict_types=1);

namespace App;

class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function impersonator(): ?array
    {
        return $_SESSION['impersonator'] ?? null;
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if (!$user) {
            Bootstrap::jsonErr('Sesi berakhir atau belum login. Silakan login kembali.', 401);
        }
        return $user;
    }

    public static function requireOperator(): array
    {
        $user = self::requireAuth();
        if (!in_array($user['role'], ['proktor', 'staf'], true)) {
            Bootstrap::jsonErr('Akses ditolak. Fitur ini khusus Operator / Proktor.', 403);
        }
        return $user;
    }

    public static function requireProktorOnly(): array
    {
        $user = self::requireAuth();
        if ($user['role'] !== 'proktor') {
            Bootstrap::jsonErr('Akses ditolak. Fitur ini khusus Proktor Utama.', 403);
        }
        return $user;
    }

    public static function requireGuru(): array
    {
        $user = self::requireAuth();
        if ($user['role'] !== 'guru') {
            Bootstrap::jsonErr('Akses ditolak. Fitur ini khusus Guru.', 403);
        }
        return $user;
    }

    public static function setSessionUser(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
        unset($_SESSION['impersonator']);
    }

    public static function impersonateGuru(array $guruRow): void
    {
        $operator = self::requireOperator();
        $_SESSION['impersonator'] = $operator;
        $_SESSION['user'] = [
            'id' => (int)$guruRow['id'],
            'username' => $guruRow['username'],
            'nama' => $guruRow['nama'],
            'role' => 'guru',
            'foto' => $guruRow['foto'] ?? '',
        ];
    }

    public static function stopImpersonating(): bool
    {
        if (empty($_SESSION['impersonator'])) {
            return false;
        }
        $_SESSION['user'] = $_SESSION['impersonator'];
        unset($_SESSION['impersonator']);
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
    }

    public static function activeSemester(): array
    {
        PeriodService::ensureSchemaUpgraded();
        $semId = (int)($_SESSION['active_semester_id'] ?? 0);
        if ($semId > 0) {
            $row = Database::fetchOne(
                'SELECT s.*, ta.nama AS tahun_ajaran_nama, ta.tahun_mulai
                 FROM semester s
                 JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id
                 WHERE s.id = ?',
                [$semId]
            );
            if ($row) {
                PeriodService::autoCarryIfEmpty((int)$row['id']);
                return $row;
            }
        }
        $row = Database::fetchOne(
            'SELECT s.*, ta.nama AS tahun_ajaran_nama, ta.tahun_mulai
             FROM semester s
             JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id
             WHERE s.aktif = 1
             ORDER BY s.id DESC LIMIT 1'
        );
        if (!$row) {
            $row = Database::fetchOne(
                'SELECT s.*, ta.nama AS tahun_ajaran_nama, ta.tahun_mulai
                 FROM semester s
                 JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id
                 ORDER BY s.id DESC LIMIT 1'
            );
        }
        if ($row) {
            $_SESSION['active_semester_id'] = (int)$row['id'];
            PeriodService::autoCarryIfEmpty((int)$row['id']);
            return $row;
        }
        Bootstrap::jsonErr('Belum ada Tahun Ajaran / Semester yang dikonfigurasi.', 500);
    }

    public static function setActiveSemester(int $semesterId): array
    {
        $row = Database::fetchOne(
            'SELECT s.*, ta.nama AS tahun_ajaran_nama, ta.tahun_mulai
             FROM semester s
             JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id
             WHERE s.id = ?',
            [$semesterId]
        );
        if (!$row) {
            Bootstrap::jsonErr('Semester tidak ditemukan.', 404);
        }
        $_SESSION['active_semester_id'] = (int)$row['id'];
        PeriodService::autoCarryIfEmpty((int)$row['id']);
        return $row;
    }
}
