<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\ExcelService;
use App\GradeCalculator;

class GuruController
{
    public static function dashboard(): void
    {
        $user = Auth::requireGuru();
        $sem = Auth::activeSemester();
        $guruId = (int)$user['id'];
        $semId = (int)$sem['id'];

        $ajarList = Database::fetchAll(
            'SELECT a.id AS ajar_id, a.kelas_id, a.kkm, a.kirim_pengetahuan, a.kirim_keterampilan, a.kirim_sikap, a.lock_nilai,
                    k.nama AS kelas_nama, k.tingkat, k.kurikulum_id, m.nama AS mapel_nama, m.kode AS mapel_kode,
                    (SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.kelas_id = a.kelas_id) AS total_siswa,
                    (SELECT COUNT(*) FROM nilai_pts_siswa p WHERE p.ajar_id = a.id AND p.nilai_akhir > 0) AS siswa_dinilai
             FROM ajar a
             JOIN kelas k ON k.id = a.kelas_id
             JOIN mapel m ON m.id = a.mapel_id
             WHERE a.guru_id = ? AND a.semester_id = ?
             ORDER BY m.urutan ASC, k.tingkat ASC, k.nama ASC',
            [$guruId, $semId]
        );

        $ekskulList = Database::fetchAll(
            'SELECT e.id, e.nama,
                    (SELECT COUNT(*) FROM ekstrakurikuler_nilai en WHERE en.ekstrakurikuler_id = e.id) AS jumlah_peserta
             FROM ekstrakurikuler e
             WHERE e.pembina_guru_id = ? AND e.semester_id = ? AND e.aktif = 1',
            [$guruId, $semId]
        );

        $walasKelas = Database::fetchOne(
            'SELECT * FROM kelas WHERE wali_kelas_id = ? AND semester_id = ? LIMIT 1',
            [$guruId, $semId]
        );

        $walasSummary = null;
        if ($walasKelas) {
            $kid = (int)$walasKelas['id'];
            $totalSiswa = (int)Database::fetchValue('SELECT COUNT(*) FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id WHERE ks.kelas_id = ? AND s.status = "aktif"', [$kid]);
            $siswaL = (int)Database::fetchValue('SELECT COUNT(*) FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id WHERE ks.kelas_id = ? AND s.status = "aktif" AND s.jk = "L"', [$kid]);
            $siswaP = (int)Database::fetchValue('SELECT COUNT(*) FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id WHERE ks.kelas_id = ? AND s.status = "aktif" AND s.jk = "P"', [$kid]);
            $absenTerisi = (int)Database::fetchValue('SELECT COUNT(*) FROM walas_absen WHERE kelas_id = ? AND semester_id = ?', [$kid, $semId]);
            $catatanTerisi = (int)Database::fetchValue('SELECT COUNT(*) FROM walas_catatan WHERE kelas_id = ? AND semester_id = ? AND TRIM(COALESCE(catatan,"")) <> ""', [$kid, $semId]);

            $progresMapel = Database::fetchAll(
                'SELECT a.id AS ajar_id, m.nama AS mapel_nama, m.kode AS mapel_kode, g.nama AS guru_nama,
                        a.kirim_pengetahuan, a.kirim_keterampilan, a.lock_nilai,
                        (SELECT COUNT(*) FROM nilai_pts_siswa p WHERE p.ajar_id = a.id AND p.nilai_akhir > 0) AS siswa_dinilai
                 FROM ajar a
                 JOIN mapel m ON m.id = a.mapel_id
                 JOIN guru g ON g.id = a.guru_id
                 WHERE a.kelas_id = ?
                 ORDER BY m.urutan ASC',
                [$kid]
            );
            $kirimCnt = count(array_filter($progresMapel, fn($x) => (int)$x['kirim_pengetahuan'] === 1));

            $walasSummary = [
                'kelas' => $walasKelas,
                'total_siswa' => $totalSiswa,
                'siswa_l' => $siswaL,
                'siswa_p' => $siswaP,
                'absen_terisi' => $absenTerisi,
                'catatan_terisi' => $catatanTerisi,
                'mapel_total' => count($progresMapel),
                'mapel_kirim' => $kirimCnt,
                'progres_mapel' => $progresMapel,
            ];
        }

        // Log login terakhir khusus akun guru ini sendiri (bukan seluruh sekolah)
        $myLogins = Database::fetchAll(
            'SELECT id, aksi, keterangan, ip_address, created_at
             FROM activity_logs
             WHERE user_role = "guru" AND user_id = ?
             ORDER BY id DESC LIMIT 8',
            [$guruId]
        );

        Bootstrap::jsonOk([
            'level_tier' => $walasKelas ? 2 : 3,
            'ajar_list' => $ajarList,
            'ekskul_list' => $ekskulList,
            'walas_summary' => $walasSummary,
            'recent_logins' => $myLogins,
        ]);
    }

