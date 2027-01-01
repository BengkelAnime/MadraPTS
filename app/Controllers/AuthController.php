<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\JenjangConfig;
use App\PeriodService;

class AuthController
{
    private static function applyLoginPeriod(array $in): void
    {
        $semesterId = (int)($in['semester_id'] ?? 0);
        $taId = (int)($in['tahun_ajaran_id'] ?? 0);
        $semJenis = (int)($in['semester_jenis'] ?? 0);

        if ($semesterId > 0) {
            Auth::setActiveSemester($semesterId);
            return;
        }
        if ($taId > 0 && in_array($semJenis, [1, 2], true)) {
            $sem = Database::fetchOne('SELECT id FROM semester WHERE tahun_ajaran_id = ? AND jenis = ? LIMIT 1', [$taId, $semJenis]);
            if ($sem) {
                Auth::setActiveSemester((int)$sem['id']);
            }
        }
    }

    public static function login(): void
    {
        PeriodService::ensureSchemaUpgraded();
        $in = Bootstrap::getInput();
        $username = trim((string)($in['username'] ?? ''));
        $password = (string)($in['password'] ?? '');
        $roleHint = trim((string)($in['role'] ?? 'auto'));

        if ($username === '' || $password === '') {
            Bootstrap::jsonErr('Username dan password wajib diisi.', 422);
        }

        // Cek akun Operator (Proktor / Staf) — Level 1 Puncak
        if ($roleHint === 'auto' || $roleHint === 'operator' || $roleHint === 'proktor') {
            $op = Database::fetchOne(
                'SELECT * FROM users_operator WHERE username = ? AND aktif = 1 LIMIT 1',
                [$username]
            );
            if ($op && password_verify($password, $op['password_hash'])) {
                Auth::setSessionUser([
                    'id' => (int)$op['id'],
                    'username' => $op['username'],
                    'nama' => $op['nama'],
                    'role' => $op['level'], // proktor | staf
                    'foto' => $op['foto'] ?? '',
                ]);
                self::applyLoginPeriod($in);
                $sem = Auth::activeSemester();
                PeriodService::logActivity(
                    $op['level'],
                    (int)$op['id'],
                    $op['nama'],
                    $op['username'],
                    'login',
                    'Login Operator pada Semester ' . $sem['nama'] . ' ' . $sem['tahun_ajaran_nama']
                );
                self::me();
            }
        }

        // Cek akun Guru (Wali Kelas / Guru Mapel / Guru Ekskul) — Level 2 & 3
        if ($roleHint === 'auto' || $roleHint === 'guru') {
            $guru = Database::fetchOne(
                'SELECT * FROM guru WHERE (username = ? OR (nuptk <> "" AND nuptk = ?) OR (nip <> "" AND nip = ?)) AND aktif = 1 LIMIT 1',
                [$username, $username, $username]
            );
            if ($guru && password_verify($password, $guru['password_hash'])) {
                Auth::setSessionUser([
                    'id' => (int)$guru['id'],
                    'username' => $guru['username'],
                    'nama' => $guru['nama'],
                    'role' => 'guru',
                    'foto' => $guru['foto'] ?? '',
                ]);
                self::applyLoginPeriod($in);
                $sem = Auth::activeSemester();
                PeriodService::logActivity(
                    'guru',
                    (int)$guru['id'],
                    $guru['nama'],
                    $guru['username'],
                    'login',
                    'Login Guru pada Semester ' . $sem['nama'] . ' ' . $sem['tahun_ajaran_nama']
                );
                self::me();
            }
        }

        Bootstrap::jsonErr('Username atau password salah, atau akun tidak aktif.', 401);
    }

    public static function logout(): void
    {
        Auth::logout();
        Bootstrap::jsonOk(null, 'Logout berhasil.');
    }

