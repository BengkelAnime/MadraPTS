<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\ExcelService;

class WalasController
{
    private static function resolveKelasWalas(?int $kelasIdParam = null): array
    {
        $user = Auth::requireAuth();
        $sem = Auth::activeSemester();

        if (in_array($user['role'], ['proktor', 'staf'], true) && $kelasIdParam > 0) {
            $kelas = Database::fetchOne('SELECT * FROM kelas WHERE id = ?', [$kelasIdParam]);
        } else {
            $kelas = Database::fetchOne(
                'SELECT * FROM kelas WHERE wali_kelas_id = ? AND semester_id = ? LIMIT 1',
                [$user['id'], $sem['id']]
            );
        }
        if (!$kelas) {
            Bootstrap::jsonErr('Anda tidak terdaftar sebagai Wali Kelas pada semester aktif.', 404);
        }
        return $kelas;
    }

    public static function workspace(): void
    {
        $kelasIdParam = (int)($_GET['kelas_id'] ?? 0);
        $kelas = self::resolveKelasWalas($kelasIdParam ?: null);
        $kelasId = (int)$kelas['id'];
        $semId = (int)$kelas['semester_id'];

        $siswas = Database::fetchAll(
            'SELECT s.*, ks.status_naik, ks.catatan_kenaikan
             FROM kelas_siswa ks
             JOIN siswa s ON s.id = ks.siswa_id
             WHERE ks.kelas_id = ? AND s.status = "aktif"
             ORDER BY s.nama ASC',
            [$kelasId]
        );

        $absenRaw = Database::fetchAll('SELECT * FROM walas_absen WHERE kelas_id = ? AND semester_id = ?', [$kelasId, $semId]);
        $absenMap = [];
        foreach ($absenRaw as $r) $absenMap[(int)$r['siswa_id']] = $r;

        $catatanRaw = Database::fetchAll('SELECT * FROM walas_catatan WHERE kelas_id = ? AND semester_id = ?', [$kelasId, $semId]);
        $catatanMap = [];
        foreach ($catatanRaw as $r) $catatanMap[(int)$r['siswa_id']] = $r['catatan'];

        $prestasiRaw = Database::fetchAll('SELECT * FROM walas_prestasi WHERE kelas_id = ? AND semester_id = ? ORDER BY id DESC', [$kelasId, $semId]);
        $sikapRaw = Database::fetchAll('SELECT * FROM walas_sikap WHERE kelas_id = ? AND semester_id = ?', [$kelasId, $semId]);
        $sikapMap = ['spiritual' => [], 'sosial' => []];
        foreach ($sikapRaw as $r) {
            $sikapMap[$r['jenis']][(int)$r['siswa_id']] = $r;
        }

        $statusNilai = Database::fetchAll(
            'SELECT a.id AS ajar_id, a.jtm, a.kkm, a.kirim_pengetahuan, a.kirim_keterampilan, a.kirim_sikap, a.lock_nilai,
                    m.nama AS mapel_nama, m.kode AS mapel_kode, m.kelompok, g.nama AS guru_nama,
                    (SELECT COUNT(*) FROM nilai_pts_siswa p WHERE p.ajar_id = a.id AND p.nilai_akhir > 0) AS terisi
             FROM ajar a
             JOIN mapel m ON m.id = a.mapel_id
             JOIN guru g ON g.id = a.guru_id
             WHERE a.kelas_id = ?
             ORDER BY m.urutan ASC',
            [$kelasId]
        );

        Bootstrap::jsonOk([
            'kelas' => $kelas,
            'siswas' => $siswas,
            'absen' => $absenMap,
            'catatan' => $catatanMap,
            'prestasi' => $prestasiRaw,
            'sikap' => $sikapMap,
            'status_nilai' => $statusNilai,
        ]);
    }