    private static function resolveAjar(int $ajarId): array
    {
        $user = Auth::requireAuth();
        $ajar = Database::fetchOne(
            'SELECT a.*, k.nama AS kelas_nama, k.tingkat, k.jurusan, k.kurikulum_id,
                    m.nama AS mapel_nama, m.kode AS mapel_kode, m.jenis_nilai, g.nama AS guru_nama
             FROM ajar a
             JOIN kelas k ON k.id = a.kelas_id
             JOIN mapel m ON m.id = a.mapel_id
             JOIN guru g ON g.id = a.guru_id
             WHERE a.id = ?',
            [$ajarId]
        );
        if (!$ajar) {
            Bootstrap::jsonErr('Data penugasan mengajar tidak ditemukan.', 404);
        }
        if ($user['role'] === 'guru' && (int)$ajar['guru_id'] !== (int)$user['id']) {
            Bootstrap::jsonErr('Anda tidak memiliki akses ke kelas/mapel ini.', 403);
        }
        return $ajar;
    }

    private static function assertNotLocked(array $ajar, string $bidang = 'pengetahuan'): void
    {
        if ((int)$ajar['lock_nilai'] === 1) {
            Bootstrap::jsonErr('Nilai kelas ini sedang dikunci oleh Operator/Wali Kelas.', 423);
        }
        $kunciGlobal = Database::fetchValue('SELECT nilai FROM pengaturan WHERE kunci = "kunci_input_guru"');
        if ($kunciGlobal === '1') {
            Bootstrap::jsonErr('Penginputan nilai guru sedang dikunci secara global oleh Operator.', 423);
        }
        if ($bidang === 'pengetahuan' && (int)$ajar['kirim_pengetahuan'] === 1) {
            Bootstrap::jsonErr('Nilai sudah dikirim. Klik "Batal Kirim" terlebih dahulu jika ingin mengubah.', 409);
        }
        if ($bidang === 'keterampilan' && (int)$ajar['kirim_keterampilan'] === 1) {
            Bootstrap::jsonErr('Nilai keterampilan sudah dikirim. Klik "Batal Kirim" terlebih dahulu.', 409);
        }
    }