    public static function me(): void
    {
        $user = Auth::requireAuth();
        $sem = Auth::activeSemester();
        $lembaga = Database::fetchOne('SELECT * FROM lembaga LIMIT 1');
        $tahunAjaran = Database::fetchAll('SELECT * FROM tahun_ajaran ORDER BY tahun_mulai DESC, id DESC');
        $semesters = Database::fetchAll(
            'SELECT s.*, ta.nama AS tahun_ajaran_nama FROM semester s JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id ORDER BY ta.tahun_mulai DESC, s.jenis ASC'
        );
        $pengaturanRows = Database::fetchAll('SELECT kunci, nilai FROM pengaturan');
        $pengaturan = [];
        foreach ($pengaturanRows as $r) {
            $pengaturan[$r['kunci']] = $r['nilai'];
        }

        $guruContext = null;
        if ($user['role'] === 'guru') {
            $guruId = (int)$user['id'];
            $semId = (int)$sem['id'];

            // Daftar mapel & kelas yang diampu
            $ajarRows = Database::fetchAll(
                'SELECT a.id AS ajar_id, a.kelas_id, a.mapel_id, a.kirim_pengetahuan, a.kirim_keterampilan, a.kirim_sikap, a.lock_nilai,
                        k.nama AS nama_kelas, k.tingkat, k.jurusan, k.kurikulum_id,
                        m.nama AS nama_mapel, m.kode AS kode_mapel, m.jenis_nilai
                 FROM ajar a
                 JOIN kelas k ON k.id = a.kelas_id
                 JOIN mapel m ON m.id = a.mapel_id
                 WHERE a.guru_id = ? AND a.semester_id = ?
                 ORDER BY m.urutan ASC, k.tingkat ASC, k.nama ASC',
                [$guruId, $semId]
            );

            // Kelompokkan daftar kelas mengajar per mata pelajaran
            $byMapel = [];
            foreach ($ajarRows as $r) {
                $mid = (int)$r['mapel_id'];
                if (!isset($byMapel[$mid])) {
                    $byMapel[$mid] = [
                        'mapel_id' => $mid,
                        'nama_mapel' => $r['nama_mapel'],
                        'kode_mapel' => $r['kode_mapel'],
                        'kelas' => [],
                    ];
                }
                $byMapel[$mid]['kelas'][] = $r;
            }

            $walas = Database::fetchOne(
                'SELECT * FROM kelas WHERE wali_kelas_id = ? AND semester_id = ? LIMIT 1',
                [$guruId, $semId]
            );
            $ekstra = Database::fetchAll(
                'SELECT * FROM ekstrakurikuler WHERE pembina_guru_id = ? AND semester_id = ? AND aktif = 1',
                [$guruId, $semId]
            );
            $p5ra = Database::fetchAll(
                'SELECT p.id AS pembina_id, p.kelas_id, p.kirim, k.nama AS nama_kelas, k.tingkat
                 FROM p5ra_pembina p
                 JOIN kelas k ON k.id = p.kelas_id
                 WHERE p.guru_id = ? AND p.semester_id = ?',
                [$guruId, $semId]
            );
            $kokurikuler = Database::fetchAll(
                'SELECT c.id AS koordinator_id, c.kelas_id, c.kirim, k.nama AS nama_kelas, k.tingkat
                 FROM kokurikuler_koordinator c
                 JOIN kelas k ON k.id = c.kelas_id
                 WHERE c.guru_id = ? AND c.semester_id = ?',
                [$guruId, $semId]
            );

            $roleTags = [];
            if ($walas) $roleTags[] = 'Wali Kelas ' . $walas['nama'];
            if (!empty($ajarRows)) $roleTags[] = 'Guru Mapel (' . count($ajarRows) . ' kelas)';
            if (!empty($ekstra)) $roleTags[] = 'Pembina Ekskul (' . count($ekstra) . ')';
            if (!empty($p5ra)) $roleTags[] = 'Pembina P5RA';
            if (!empty($kokurikuler)) $roleTags[] = 'Koordinator Kokurikuler';
            if (empty($roleTags)) $roleTags[] = 'Guru';

            $guruContext = [
                'level_tier' => $walas ? 2 : 3,
                'level_label' => $walas ? 'Level 2 — Wali Kelas & Guru' : 'Level 3 — Guru Mapel / Ekstrakurikuler',
                'role_tags' => $roleTags,
                'dataajar' => array_values($byMapel),
                'ajar_flat' => $ajarRows,
                'walas' => $walas,
                'ekstra' => $ekstra,
                'p5ra' => $p5ra,
                'kokurikuler' => $kokurikuler,
            ];
        }

        $levelTier = in_array($user['role'], ['proktor', 'staf'], true) ? 1 : ($guruContext['level_tier'] ?? 3);
        $levelLabel = $levelTier === 1
            ? ($user['role'] === 'proktor' ? 'Level 1 — Operator / Proktor Utama' : 'Level 1 — Staf Administrasi')
            : ($guruContext['level_label'] ?? 'Level 3 — Guru');

        Bootstrap::jsonOk([
            'user' => $user,
            'level_tier' => $levelTier,
            'level_label' => $levelLabel,
            'role_tags' => $levelTier === 1 ? [$levelLabel] : ($guruContext['role_tags'] ?? ['Guru']),
            'impersonator' => Auth::impersonator(),
            'lembaga' => $lembaga,
            'jenjang_meta' => JenjangConfig::meta(),
            'semester_aktif' => $sem,
            'tahun_ajaran' => $tahunAjaran,
            'semesters' => $semesters,
            'pengaturan' => $pengaturan,
            'guru_context' => $guruContext,
        ]);
    }

