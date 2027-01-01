<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\ExcelService;
use App\JenjangConfig;
use App\PeriodService;

class MasterController
{
    // ===================== MATA PELAJARAN MA =====================
    public static function listMapel(): void
    {
        Auth::requireAuth();
        $rows = Database::fetchAll('SELECT * FROM mapel ORDER BY urutan ASC, id ASC');
        Bootstrap::jsonOk($rows);
    }

    public static function saveMapel(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $nama = trim((string)($in['nama'] ?? ''));
        if ($nama === '') Bootstrap::jsonErr('Nama mata pelajaran wajib diisi.', 422);

        $kode = trim((string)($in['kode'] ?? strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $nama), 0, 4))));
        $singkat = trim((string)($in['nama_singkat'] ?? $kode));
        $kelompok = trim((string)($in['kelompok'] ?? 'A'));
        $subKelompok = trim((string)($in['sub_kelompok'] ?? ''));
        $kurikulum = in_array((int)($in['kurikulum_id'] ?? 0), [0, 1, 2], true) ? (int)$in['kurikulum_id'] : 0;
        $jenisNilai = !empty($in['jenis_nilai']) ? 1 : 0;
        $kkm = max(1, min(100, (int)($in['kkm_default'] ?? 75)));
        $aktif = !isset($in['aktif']) || (bool)$in['aktif'] ? 1 : 0;

        if ($id > 0) {
            Database::execute(
                'UPDATE mapel SET kode=?, nama=?, nama_singkat=?, kelompok=?, sub_kelompok=?, kurikulum_id=?, jenis_nilai=?, kkm_default=?, aktif=? WHERE id=?',
                [$kode, $nama, $singkat, $kelompok, $subKelompok, $kurikulum, $jenisNilai, $kkm, $aktif, $id]
            );
            Bootstrap::jsonOk(['id' => $id], 'Mata pelajaran berhasil diperbarui.');
        }

        $maxUrut = (int)Database::fetchValue('SELECT COALESCE(MAX(urutan), 0) FROM mapel');
        $newId = Database::insert(
            'INSERT INTO mapel (kode, nama, nama_singkat, kelompok, sub_kelompok, kurikulum_id, urutan, jenis_nilai, kkm_default, aktif)
             VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$kode, $nama, $singkat, $kelompok, $subKelompok, $kurikulum, $maxUrut + 1, $jenisNilai, $kkm, $aktif]
        );
        Bootstrap::jsonOk(['id' => $newId], 'Mata pelajaran baru berhasil ditambahkan.');
    }

    public static function moveMapel(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $dir = ($in['direction'] ?? 'up') === 'down' ? 'down' : 'up';
        $all = Database::fetchAll('SELECT id, urutan FROM mapel ORDER BY urutan ASC, id ASC');
        $idx = null;
        foreach ($all as $i => $m) {
            if ((int)$m['id'] === $id) {
                $idx = $i;
                break;
            }
        }
        if ($idx === null) Bootstrap::jsonErr('Mapel tidak ditemukan.', 404);
        $swapIdx = $dir === 'up' ? $idx - 1 : $idx + 1;
        if (isset($all[$swapIdx])) {
            $tmp = $all[$idx];
            $all[$idx] = $all[$swapIdx];
            $all[$swapIdx] = $tmp;
            foreach ($all as $pos => $m) {
                Database::execute('UPDATE mapel SET urutan = ? WHERE id = ?', [$pos + 1, $m['id']]);
            }
        }
        self::listMapel();
    }

    public static function deleteMapel(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM mapel WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Mata pelajaran dihapus.');
    }

    // ===================== KELAS / ROMBEL MA =====================
    public static function listKelas(): void
    {
        Auth::requireAuth();
        $sem = Auth::activeSemester();
        $rows = Database::fetchAll(
            'SELECT k.*, g.nama AS walas_nama,
                    (SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.kelas_id = k.id) AS jumlah_siswa,
                    (SELECT COUNT(*) FROM ajar a WHERE a.kelas_id = k.id) AS jumlah_mapel
             FROM kelas k
             LEFT JOIN guru g ON g.id = k.wali_kelas_id
             WHERE k.semester_id = ?
             ORDER BY k.tingkat ASC, k.nama ASC',
            [$sem['id']]
        );
        Bootstrap::jsonOk($rows);
    }

    public static function saveKelas(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $jMeta = JenjangConfig::meta();
        $validTingkat = JenjangConfig::validTingkatValues();

        $id = (int)($in['id'] ?? 0);
        $tingkat = (int)($in['tingkat'] ?? $jMeta['tingkat_default']);
        if (!in_array($tingkat, $validTingkat, true)) {
            Bootstrap::jsonErr("Tingkat kelas {$jMeta['nama_lengkap']} ({$jMeta['kode']}) wajib salah satu dari: " . implode(', ', $validTingkat) . '.', 422);
        }
        $nama = trim((string)($in['nama'] ?? ''));
        if ($nama === '') Bootstrap::jsonErr('Nama kelas wajib diisi.', 422);
        $jurusan = $jMeta['has_jurusan'] ? trim((string)($in['jurusan'] ?? 'Umum')) : '';
        $kurikulum = (int)($in['kurikulum_id'] ?? 2) === 1 ? 1 : 2;
        $walasId = !empty($in['wali_kelas_id']) ? (int)$in['wali_kelas_id'] : null;

        if ($id > 0) {
            Database::execute(
                'UPDATE kelas SET tingkat=?, jurusan=?, nama=?, kurikulum_id=?, wali_kelas_id=? WHERE id=?',
                [$tingkat, $jurusan, $nama, $kurikulum, $walasId, $id]
            );
            Bootstrap::jsonOk(['id' => $id], 'Data kelas berhasil diperbarui.');
        }

        $newId = Database::insert(
            'INSERT INTO kelas (tahun_ajaran_id, semester_id, tingkat, jurusan, nama, kurikulum_id, wali_kelas_id, aktif)
             VALUES (?,?,?,?,?,?,?,1)',
            [$sem['tahun_ajaran_id'], $sem['id'], $tingkat, $jurusan, $nama, $kurikulum, $walasId]
        );
        Bootstrap::jsonOk(['id' => $newId], 'Kelas baru berhasil dibuat.');
    }

    public static function saveKelasBatch(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $jMeta = JenjangConfig::meta();
        $validTingkat = JenjangConfig::validTingkatValues();

        $tingkat = (int)($in['tingkat'] ?? $jMeta['tingkat_default']);
        if (!in_array($tingkat, $validTingkat, true)) {
            Bootstrap::jsonErr("Tingkat kelas {$jMeta['nama_lengkap']} ({$jMeta['kode']}) wajib salah satu dari: " . implode(', ', $validTingkat) . '.', 422);
        }
        $roman = (string)$tingkat;
        foreach ($jMeta['tingkat_list'] as $tl) {
            if ((int)$tl['value'] === $tingkat) {
                $roman = (string)$tl['roman'];
                break;
            }
        }
        $prefix = trim((string)($in['prefix'] ?? ($roman . '-')));
        $jumlah = max(1, min(20, (int)($in['jumlah'] ?? 1)));
        $jurusan = $jMeta['has_jurusan'] ? trim((string)($in['jurusan'] ?? 'Umum')) : '';
        $kurikulum = (int)($in['kurikulum_id'] ?? 2) === 1 ? 1 : 2;

        $created = 0;
        for ($i = 1; $i <= $jumlah; $i++) {
            Database::insert(
                'INSERT INTO kelas (tahun_ajaran_id, semester_id, tingkat, jurusan, nama, kurikulum_id, aktif) VALUES (?,?,?,?,?,?,1)',
                [$sem['tahun_ajaran_id'], $sem['id'], $tingkat, $jurusan, $prefix . $i, $kurikulum]
            );
            $created++;
        }
        Bootstrap::jsonOk(['created' => $created], "{$created} kelas berhasil dibuat sekaligus.");
    }

    public static function deleteKelas(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM kelas WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Kelas dihapus.');
    }

    public static function pindahKelas(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $siswaIds = $in['siswa_ids'] ?? [];
        $kelasTujuan = (int)($in['kelas_tujuan_id'] ?? 0);
        if (empty($siswaIds) || $kelasTujuan <= 0) {
            Bootstrap::jsonErr('Pilih siswa dan kelas tujuan.', 422);
        }
        foreach ($siswaIds as $sid) {
            $sid = (int)$sid;
            Database::execute(
                'INSERT INTO kelas_siswa (kelas_id, siswa_id, semester_id, tahun_ajaran_id)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE kelas_id = VALUES(kelas_id)',
                [$kelasTujuan, $sid, $sem['id'], $sem['tahun_ajaran_id']]
            );
        }
        Bootstrap::jsonOk(null, count($siswaIds) . ' siswa berhasil dipindahkan kelas.');
    }

    public static function pindahSemester(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $sourceSemId = (int)($in['source_semester_id'] ?? 0);
        if ($sourceSemId <= 0 || $sourceSemId === (int)$sem['id']) {
            Bootstrap::jsonErr('Pilih semester sumber yang berbeda dari semester aktif.', 422);
        }
        try {
            $copied = PeriodService::carryForwardSemesterData($sourceSemId, (int)$sem['id']);
            Bootstrap::jsonOk(['kelas_copied' => $copied], 'Data kelas, siswa aktif, jadwal ajar, dan ekstrakurikuler berhasil disalin ke semester aktif.');
        } catch (\Throwable $e) {
            Bootstrap::jsonErr('Gagal pindah semester: ' . $e->getMessage(), 500);
        }
    }

    public static function naikKelas(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $siswaIds = $in['siswa_ids'] ?? [];
        $aksi = trim((string)($in['aksi'] ?? 'naik')); // naik | lulus
        $kelasTujuanId = (int)($in['kelas_tujuan_id'] ?? 0);
        $targetSemId = !empty($in['target_semester_id']) ? (int)$in['target_semester_id'] : (int)$sem['id'];

        if (empty($siswaIds)) {
            Bootstrap::jsonErr('Pilih minimal satu siswa.', 422);
        }
        $targetSem = Database::fetchOne('SELECT * FROM semester WHERE id = ?', [$targetSemId]) ?: $sem;

        Database::begin();
        try {
            if ($aksi === 'lulus') {
                $jMeta = JenjangConfig::meta();
                $alasanLulus = 'Lulus ' . $jMeta['kode'];
                foreach ($siswaIds as $sid) {
                    Database::execute('UPDATE siswa SET status = "lulus", tgl_mutasi = CURDATE(), alasan_mutasi = ? WHERE id = ?', [$alasanLulus, (int)$sid]);
                    Database::execute('UPDATE kelas_siswa SET status_naik = "lulus" WHERE siswa_id = ? AND semester_id = ?', [(int)$sid, $sem['id']]);
                }
                Database::commit();
                Bootstrap::jsonOk(null, count($siswaIds) . " siswa tingkat akhir ({$jMeta['kode']}) berhasil diluluskan ke Data Alumni.");
            } else {
                if ($kelasTujuanId <= 0) {
                    Database::rollback();
                    Bootstrap::jsonErr('Pilih kelas tujuan kenaikan.', 422);
                }
                $kTujuan = Database::fetchOne('SELECT semester_id, tahun_ajaran_id FROM kelas WHERE id = ?', [$kelasTujuanId]);
                $tSemId = $kTujuan ? (int)$kTujuan['semester_id'] : (int)$targetSem['id'];
                $tTaId = $kTujuan ? (int)$kTujuan['tahun_ajaran_id'] : (int)$targetSem['tahun_ajaran_id'];
                foreach ($siswaIds as $sid) {
                    Database::execute('UPDATE kelas_siswa SET status_naik = "naik" WHERE siswa_id = ? AND semester_id = ?', [(int)$sid, $sem['id']]);
                    Database::execute(
                        'INSERT INTO kelas_siswa (kelas_id, siswa_id, semester_id, tahun_ajaran_id)
                         VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE kelas_id = VALUES(kelas_id)',
                        [$kelasTujuanId, (int)$sid, $tSemId, $tTaId]
                    );
                }
                Database::commit();
                Bootstrap::jsonOk(null, count($siswaIds) . ' siswa berhasil dinaikkan ke kelas tujuan.');
            }
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal memproses kenaikan kelas: ' . $e->getMessage(), 500);
        }
    }

    // ===================== GURU =====================
    public static function listGuru(): void
    {
        Auth::requireOperator();
        $rows = Database::fetchAll(
            'SELECT id, nuptk, nip, nama, jk, tempat_lahir, tgl_lahir, pendidikan, hp, email, username, foto, aktif, created_at
             FROM guru ORDER BY nama ASC'
        );
        Bootstrap::jsonOk($rows);
    }

    public static function saveGuru(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $nama = trim((string)($in['nama'] ?? ''));
        $username = trim((string)($in['username'] ?? ''));
        if ($nama === '' || $username === '') {
            Bootstrap::jsonErr('Nama guru dan username wajib diisi.', 422);
        }
        $dupUser = Database::fetchOne('SELECT id FROM guru WHERE username = ? AND id <> ?', [$username, $id]);
        if ($dupUser) {
            Bootstrap::jsonErr("Username '{$username}' sudah digunakan oleh guru lain.", 422);
        }
        $dupOp = Database::fetchOne('SELECT id FROM users_operator WHERE username = ?', [$username]);
        if ($dupOp) {
            Bootstrap::jsonErr("Username '{$username}' sudah dipakai oleh akun Operator. Akun Guru tidak boleh memakai username Operator.", 422);
        }
        $jk = strtoupper(trim((string)($in['jk'] ?? 'L'))) === 'P' ? 'P' : 'L';
        $password = (string)($in['password'] ?? '');
        $tglLahir = !empty($in['tgl_lahir']) ? (string)$in['tgl_lahir'] : null;

        if ($id > 0) {
            if ($password !== '') {
                if (strlen($password) < 6) Bootstrap::jsonErr('Password baru minimal 6 karakter.', 422);
                Database::execute(
                    'UPDATE guru SET nuptk=?, nip=?, nama=?, jk=?, tempat_lahir=?, tgl_lahir=?, pendidikan=?, hp=?, email=?, username=?, password_hash=? WHERE id=?',
                    [
                        trim((string)($in['nuptk'] ?? '')), trim((string)($in['nip'] ?? '')), $nama, $jk,
                        trim((string)($in['tempat_lahir'] ?? '')), $tglLahir, trim((string)($in['pendidikan'] ?? '')),
                        trim((string)($in['hp'] ?? '')), trim((string)($in['email'] ?? '')), $username,
                        password_hash($password, PASSWORD_BCRYPT), $id,
                    ]
                );
            } else {
                Database::execute(
                    'UPDATE guru SET nuptk=?, nip=?, nama=?, jk=?, tempat_lahir=?, tgl_lahir=?, pendidikan=?, hp=?, email=?, username=? WHERE id=?',
                    [
                        trim((string)($in['nuptk'] ?? '')), trim((string)($in['nip'] ?? '')), $nama, $jk,
                        trim((string)($in['tempat_lahir'] ?? '')), $tglLahir, trim((string)($in['pendidikan'] ?? '')),
                        trim((string)($in['hp'] ?? '')), trim((string)($in['email'] ?? '')), $username, $id,
                    ]
                );
            }
            Bootstrap::jsonOk(['id' => $id], 'Data guru diperbarui.');
        }

        $passFinal = $password !== '' ? $password : '123456';
        $newId = Database::insert(
            'INSERT INTO guru (nuptk, nip, nama, jk, tempat_lahir, tgl_lahir, pendidikan, hp, email, username, password_hash, aktif)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,1)',
            [
                trim((string)($in['nuptk'] ?? '')), trim((string)($in['nip'] ?? '')), $nama, $jk,
                trim((string)($in['tempat_lahir'] ?? '')), $tglLahir, trim((string)($in['pendidikan'] ?? '')),
                trim((string)($in['hp'] ?? '')), trim((string)($in['email'] ?? '')), $username,
                password_hash($passFinal, PASSWORD_BCRYPT),
            ]
        );
        Bootstrap::jsonOk(['id' => $newId], 'Guru baru berhasil ditambahkan (password default jika kosong: 123456).');
    }

    public static function toggleGuruAktif(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        Database::execute('UPDATE guru SET aktif = IF(aktif=1, 0, 1) WHERE id = ?', [$id]);
        Bootstrap::jsonOk(null, 'Status guru berhasil diubah.');
    }

    public static function deleteGuru(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM guru WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Data guru dihapus.');
    }

    public static function downloadTemplateGuru(): void
    {
        Auth::requireOperator();
        ExcelService::streamXlsx(ExcelService::buildTemplateGuru(), 'template_guru_madrapts.xlsx');
    }

    public static function importGuruExcel(): void
    {
        Auth::requireOperator();
        $ss = ExcelService::loadUploadedSpreadsheet('file');
        $existingUsers = array_column(Database::fetchAll('SELECT username FROM guru'), 'username');
        $result = ExcelService::parseGuruExcel($ss, $existingUsers);
        if (!$result['valid']) {
            Bootstrap::jsonErr(
                'Import guru DITOLAK karena ditemukan ' . count($result['errors']) . ' kesalahan format/data.',
                422,
                $result['errors']
            );
        }

        Database::begin();
        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO guru (nuptk, nip, nama, jk, tempat_lahir, tgl_lahir, pendidikan, username, password_hash, aktif)
                 VALUES (?,?,?,?,?,?,?,?,?,1)'
            );
            foreach ($result['rows'] as $g) {
                $stmt->execute([
                    $g['nuptk'], $g['nip'], $g['nama'], $g['jk'], $g['tempat_lahir'],
                    $g['tgl_lahir'], $g['pendidikan'], $g['username'], password_hash($g['password'], PASSWORD_BCRYPT),
                ]);
            }
            Database::commit();
            Bootstrap::jsonOk(['imported' => count($result['rows'])], count($result['rows']) . ' data guru berhasil diimpor.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan data guru: ' . $e->getMessage(), 500);
        }
    }

    // ===================== PEMBAGIAN MENGAJAR (AJAR) =====================
    public static function listAjar(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $kelasId = (int)($_GET['kelas_id'] ?? 0);
        $sql = 'SELECT a.*, k.nama AS kelas_nama, k.tingkat, k.kurikulum_id, m.nama AS mapel_nama, m.kode AS mapel_kode, m.kelompok, g.nama AS guru_nama
                FROM ajar a
                JOIN kelas k ON k.id = a.kelas_id
                JOIN mapel m ON m.id = a.mapel_id
                JOIN guru g ON g.id = a.guru_id
                WHERE a.semester_id = ?';
        $params = [$sem['id']];
        if ($kelasId > 0) {
            $sql .= ' AND a.kelas_id = ?';
            $params[] = $kelasId;
        }
        $sql .= ' ORDER BY k.tingkat ASC, k.nama ASC, m.urutan ASC';
        Bootstrap::jsonOk(Database::fetchAll($sql, $params));
    }

    public static function saveAjar(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $kelasId = (int)($in['kelas_id'] ?? 0);
        $mapelId = (int)($in['mapel_id'] ?? 0);
        $guruId = (int)($in['guru_id'] ?? 0);
        $jtm = max(1, min(40, (int)($in['jtm'] ?? 2)));
        $kkm = max(1, min(100, (int)($in['kkm'] ?? 75)));
        $bHarian = max(0, min(100, (int)($in['bobot_harian'] ?? 60)));
        $bPts = max(0, min(100, (int)($in['bobot_pts'] ?? 40)));

        if ($kelasId <= 0 || $mapelId <= 0 || $guruId <= 0) {
            Bootstrap::jsonErr('Kelas, Mata Pelajaran, dan Guru wajib dipilih.', 422);
        }
        if ($bHarian + $bPts <= 0) {
            Bootstrap::jsonErr('Total bobot Harian/Sumatif dan PTS/STS tidak boleh 0.', 422);
        }

        if ($id > 0) {
            Database::execute(
                'UPDATE ajar SET kelas_id=?, mapel_id=?, guru_id=?, jtm=?, kkm=?, bobot_harian=?, bobot_pts=? WHERE id=?',
                [$kelasId, $mapelId, $guruId, $jtm, $kkm, $bHarian, $bPts, $id]
            );
            Bootstrap::jsonOk(['id' => $id], 'Data mengajar diperbarui.');
        }

        Database::execute(
            'INSERT INTO ajar (kelas_id, mapel_id, guru_id, semester_id, tahun_ajaran_id, jtm, bobot_harian, bobot_pts, kkm)
             VALUES (?,?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE guru_id=VALUES(guru_id), jtm=VALUES(jtm), kkm=VALUES(kkm), bobot_harian=VALUES(bobot_harian), bobot_pts=VALUES(bobot_pts)',
            [$kelasId, $mapelId, $guruId, $sem['id'], $sem['tahun_ajaran_id'], $jtm, $bHarian, $bPts, $kkm]
        );
        Bootstrap::jsonOk(null, 'Penugasan mengajar berhasil disimpan.');
    }

    public static function deleteAjar(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM ajar WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Data mengajar dihapus.');
    }

    public static function toggleLockNilai(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        Database::execute('UPDATE ajar SET lock_nilai = IF(lock_nilai=1, 0, 1) WHERE id = ?', [$ajarId]);
        Bootstrap::jsonOk(null, 'Status kunci nilai berhasil diubah.');
    }

    // ===================== EKSTRAKURIKULER =====================
    public static function listEkskul(): void
    {
        Auth::requireAuth();
        $sem = Auth::activeSemester();
        $rows = Database::fetchAll(
            'SELECT e.*, g.nama AS pembina_nama,
                    (SELECT COUNT(*) FROM ekstrakurikuler_nilai en WHERE en.ekstrakurikuler_id = e.id) AS jumlah_peserta
             FROM ekstrakurikuler e
             LEFT JOIN guru g ON g.id = e.pembina_guru_id
             WHERE e.semester_id = ?
             ORDER BY e.nama ASC',
            [$sem['id']]
        );
        Bootstrap::jsonOk($rows);
    }

    public static function saveEkskul(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $nama = trim((string)($in['nama'] ?? ''));
        $pembina = !empty($in['pembina_guru_id']) ? (int)$in['pembina_guru_id'] : null;
        if ($nama === '') Bootstrap::jsonErr('Nama ekstrakurikuler wajib diisi.', 422);

        if ($id > 0) {
            Database::execute('UPDATE ekstrakurikuler SET nama=?, pembina_guru_id=? WHERE id=?', [$nama, $pembina, $id]);
            Bootstrap::jsonOk(['id' => $id], 'Ekstrakurikuler diperbarui.');
        }
        $newId = Database::insert('INSERT INTO ekstrakurikuler (semester_id, nama, pembina_guru_id, aktif) VALUES (?,?,?,1)', [$sem['id'], $nama, $pembina]);
        Bootstrap::jsonOk(['id' => $newId], 'Ekstrakurikuler ditambahkan.');
    }

    public static function deleteEkskul(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM ekstrakurikuler WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Ekstrakurikuler dihapus.');
    }

    public static function downloadTemplateEkskul(): void
    {
        Auth::requireOperator();
        ExcelService::streamXlsx(ExcelService::buildTemplateEkskulMaster(), 'template_ekstrakurikuler_madrapts.xlsx');
    }

    public static function importEkskulExcel(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $ss = ExcelService::loadUploadedSpreadsheet('file');
        $gurus = Database::fetchAll('SELECT id, username FROM guru WHERE aktif = 1');
        $guruMap = [];
        foreach ($gurus as $g) $guruMap[$g['username']] = (int)$g['id'];

        $res = ExcelService::parseEkskulMasterExcel($ss, $guruMap);
        if (!$res['valid']) {
            Bootstrap::jsonErr('Import ekstrakurikuler DITOLAK karena ada ' . count($res['errors']) . ' kesalahan.', 422, $res['errors']);
        }
        Database::begin();
        try {
            $stmt = Database::pdo()->prepare('INSERT INTO ekstrakurikuler (semester_id, nama, pembina_guru_id, aktif) VALUES (?,?,?,1)');
            foreach ($res['rows'] as $row) {
                $stmt->execute([$sem['id'], $row['nama'], $row['pembina_guru_id']]);
            }
            Database::commit();
            Bootstrap::jsonOk(['imported' => count($res['rows'])], count($res['rows']) . ' ekstrakurikuler berhasil diimpor.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan ekstrakurikuler: ' . $e->getMessage(), 500);
        }
    }

    // ===================== KKM TINGKAT / KKTP =====================
    public static function listKkm(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $jMeta = JenjangConfig::meta();
        $validTingkat = JenjangConfig::validTingkatValues();
        $tingkat = (int)($_GET['tingkat'] ?? $jMeta['tingkat_default']);
        if (!in_array($tingkat, $validTingkat, true)) {
            $tingkat = (int)$jMeta['tingkat_default'];
        }
        $rows = Database::fetchAll(
            'SELECT m.id AS mapel_id, m.kode, m.nama AS mapel_nama, m.kelompok, m.kkm_default,
                    COALESCE(kt.kkm, m.kkm_default) AS kkm,
                    COALESCE(kt.predikat_a, 92) AS predikat_a,
                    COALESCE(kt.predikat_b, 83) AS predikat_b,
                    COALESCE(kt.predikat_c, COALESCE(kt.kkm, m.kkm_default)) AS predikat_c
             FROM mapel m
             LEFT JOIN kkm_tingkat kt ON kt.mapel_id = m.id AND kt.semester_id = ? AND kt.tingkat = ?
             WHERE m.aktif = 1
             ORDER BY m.urutan ASC',
            [$sem['id'], $tingkat]
        );
        Bootstrap::jsonOk($rows);
    }

    public static function saveKkm(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $jMeta = JenjangConfig::meta();
        $validTingkat = JenjangConfig::validTingkatValues();
        $tingkat = (int)($in['tingkat'] ?? $jMeta['tingkat_default']);
        if (!in_array($tingkat, $validTingkat, true)) {
            Bootstrap::jsonErr("Tingkat KKM tidak valid untuk {$jMeta['kode']}.", 422);
        }
        $items = $in['items'] ?? [];
        if (empty($items)) Bootstrap::jsonErr('Data KKM kosong.', 422);

        Database::begin();
        try {
            foreach ($items as $it) {
                $mid = (int)($it['mapel_id'] ?? 0);
                $kkm = max(1, min(100, (int)($it['kkm'] ?? 75)));
                $pa = max(1, min(100, (int)($it['predikat_a'] ?? 92)));
                $pb = max(1, min(100, (int)($it['predikat_b'] ?? 83)));
                $pc = max(1, min(100, (int)($it['predikat_c'] ?? $kkm)));
                if ($mid <= 0) continue;
                Database::execute(
                    'INSERT INTO kkm_tingkat (semester_id, tingkat, mapel_id, kkm, predikat_a, predikat_b, predikat_c)
                     VALUES (?,?,?,?,?,?,?)
                     ON DUPLICATE KEY UPDATE kkm=VALUES(kkm), predikat_a=VALUES(predikat_a), predikat_b=VALUES(predikat_b), predikat_c=VALUES(predikat_c)',
                    [$sem['id'], $tingkat, $mid, $kkm, $pa, $pb, $pc]
                );
                // Sinkronkan ke tabel ajar pada tingkat & semester aktif
                Database::execute(
                    'UPDATE ajar a JOIN kelas k ON k.id = a.kelas_id SET a.kkm = ? WHERE a.semester_id = ? AND k.tingkat = ? AND a.mapel_id = ?',
                    [$kkm, $sem['id'], $tingkat, $mid]
                );
            }
            Database::commit();
            Bootstrap::jsonOk(null, "KKM / KKTP Tingkat {$tingkat} berhasil disimpan.");
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan KKM: ' . $e->getMessage(), 500);
        }
    }
}