    public static function kelasDetail(): void
    {
        $ajarId = (int)($_GET['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);

        $siswas = Database::fetchAll(
            'SELECT s.id, s.nis_lokal, s.nisn, s.nama, s.jk
             FROM kelas_siswa ks
             JOIN siswa s ON s.id = ks.siswa_id
             WHERE ks.kelas_id = ? AND s.status = "aktif"
             ORDER BY s.nama ASC',
            [$ajar['kelas_id']]
        );

        // Detail Harian / Sumatif
        $pDetails = Database::fetchAll(
            'SELECT * FROM nilai_pengetahuan_detail WHERE ajar_id = ? ORDER BY id ASC',
            [$ajarId]
        );
        $pScoresRaw = Database::fetchAll(
            'SELECT detail_id, siswa_id, nilai FROM nilai_pengetahuan_siswa WHERE ajar_id = ?',
            [$ajarId]
        );
        $pScores = [];
        foreach ($pScoresRaw as $r) {
            $pScores[(int)$r['detail_id']][(int)$r['siswa_id']] = (float)$r['nilai'];
        }

        // Nilai PTS / STS & Rekap
        $ptsRaw = Database::fetchAll('SELECT * FROM nilai_pts_siswa WHERE ajar_id = ?', [$ajarId]);
        $ptsMap = [];
        foreach ($ptsRaw as $r) {
            $ptsMap[(int)$r['siswa_id']] = $r;
        }

        // Keterampilan K13
        $kDetails = Database::fetchAll(
            'SELECT * FROM nilai_keterampilan_detail WHERE ajar_id = ? ORDER BY id ASC',
            [$ajarId]
        );
        $kScoresRaw = Database::fetchAll(
            'SELECT detail_id, siswa_id, nilai FROM nilai_keterampilan_siswa WHERE ajar_id = ?',
            [$ajarId]
        );
        $kScores = [];
        foreach ($kScoresRaw as $r) {
            $kScores[(int)$r['detail_id']][(int)$r['siswa_id']] = (float)$r['nilai'];
        }
        $kRekapRaw = Database::fetchAll('SELECT * FROM nilai_keterampilan_rekap WHERE ajar_id = ?', [$ajarId]);
        $kRekap = [];
        foreach ($kRekapRaw as $r) {
            $kRekap[(int)$r['siswa_id']] = $r;
        }

        // Sikap Mapel (K13)
        $sikapRaw = Database::fetchAll('SELECT * FROM nilai_sikap_mapel WHERE ajar_id = ?', [$ajarId]);
        $sikapMap = [];
        foreach ($sikapRaw as $r) {
            $sikapMap[(int)$r['siswa_id']][$r['jenis']] = $r;
        }

        Bootstrap::jsonOk([
            'ajar' => $ajar,
            'siswas' => $siswas,
            'pengetahuan_details' => $pDetails,
            'pengetahuan_scores' => $pScores,
            'pts_rekap' => $ptsMap,
            'keterampilan_details' => $kDetails,
            'keterampilan_scores' => $kScores,
            'keterampilan_rekap' => $kRekap,
            'sikap_mapel' => $sikapMap,
        ]);
    }

    public static function saveBobot(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'pengetahuan');

        $jtm = max(1, min(40, (int)($in['jtm'] ?? $ajar['jtm'])));
        $bHarian = max(0, min(100, (int)($in['bobot_harian'] ?? 60)));
        $bPts = max(0, min(100, (int)($in['bobot_pts'] ?? 40)));
        $kkm = max(1, min(100, (int)($in['kkm'] ?? $ajar['kkm'])));

        if ($bHarian + $bPts <= 0) {
            Bootstrap::jsonErr('Total bobot tidak boleh 0.', 422);
        }

        Database::execute(
            'UPDATE ajar SET jtm=?, bobot_harian=?, bobot_pts=?, kkm=? WHERE id=?',
            [$jtm, $bHarian, $bPts, $kkm, $ajarId]
        );
        GradeCalculator::recalculatePengetahuan($ajarId);
        GradeCalculator::recalculateKeterampilan($ajarId);

        Bootstrap::jsonOk(null, 'Bobot penilaian, JTM, dan KKM berhasil diperbarui.');
    }

    public static function savePengetahuanDetail(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'pengetahuan');

        $detailId = (int)($in['detail_id'] ?? 0);
        $kode = trim((string)($in['kode'] ?? 'PH1'));
        $nama = trim((string)($in['nama'] ?? $kode));
        $materi = trim((string)($in['materi'] ?? ''));
        $jenis = ($in['jenis'] ?? 'harian') === 'sumatif' ? 'sumatif' : 'harian';
        $scores = $in['scores'] ?? [];

        if ($nama === '') {
            Bootstrap::jsonErr('Nama penilaian / lingkup materi wajib diisi.', 422);
        }

        Database::begin();
        try {
            if ($detailId > 0) {
                Database::execute(
                    'UPDATE nilai_pengetahuan_detail SET kode=?, nama=?, materi=?, jenis=? WHERE id=? AND ajar_id=?',
                    [$kode, $nama, $materi, $jenis, $detailId, $ajarId]
                );
            } else {
                $detailId = Database::insert(
                    'INSERT INTO nilai_pengetahuan_detail (ajar_id, kode, nama, materi, jenis) VALUES (?,?,?,?,?)',
                    [$ajarId, $kode, $nama, $materi, $jenis]
                );
            }

            if (is_array($scores)) {
                $stmt = Database::pdo()->prepare(
                    'INSERT INTO nilai_pengetahuan_siswa (detail_id, ajar_id, siswa_id, nilai)
                     VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
                );
                foreach ($scores as $sid => $val) {
                    if ($val === '' || $val === null) continue;
                    $num = round(max(0, min(100, (float)$val)), 2);
                    $stmt->execute([$detailId, $ajarId, (int)$sid, $num]);
                }
            }

            GradeCalculator::recalculatePengetahuan($ajarId);
            Database::commit();
            Bootstrap::jsonOk(['detail_id' => $detailId], 'Nilai berhasil disimpan & dihitung ulang.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan nilai: ' . $e->getMessage(), 500);
        }
    }