    public static function switchSemester(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $semesterId = (int)($in['semester_id'] ?? 0);
        if ($semesterId <= 0) {
            Bootstrap::jsonErr('Semester tidak valid.', 422);
        }
        $sem = Auth::setActiveSemester($semesterId);
        Bootstrap::jsonOk($sem, 'Berhasil berpindah ke Semester ' . $sem['nama'] . ' ' . $sem['tahun_ajaran_nama']);
    }

    public static function changePassword(): void
    {
        $user = Auth::requireAuth();
        $in = Bootstrap::getInput();
        $old = (string)($in['old_password'] ?? '');
        $new = (string)($in['new_password'] ?? '');
        if (strlen($new) < 6) {
            Bootstrap::jsonErr('Password baru minimal 6 karakter.', 422);
        }
        $table = $user['role'] === 'guru' ? 'guru' : 'users_operator';
        $row = Database::fetchOne("SELECT password_hash FROM {$table} WHERE id = ?", [$user['id']]);
        if (!$row || !password_verify($old, $row['password_hash'])) {
            Bootstrap::jsonErr('Password lama tidak sesuai.', 400);
        }
        Database::execute("UPDATE {$table} SET password_hash = ? WHERE id = ?", [password_hash($new, PASSWORD_BCRYPT), $user['id']]);
        Bootstrap::jsonOk(null, 'Password berhasil diperbarui.');
    }

    public static function impersonate(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $guruId = (int)($in['guru_id'] ?? 0);
        $guru = Database::fetchOne('SELECT * FROM guru WHERE id = ? AND aktif = 1', [$guruId]);
        if (!$guru) {
            Bootstrap::jsonErr('Data guru tidak ditemukan atau non-aktif.', 404);
        }
        Auth::impersonateGuru($guru);
        self::me();
    }

    public static function stopImpersonate(): void
    {
        if (!Auth::stopImpersonating()) {
            Bootstrap::jsonErr('Tidak sedang dalam mode Masuk Sebagai.', 400);
        }
        self::me();
    }