    public static function saveAbsen(): void
    {
        $in = Bootstrap::getInput();
        $kelas = self::resolveKelasWalas(!empty($in['kelas_id']) ? (int)$in['kelas_id'] : null);
        $items = $in['items'] ?? [];
        $stmt = Database::pdo()->prepare(
            'INSERT INTO walas_absen (kelas_id, siswa_id, semester_id, sakit, izin, alpha)
             VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE sakit=VALUES(sakit), izin=VALUES(izin), alpha=VALUES(alpha)'
        );
        foreach ($items as $it) {
            $sid = (int)($it['siswa_id'] ?? 0);
            if ($sid <= 0) continue;
            $stmt->execute([
                $kelas['id'], $sid, $kelas['semester_id'],
                max(0, (int)($it['sakit'] ?? 0)),
                max(0, (int)($it['izin'] ?? 0)),
                max(0, (int)($it['alpha'] ?? 0)),
            ]);
        }
        Bootstrap::jsonOk(null, 'Data absensi siswa berhasil disimpan.');
    }

    public static function saveCatatan(): void
    {
        $in = Bootstrap::getInput();
        $kelas = self::resolveKelasWalas(!empty($in['kelas_id']) ? (int)$in['kelas_id'] : null);
        $items = $in['items'] ?? [];
        $stmt = Database::pdo()->prepare(
            'INSERT INTO walas_catatan (kelas_id, siswa_id, semester_id, catatan)
             VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE catatan=VALUES(catatan)'
        );
        foreach ($items as $it) {
            $sid = (int)($it['siswa_id'] ?? 0);
            if ($sid <= 0) continue;
            $stmt->execute([$kelas['id'], $sid, $kelas['semester_id'], trim((string)($it['catatan'] ?? ''))]);
        }
        Bootstrap::jsonOk(null, 'Catatan wali kelas berhasil disimpan.');
    }

    public static function savePrestasi(): void
    {
        $in = Bootstrap::getInput();
        $kelas = self::resolveKelasWalas(!empty($in['kelas_id']) ? (int)$in['kelas_id'] : null);
        $siswaId = (int)($in['siswa_id'] ?? 0);
        $jenis = trim((string)($in['jenis'] ?? ''));
        $ket = trim((string)($in['keterangan'] ?? ''));
        if ($siswaId <= 0 || $jenis === '') {
            Bootstrap::jsonErr('Siswa dan jenis prestasi wajib diisi.', 422);
        }
        $id = Database::insert(
            'INSERT INTO walas_prestasi (kelas_id, siswa_id, semester_id, jenis, keterangan) VALUES (?,?,?,?,?)',
            [$kelas['id'], $siswaId, $kelas['semester_id'], $jenis, $ket]
        );
        Bootstrap::jsonOk(['id' => $id], 'Prestasi siswa berhasil ditambahkan.');
    }

    public static function deletePrestasi(): void
    {
        $in = Bootstrap::getInput();
        self::resolveKelasWalas(!empty($in['kelas_id']) ? (int)$in['kelas_id'] : null);
        Database::execute('DELETE FROM walas_prestasi WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Prestasi dihapus.');
    }