    public static function deletePengetahuanDetail(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $detailId = (int)($in['detail_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'pengetahuan');

        Database::execute('DELETE FROM nilai_pengetahuan_detail WHERE id = ? AND ajar_id = ?', [$detailId, $ajarId]);
        GradeCalculator::recalculatePengetahuan($ajarId);
        Bootstrap::jsonOk(null, 'Penilaian dihapus dan nilai akhir diperbarui.');
    }

    public static function savePts(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'pengetahuan');

        $items = $in['items'] ?? [];
        if (!is_array($items)) {
            Bootstrap::jsonErr('Format data PTS tidak valid.', 422);
        }

        Database::begin();
        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO nilai_pts_siswa (ajar_id, siswa_id, nilai_pts, deskripsi)
                 VALUES (?,?,?,?)
                 ON DUPLICATE KEY UPDATE nilai_pts = VALUES(nilai_pts), deskripsi = IF(VALUES(deskripsi) <> "", VALUES(deskripsi), deskripsi)'
            );
            foreach ($items as $it) {
                $sid = (int)($it['siswa_id'] ?? 0);
                if ($sid <= 0) continue;
                $nilaiPts = round(max(0, min(100, (float)($it['nilai_pts'] ?? 0))), 2);
                $desk = trim((string)($it['deskripsi'] ?? ''));
                $stmt->execute([$ajarId, $sid, $nilaiPts, $desk]);
            }
            GradeCalculator::recalculatePengetahuan($ajarId);
            Database::commit();
            Bootstrap::jsonOk(null, 'Nilai PTS / STS berhasil disimpan.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan PTS/STS: ' . $e->getMessage(), 500);
        }
    }

    public static function saveDeskripsiPengetahuan(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'pengetahuan');

        $siswaId = (int)($in['siswa_id'] ?? 0);
        $deskripsi = trim((string)($in['deskripsi'] ?? ''));
        Database::execute(
            'UPDATE nilai_pts_siswa SET deskripsi = ? WHERE ajar_id = ? AND siswa_id = ?',
            [$deskripsi, $ajarId, $siswaId]
        );
        Bootstrap::jsonOk(null, 'Deskripsi diperbarui.');
    }

    public static function saveKeterampilanDetail(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'keterampilan');

        $detailId = (int)($in['detail_id'] ?? 0);
        $kode = trim((string)($in['kode'] ?? 'KT1'));
        $nama = trim((string)($in['nama'] ?? $kode));
        $materi = trim((string)($in['materi'] ?? ''));
        $jenis = in_array($in['jenis'] ?? 'praktek', ['praktek', 'proyek', 'portofolio'], true) ? $in['jenis'] : 'praktek';
        $scores = $in['scores'] ?? [];

        Database::begin();
        try {
            if ($detailId > 0) {
                Database::execute(
                    'UPDATE nilai_keterampilan_detail SET kode=?, nama=?, materi=?, jenis=? WHERE id=? AND ajar_id=?',
                    [$kode, $nama, $materi, $jenis, $detailId, $ajarId]
                );
            } else {
                $detailId = Database::insert(
                    'INSERT INTO nilai_keterampilan_detail (ajar_id, kode, nama, materi, jenis) VALUES (?,?,?,?,?)',
                    [$ajarId, $kode, $nama, $materi, $jenis]
                );
            }
            if (is_array($scores)) {
                $stmt = Database::pdo()->prepare(
                    'INSERT INTO nilai_keterampilan_siswa (detail_id, ajar_id, siswa_id, nilai)
                     VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
                );
                foreach ($scores as $sid => $val) {
                    if ($val === '' || $val === null) continue;
                    $num = round(max(0, min(100, (float)$val)), 2);
                    $stmt->execute([$detailId, $ajarId, (int)$sid, $num]);
                }
            }
            GradeCalculator::recalculateKeterampilan($ajarId);
            Database::commit();
            Bootstrap::jsonOk(['detail_id' => $detailId], 'Nilai keterampilan berhasil disimpan.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan keterampilan: ' . $e->getMessage(), 500);
        }
    }

    public static function deleteKeterampilanDetail(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $detailId = (int)($in['detail_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'keterampilan');

        Database::execute('DELETE FROM nilai_keterampilan_detail WHERE id = ? AND ajar_id = ?', [$detailId, $ajarId]);
        GradeCalculator::recalculateKeterampilan($ajarId);
        Bootstrap::jsonOk(null, 'Penilaian keterampilan dihapus.');
    }

    public static function saveSikapMapel(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, 'sikap');

        $items = $in['items'] ?? [];
        $stmt = Database::pdo()->prepare(
            'INSERT INTO nilai_sikap_mapel (ajar_id, siswa_id, jenis, predikat, deskripsi)
             VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE predikat=VALUES(predikat), deskripsi=VALUES(deskripsi)'
        );
        foreach ($items as $it) {
            $sid = (int)($it['siswa_id'] ?? 0);
            $jenis = ($it['jenis'] ?? 'spiritual') === 'sosial' ? 'sosial' : 'spiritual';
            $predikat = trim((string)($it['predikat'] ?? 'B'));
            $desk = trim((string)($it['deskripsi'] ?? ''));
            if ($sid > 0) {
                $stmt->execute([$ajarId, $sid, $jenis, $predikat, $desk]);
            }
        }
        Bootstrap::jsonOk(null, 'Nilai sikap mata pelajaran disimpan.');
    }

    public static function toggleKirim(): void
    {
        $in = Bootstrap::getInput();
        $ajarId = (int)($in['ajar_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        if ((int)$ajar['lock_nilai'] === 1) {
            Bootstrap::jsonErr('Nilai sedang dikunci oleh Operator/Wali Kelas.', 423);
        }
        $bidang = in_array($in['bidang'] ?? 'pengetahuan', ['pengetahuan', 'keterampilan', 'sikap'], true) ? $in['bidang'] : 'pengetahuan';
        $kirim = !empty($in['kirim']) ? 1 : 0;
        $col = 'kirim_' . $bidang;

        if ($kirim === 1) {
            if ($bidang === 'pengetahuan') GradeCalculator::recalculatePengetahuan($ajarId);
            if ($bidang === 'keterampilan') GradeCalculator::recalculateKeterampilan($ajarId);
        }
        Database::execute("UPDATE ajar SET {$col} = ? WHERE id = ?", [$kirim, $ajarId]);
        Bootstrap::jsonOk(null, $kirim === 1 ? 'Nilai berhasil dikirim ke Rapor PTS.' : 'Pengiriman nilai dibatalkan.');
    }

    public static function downloadTemplateNilai(): void
    {
        $ajarId = (int)($_GET['ajar_id'] ?? 0);
        $mode = trim((string)($_GET['mode'] ?? 'pts')); // pts | harian | keterampilan
        $ajar = self::resolveAjar($ajarId);

        $siswas = Database::fetchAll(
            'SELECT s.id, s.nis_lokal, s.nisn, s.nama, p.nilai_pts AS nilai
             FROM kelas_siswa ks
             JOIN siswa s ON s.id = ks.siswa_id
             LEFT JOIN nilai_pts_siswa p ON p.ajar_id = ? AND p.siswa_id = s.id
             WHERE ks.kelas_id = ? AND s.status = "aktif"
             ORDER BY s.nama ASC',
            [$ajarId, $ajar['kelas_id']]
        );
        $isKet = $mode === 'keterampilan';
        $judul = match ($mode) {
            'keterampilan' => 'DAFTAR NILAI KETERAMPILAN',
            'harian' => (int)$ajar['kurikulum_id'] === 2 ? 'DAFTAR NILAI SUMATIF' : 'DAFTAR NILAI HARIAN',
            default => (int)$ajar['kurikulum_id'] === 2 ? 'DAFTAR NILAI STS (TENGAH SEMESTER)' : 'DAFTAR NILAI PTS (TENGAH SEMESTER)',
        };
        $ss = ExcelService::buildTemplateNilai([
            'judul' => $judul,
            'nama_penilaian' => strtoupper($mode),
            'kelas_nama' => $ajar['kelas_nama'],
            'mapel_nama' => $ajar['mapel_nama'],
        ], $siswas, $isKet);
        ExcelService::streamXlsx($ss, "template_{$mode}_{$ajar['kelas_nama']}_{$ajar['mapel_kode']}.xlsx");
    }

    public static function importNilaiExcel(): void
    {
        $ajarId = (int)($_POST['ajar_id'] ?? 0);
        $mode = trim((string)($_POST['mode'] ?? 'pts')); // pts | harian | keterampilan
        $detailId = (int)($_POST['detail_id'] ?? 0);
        $ajar = self::resolveAjar($ajarId);
        self::assertNotLocked($ajar, $mode === 'keterampilan' ? 'keterampilan' : 'pengetahuan');

        $siswas = Database::fetchAll('SELECT siswa_id FROM kelas_siswa WHERE kelas_id = ?', [$ajar['kelas_id']]);
        $validIds = array_map(fn($r) => (int)$r['siswa_id'], $siswas);

        $ss = ExcelService::loadUploadedSpreadsheet('file');
        $isKet = $mode === 'keterampilan';
        $res = ExcelService::parseNilaiExcel($ss, $validIds, $isKet);
        if (!$res['valid']) {
            Bootstrap::jsonErr(
                'Import nilai DITOLAK karena ditemukan ' . count($res['errors']) . ' kesalahan format/nilai.',
                422,
                $res['errors']
            );
        }

        Database::begin();
        try {
            if ($mode === 'pts') {
                $stmt = Database::pdo()->prepare(
                    'INSERT INTO nilai_pts_siswa (ajar_id, siswa_id, nilai_pts) VALUES (?,?,?)
                     ON DUPLICATE KEY UPDATE nilai_pts = VALUES(nilai_pts)'
                );
                foreach ($res['rows'] as $r) {
                    $stmt->execute([$ajarId, $r['siswa_id'], $r['nilai']]);
                }
                GradeCalculator::recalculatePengetahuan($ajarId);
            } elseif ($mode === 'harian') {
                if ($detailId <= 0) {
                    $jenis = (int)$ajar['kurikulum_id'] === 2 ? 'sumatif' : 'harian';
                    $detailId = Database::insert(
                        'INSERT INTO nilai_pengetahuan_detail (ajar_id, kode, nama, materi, jenis) VALUES (?,?,?,?,?)',
                        [$ajarId, 'IMP-' . date('Hi'), trim((string)($_POST['nama'] ?? 'Import Excel')), trim((string)($_POST['materi'] ?? '')), $jenis]
                    );
                }
                $stmt = Database::pdo()->prepare(
                    'INSERT INTO nilai_pengetahuan_siswa (detail_id, ajar_id, siswa_id, nilai) VALUES (?,?,?,?)
                     ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
                );
                foreach ($res['rows'] as $r) {
                    $stmt->execute([$detailId, $ajarId, $r['siswa_id'], $r['nilai']]);
                }
                GradeCalculator::recalculatePengetahuan($ajarId);
            } elseif ($mode === 'keterampilan') {
                foreach (['portofolio', 'praktek', 'proyek'] as $j) {
                    $hasData = array_filter($res['rows'], fn($r) => $r[$j] !== null);
                    if (empty($hasData)) continue;
                    $kdId = Database::insert(
                        'INSERT INTO nilai_keterampilan_detail (ajar_id, kode, nama, materi, jenis) VALUES (?,?,?,?,?)',
                        [$ajarId, strtoupper(substr($j, 0, 3)) . '-' . date('Hi'), 'Import ' . ucfirst($j), '', $j]
                    );
                    $stmt = Database::pdo()->prepare(
                        'INSERT INTO nilai_keterampilan_siswa (detail_id, ajar_id, siswa_id, nilai) VALUES (?,?,?,?)
                         ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)'
                    );
                    foreach ($hasData as $r) {
                        $stmt->execute([$kdId, $ajarId, $r['siswa_id'], $r[$j]]);
                    }
                }
                GradeCalculator::recalculateKeterampilan($ajarId);
            }
            Database::commit();
            Bootstrap::jsonOk(['imported' => count($res['rows'])], count($res['rows']) . ' baris nilai berhasil diimpor.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal impor nilai: ' . $e->getMessage(), 500);
        }
    }
}