    /**
     * Pencarian global cepat (Ctrl+K) sesuai hirarki akses:
     * - Operator: Siswa, Guru, Kelas, Mapel, Ekstrakurikuler
     * - Wali Kelas / Guru: hanya Kelas/Mapel yang diampu, Ekskul binaan, dan Siswa di kelasnya
     */
    public static function globalSearch(): void
    {
        $user = Auth::requireAuth();
        $sem = Auth::activeSemester();
        $semId = (int)$sem['id'];
        $q = trim((string)($_GET['q'] ?? ''));

        if (mb_strlen($q) < 2) {
            Bootstrap::jsonOk(['siswa' => [], 'guru' => [], 'kelas' => [], 'mapel' => [], 'ekskul' => []]);
        }
        $like = '%' . $q . '%';

        if (in_array($user['role'], ['proktor', 'staf'], true)) {
            $siswa = Database::fetchAll(
                'SELECT s.id, s.nama, s.nis_lokal, s.nisn, s.status, k.nama AS kelas_nama, ks.kelas_id
                 FROM siswa s
                 LEFT JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
                 LEFT JOIN kelas k ON k.id = ks.kelas_id
                 WHERE s.nama LIKE ? OR s.nis_lokal LIKE ? OR s.nisn LIKE ?
                 ORDER BY s.nama ASC LIMIT 8',
                [$semId, $like, $like, $like]
            );
            $guru = Database::fetchAll(
                'SELECT id, nama, username, nuptk, nip, aktif
                 FROM guru
                 WHERE nama LIKE ? OR username LIKE ? OR nuptk LIKE ? OR nip LIKE ?
                 ORDER BY nama ASC LIMIT 6',
                [$like, $like, $like, $like]
            );
            $kelas = Database::fetchAll(
                'SELECT k.id, k.nama, k.tingkat, k.jurusan, g.nama AS walas_nama
                 FROM kelas k LEFT JOIN guru g ON g.id = k.wali_kelas_id
                 WHERE k.semester_id = ? AND (k.nama LIKE ? OR g.nama LIKE ?)
                 ORDER BY k.tingkat ASC, k.nama ASC LIMIT 6',
                [$semId, $like, $like]
            );
            $mapel = Database::fetchAll(
                'SELECT id, kode, nama, kelompok FROM mapel
                 WHERE nama LIKE ? OR kode LIKE ? OR nama_singkat LIKE ?
                 ORDER BY urutan ASC LIMIT 6',
                [$like, $like, $like]
            );
            $ekskul = Database::fetchAll(
                'SELECT e.id, e.nama, g.nama AS pembina_nama
                 FROM ekstrakurikuler e LEFT JOIN guru g ON g.id = e.pembina_guru_id
                 WHERE e.semester_id = ? AND e.nama LIKE ?
                 ORDER BY e.nama ASC LIMIT 5',
                [$semId, $like]
            );
            Bootstrap::jsonOk([
                'siswa' => $siswa,
                'guru' => $guru,
                'kelas' => $kelas,
                'mapel' => $mapel,
                'ekskul' => $ekskul,
            ]);
        }

        // Level 2 & 3 (Guru / Wali Kelas): hanya data yang menjadi wewenangnya
        $guruId = (int)$user['id'];
        $ajar = Database::fetchAll(
            'SELECT a.id AS ajar_id, k.nama AS kelas_nama, m.nama AS mapel_nama, m.kode
             FROM ajar a JOIN kelas k ON k.id = a.kelas_id JOIN mapel m ON m.id = a.mapel_id
             WHERE a.guru_id = ? AND a.semester_id = ? AND (m.nama LIKE ? OR k.nama LIKE ? OR m.kode LIKE ?)
             ORDER BY m.urutan ASC LIMIT 8',
            [$guruId, $semId, $like, $like, $like]
        );
        $ekskul = Database::fetchAll(
            'SELECT id, nama FROM ekstrakurikuler WHERE pembina_guru_id = ? AND semester_id = ? AND nama LIKE ? LIMIT 5',
            [$guruId, $semId, $like]
        );
        $siswa = Database::fetchAll(
            'SELECT DISTINCT s.id, s.nama, s.nis_lokal, s.nisn, k.nama AS kelas_nama
             FROM siswa s
             JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
             JOIN kelas k ON k.id = ks.kelas_id
             WHERE (k.wali_kelas_id = ? OR EXISTS (SELECT 1 FROM ajar a WHERE a.kelas_id = k.id AND a.guru_id = ? AND a.semester_id = ?))
               AND (s.nama LIKE ? OR s.nis_lokal LIKE ? OR s.nisn LIKE ?)
             ORDER BY s.nama ASC LIMIT 8',
            [$semId, $guruId, $guruId, $semId, $like, $like, $like]
        );
        Bootstrap::jsonOk([
            'siswa' => $siswa,
            'guru' => [],
            'kelas' => $ajar,
            'mapel' => [],
            'ekskul' => $ekskul,
        ]);
    }
}