    public static function saveSikap(): void
    {
        $in = Bootstrap::getInput();
        $kelas = self::resolveKelasWalas(!empty($in['kelas_id']) ? (int)$in['kelas_id'] : null);
        $jenis = ($in['jenis'] ?? 'spiritual') === 'sosial' ? 'sosial' : 'spiritual';
        $items = $in['items'] ?? [];
        $stmt = Database::pdo()->prepare(
            'INSERT INTO walas_sikap (kelas_id, siswa_id, semester_id, jenis, predikat, butir_menonjol, butir_meningkat, deskripsi)
             VALUES (?,?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE predikat=VALUES(predikat), butir_menonjol=VALUES(butir_menonjol), butir_meningkat=VALUES(butir_meningkat), deskripsi=VALUES(deskripsi)'
        );
        foreach ($items as $it) {
            $sid = (int)($it['siswa_id'] ?? 0);
            if ($sid <= 0) continue;
            $stmt->execute([
                $kelas['id'], $sid, $kelas['semester_id'], $jenis,
                trim((string)($it['predikat'] ?? 'Baik')),
                trim((string)($it['butir_menonjol'] ?? '')),
                trim((string)($it['butir_meningkat'] ?? '')),
                trim((string)($it['deskripsi'] ?? '')),
            ]);
        }
        Bootstrap::jsonOk(null, 'Nilai sikap ' . $jenis . ' berhasil disimpan.');
    }

    // ===================== PEMBINA EKSTRAKURIKULER =====================
    public static function ekskulWorkspace(): void
    {
        $user = Auth::requireAuth();
        $sem = Auth::activeSemester();
        $ekskulId = (int)($_GET['ekskul_id'] ?? 0);
        $ekskul = Database::fetchOne('SELECT * FROM ekstrakurikuler WHERE id = ?', [$ekskulId]);
        if (!$ekskul) Bootstrap::jsonErr('Ekstrakurikuler tidak ditemukan.', 404);
        if ($user['role'] === 'guru' && (int)$ekskul['pembina_guru_id'] !== (int)$user['id']) {
            Bootstrap::jsonErr('Anda bukan pembina ekstrakurikuler ini.', 403);
        }

        $peserta = Database::fetchAll(
            'SELECT en.*, s.nis_lokal, s.nisn, s.nama, s.jk, k.nama AS kelas_nama
             FROM ekstrakurikuler_nilai en
             JOIN siswa s ON s.id = en.siswa_id
             LEFT JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
             LEFT JOIN kelas k ON k.id = ks.kelas_id
             WHERE en.ekstrakurikuler_id = ?
             ORDER BY k.nama ASC, s.nama ASC',
            [$sem['id'], $ekskulId]
        );
        $allSiswa = Database::fetchAll(
            'SELECT s.id, s.nis_lokal, s.nisn, s.nama, ks.kelas_id, k.nama AS kelas_nama
             FROM siswa s
             LEFT JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
             LEFT JOIN kelas k ON k.id = ks.kelas_id
             WHERE s.status = "aktif"
             ORDER BY k.tingkat ASC, k.nama ASC, s.nama ASC',
            [$sem['id']]
        );
        $kelasList = Database::fetchAll('SELECT id, nama, tingkat FROM kelas WHERE semester_id = ? ORDER BY tingkat ASC, nama ASC', [$sem['id']]);

        Bootstrap::jsonOk(['ekskul' => $ekskul, 'peserta' => $peserta, 'all_siswa' => $allSiswa, 'kelas_list' => $kelasList]);
    }

    public static function saveEkskulNilai(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $ekskulId = (int)($in['ekskul_id'] ?? 0);
        $items = $in['items'] ?? [];
        if ($ekskulId <= 0) Bootstrap::jsonErr('ID Ekstrakurikuler tidak valid.', 422);
        $ekskul = Database::fetchOne('SELECT nama FROM ekstrakurikuler WHERE id = ?', [$ekskulId]);
        $namaEkskul = (string)($ekskul['nama'] ?? 'Ekstrakurikuler');

        $stmt = Database::pdo()->prepare(
            'INSERT INTO ekstrakurikuler_nilai (ekstrakurikuler_id, siswa_id, kode_nilai, predikat, keterangan)
             VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE kode_nilai=VALUES(kode_nilai), predikat=VALUES(predikat), keterangan=VALUES(keterangan)'
        );
        foreach ($items as $it) {
            $sid = (int)($it['siswa_id'] ?? 0);
            if ($sid <= 0) continue;
            $kode = strtoupper(trim((string)($it['kode_nilai'] ?? 'B')));
            if (!in_array($kode, ['A', 'B', 'C', 'D'], true)) {
                Bootstrap::jsonErr("Kode nilai ekstrakurikuler harus A, B, C, atau D (ditemukan: '{$kode}').", 422);
            }
            $mapped = ExcelService::ekskulPredikatFromKode($kode, $namaEkskul);
            $ket = trim((string)($it['keterangan'] ?? ''));
            $stmt->execute([$ekskulId, $sid, $mapped['kode'], $mapped['predikat'], $ket !== '' ? $ket : $mapped['keterangan']]);
        }
        Bootstrap::jsonOk(null, 'Nilai ekstrakurikuler (predikat A-D) berhasil disimpan.');
    }

    public static function downloadTemplateEkskulNilai(): void
    {
        Auth::requireAuth();
        $sem = Auth::activeSemester();
        $ekskulId = (int)($_GET['ekskul_id'] ?? 0);
        $ekskul = Database::fetchOne('SELECT * FROM ekstrakurikuler WHERE id = ?', [$ekskulId]);
        if (!$ekskul) Bootstrap::jsonErr('Ekstrakurikuler tidak ditemukan.', 404);

        $peserta = Database::fetchAll(
            'SELECT en.siswa_id, en.kode_nilai, en.keterangan, s.nis_lokal, s.nisn, s.nama, k.nama AS kelas_nama
             FROM ekstrakurikuler_nilai en
             JOIN siswa s ON s.id = en.siswa_id
             LEFT JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
             LEFT JOIN kelas k ON k.id = ks.kelas_id
             WHERE en.ekstrakurikuler_id = ?
             ORDER BY k.nama ASC, s.nama ASC',
            [$sem['id'], $ekskulId]
        );
        // Jika belum ada peserta, sediakan seluruh siswa aktif sebagai baris template agar bisa langsung diisi
        if (empty($peserta)) {
            $peserta = Database::fetchAll(
                'SELECT s.id AS siswa_id, "" AS kode_nilai, "" AS keterangan, s.nis_lokal, s.nisn, s.nama, k.nama AS kelas_nama
                 FROM siswa s
                 LEFT JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
                 LEFT JOIN kelas k ON k.id = ks.kelas_id
                 WHERE s.status = "aktif"
                 ORDER BY k.tingkat ASC, k.nama ASC, s.nama ASC',
                [$sem['id']]
            );
        }
        ExcelService::streamXlsx(ExcelService::buildTemplateEkskulNilai($ekskul, $peserta), 'template_nilai_ekskul_' . $ekskul['nama'] . '.xlsx');
    }

    public static function importEkskulNilaiExcel(): void
    {
        Auth::requireAuth();
        $ekskulId = (int)($_POST['ekskul_id'] ?? 0);
        $ekskul = Database::fetchOne('SELECT * FROM ekstrakurikuler WHERE id = ?', [$ekskulId]);
        if (!$ekskul) Bootstrap::jsonErr('Ekstrakurikuler tidak ditemukan.', 404);

        $validIds = array_map(fn($r) => (int)$r['id'], Database::fetchAll('SELECT id FROM siswa WHERE status = "aktif"'));
        $ss = ExcelService::loadUploadedSpreadsheet('file');
        $res = ExcelService::parseEkskulNilaiExcel($ss, $validIds, (string)$ekskul['nama']);
        if (!$res['valid']) {
            Bootstrap::jsonErr('Import nilai ekskul DITOLAK karena ditemukan ' . count($res['errors']) . ' kesalahan.', 422, $res['errors']);
        }

        Database::begin();
        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO ekstrakurikuler_nilai (ekstrakurikuler_id, siswa_id, kode_nilai, predikat, keterangan)
                 VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE kode_nilai=VALUES(kode_nilai), predikat=VALUES(predikat), keterangan=VALUES(keterangan)'
            );
            foreach ($res['rows'] as $row) {
                $stmt->execute([$ekskulId, $row['siswa_id'], $row['kode_nilai'], $row['predikat'], $row['keterangan']]);
            }
            Database::commit();
            Bootstrap::jsonOk(['imported' => count($res['rows'])], count($res['rows']) . ' nilai ekstrakurikuler (A-D) berhasil diimpor.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal impor nilai ekskul: ' . $e->getMessage(), 500);
        }
    }

    public static function deleteEkskulPeserta(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM ekstrakurikuler_nilai WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Peserta ekstrakurikuler dihapus.');
    }
}
