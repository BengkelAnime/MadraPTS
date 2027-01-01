<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\ExcelService;
use App\JenjangConfig;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class SiswaController
{
    public static function list(): void
    {
        Auth::requireAuth();
        $sem = Auth::activeSemester();
        $kelasId = (int)($_GET['kelas_id'] ?? 0);
        $status = trim((string)($_GET['status'] ?? 'aktif'));
        $q = trim((string)($_GET['q'] ?? ''));

        $sql = 'SELECT s.*, ks.kelas_id, k.nama AS kelas_nama, k.tingkat
                FROM siswa s
                LEFT JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
                LEFT JOIN kelas k ON k.id = ks.kelas_id
                WHERE 1=1';
        $params = [$sem['id']];

        if ($status === 'alumni') {
            $sql .= ' AND s.status IN ("lulus","mutasi","keluar")';
        } elseif ($status !== 'all') {
            $sql .= ' AND s.status = ?';
            $params[] = $status;
        }
        if ($kelasId > 0) {
            $sql .= ' AND ks.kelas_id = ?';
            $params[] = $kelasId;
        } elseif (($_GET['kelas_id'] ?? '') === 'none') {
            $sql .= ' AND ks.kelas_id IS NULL';
        }
        if ($q !== '') {
            $sql .= ' AND (s.nama LIKE ? OR s.nis_lokal LIKE ? OR s.nisn LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY k.tingkat ASC, k.nama ASC, s.nama ASC';

        Bootstrap::jsonOk(Database::fetchAll($sql, $params));
    }

    public static function save(): void
    {
        $user = Auth::requireAuth();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();

        $id = (int)($in['id'] ?? 0);
        if ($user['role'] === 'guru') {
            if ($id <= 0) {
                Bootstrap::jsonErr('Hanya Operator yang dapat menambah siswa baru.', 403);
            }
            $inWalas = Database::fetchOne(
                'SELECT ks.id FROM kelas_siswa ks JOIN kelas k ON k.id = ks.kelas_id
                 WHERE ks.siswa_id = ? AND k.wali_kelas_id = ? AND k.semester_id = ?',
                [$id, $user['id'], $sem['id']]
            );
            if (!$inWalas) {
                Bootstrap::jsonErr('Wali Kelas hanya dapat mengedit biodata siswa di kelasnya sendiri.', 403);
            }
            unset($in['kelas_id']);
        }
        $nis = trim((string)($in['nis_lokal'] ?? ''));
        $nisn = preg_replace('/\s+/', '', trim((string)($in['nisn'] ?? '')));
        $nama = trim((string)($in['nama'] ?? ''));
        $jk = strtoupper(trim((string)($in['jk'] ?? 'L')));

        if ($nis === '' || $nama === '') {
            Bootstrap::jsonErr('NIS Lokal dan Nama Siswa wajib diisi.', 422);
        }
        if ($nisn !== '' && !preg_match('/^\d{10}$/', $nisn)) {
            Bootstrap::jsonErr('NISN harus tepat 10 digit angka (atau kosongkan jika belum ada).', 422);
        }
        if (!in_array($jk, ['L', 'P'], true)) {
            Bootstrap::jsonErr('Jenis kelamin harus L atau P.', 422);
        }

        // Cek duplikat NIS Lokal
        $dupNis = Database::fetchOne('SELECT id FROM siswa WHERE nis_lokal = ? AND id <> ?', [$nis, $id]);
        if ($dupNis) {
            Bootstrap::jsonErr("NIS Lokal '{$nis}' sudah digunakan siswa lain.", 422);
        }
        if ($nisn !== '') {
            $dupNisn = Database::fetchOne('SELECT id FROM siswa WHERE nisn = ? AND id <> ?', [$nisn, $id]);
            if ($dupNisn) {
                Bootstrap::jsonErr("NISN '{$nisn}' sudah digunakan siswa lain.", 422);
            }
        }

        $tglLahir = !empty($in['tgl_lahir']) ? (string)$in['tgl_lahir'] : null;
        $tglTerima = !empty($in['tgl_terima']) ? (string)$in['tgl_terima'] : null;
        $jMeta = JenjangConfig::meta();
        $tingkatAwal = JenjangConfig::normalizeTingkatInput((string)($in['tingkat_awal'] ?? ''));
        if ($tingkatAwal === null) {
            $validStr = implode(', ', JenjangConfig::validTingkatValues());
            Bootstrap::jsonErr("Tingkat awal tidak valid untuk jenjang {$jMeta['kode']} (wajib: {$validStr}).", 422);
        }

        $params = [
            $nis, $nisn, $nama, $jk,
            trim((string)($in['tempat_lahir'] ?? '')),
            $tglLahir,
            trim((string)($in['alamat'] ?? '')),
            trim((string)($in['agama'] ?? 'Islam')),
            trim((string)($in['status_keluarga'] ?? 'Anak Kandung')),
            trim((string)($in['anak_ke'] ?? '')),
            trim((string)($in['no_hp'] ?? '')),
            trim((string)($in['sekolah_asal'] ?? '')),
            $tglTerima,
            $tingkatAwal,
            trim((string)($in['nama_ayah'] ?? '')),
            trim((string)($in['nama_ibu'] ?? '')),
            trim((string)($in['pekerjaan_ayah'] ?? '')),
            trim((string)($in['pekerjaan_ibu'] ?? '')),
            trim((string)($in['alamat_ortu'] ?? '')),
            trim((string)($in['nama_wali'] ?? '')),
            trim((string)($in['pekerjaan_wali'] ?? '')),
            trim((string)($in['alamat_wali'] ?? '')),
        ];

        Database::begin();
        try {
            if ($id > 0) {
                $params[] = $id;
                Database::execute(
                    'UPDATE siswa SET nis_lokal=?, nisn=?, nama=?, jk=?, tempat_lahir=?, tgl_lahir=?, alamat=?, agama=?,
                     status_keluarga=?, anak_ke=?, no_hp=?, sekolah_asal=?, tgl_terima=?, tingkat_awal=?,
                     nama_ayah=?, nama_ibu=?, pekerjaan_ayah=?, pekerjaan_ibu=?, alamat_ortu=?,
                     nama_wali=?, pekerjaan_wali=?, alamat_wali=? WHERE id=?',
                    $params
                );
                $siswaId = $id;
            } else {
                $passHash = password_hash($nisn !== '' ? $nisn : $nis, PASSWORD_BCRYPT);
                $params[] = $passHash;
                $siswaId = Database::insert(
                    'INSERT INTO siswa (nis_lokal, nisn, nama, jk, tempat_lahir, tgl_lahir, alamat, agama,
                     status_keluarga, anak_ke, no_hp, sekolah_asal, tgl_terima, tingkat_awal,
                     nama_ayah, nama_ibu, pekerjaan_ayah, pekerjaan_ibu, alamat_ortu,
                     nama_wali, pekerjaan_wali, alamat_wali, password_hash, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"aktif")',
                    $params
                );
            }

            if (!empty($in['kelas_id'])) {
                Database::execute(
                    'INSERT INTO kelas_siswa (kelas_id, siswa_id, semester_id, tahun_ajaran_id)
                     VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE kelas_id = VALUES(kelas_id)',
                    [(int)$in['kelas_id'], $siswaId, $sem['id'], $sem['tahun_ajaran_id']]
                );
            }

            Database::commit();
            Bootstrap::jsonOk(['id' => $siswaId], $id > 0 ? 'Data siswa berhasil diperbarui.' : 'Siswa baru berhasil ditambahkan.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan data siswa: ' . $e->getMessage(), 500);
        }
    }

    public static function downloadTemplate(): void
    {
        Auth::requireOperator();
        $kode = strtolower(JenjangConfig::current());
        ExcelService::streamXlsx(ExcelService::buildTemplateSiswa(), "template_siswa_{$kode}_madrapts.xlsx");
    }

    /**
     * Bulk Import Siswa dari Template Excel dengan STRICT FILTER & VALIDATOR (All-or-Nothing).
     */
    public static function importExcel(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $kelasId = (int)($_POST['kelas_id'] ?? 0);

        $ss = ExcelService::loadUploadedSpreadsheet('file');
        $existingNis = array_column(Database::fetchAll('SELECT nis_lokal FROM siswa'), 'nis_lokal');
        $existingNisn = array_column(Database::fetchAll('SELECT nisn FROM siswa WHERE nisn <> ""'), 'nisn');

        $result = ExcelService::parseSiswaExcel($ss, $existingNis, $existingNisn);
        if (!$result['valid']) {
            Bootstrap::jsonErr(
                'Import Excel DITOLAK! Ditemukan ' . count($result['errors']) . ' kesalahan format/data. Tidak ada data yang dimasukkan. Perbaiki file lalu unggah ulang.',
                422,
                $result['errors']
            );
        }

        Database::begin();
        try {
            $stmt = Database::pdo()->prepare(
                'INSERT INTO siswa (nis_lokal, nisn, nama, jk, tempat_lahir, tgl_lahir, password_hash, alamat, agama,
                 status_keluarga, anak_ke, no_hp, sekolah_asal, tgl_terima, tingkat_awal,
                 nama_ayah, nama_ibu, pekerjaan_ayah, pekerjaan_ibu, alamat_ortu,
                 nama_wali, pekerjaan_wali, alamat_wali, status)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,"aktif")'
            );
            $ksStmt = Database::pdo()->prepare(
                'INSERT IGNORE INTO kelas_siswa (kelas_id, siswa_id, semester_id, tahun_ajaran_id) VALUES (?,?,?,?)'
            );

            $count = 0;
            foreach ($result['rows'] as $s) {
                $stmt->execute([
                    $s['nis_lokal'], $s['nisn'], $s['nama'], $s['jk'], $s['tempat_lahir'], $s['tgl_lahir'],
                    password_hash($s['password'], PASSWORD_BCRYPT), $s['alamat'], $s['agama'],
                    $s['status_keluarga'], $s['anak_ke'], $s['no_hp'], $s['sekolah_asal'], $s['tgl_terima'],
                    $s['tingkat_awal'], $s['nama_ayah'], $s['nama_ibu'], $s['pekerjaan_ayah'],
                    $s['pekerjaan_ibu'], $s['alamat_ortu'], $s['nama_wali'], $s['pekerjaan_wali'], $s['alamat_wali'],
                ]);
                $newId = (int)Database::pdo()->lastInsertId();
                if ($kelasId > 0) {
                    $ksStmt->execute([$kelasId, $newId, $sem['id'], $sem['tahun_ajaran_id']]);
                }
                $count++;
            }

            Database::commit();
            Bootstrap::jsonOk(['imported' => $count], "{$count} data siswa lolos validasi dan berhasil diimpor.");
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan batch siswa: ' . $e->getMessage(), 500);
        }
    }

    public static function exportExcel(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $kelasId = (int)($_GET['kelas_id'] ?? 0);
        $sql = 'SELECT s.* FROM siswa s
                LEFT JOIN kelas_siswa ks ON ks.siswa_id = s.id AND ks.semester_id = ?
                WHERE s.status = "aktif"';
        $params = [$sem['id']];
        if ($kelasId > 0) {
            $sql .= ' AND ks.kelas_id = ?';
            $params[] = $kelasId;
        }
        $sql .= ' ORDER BY s.nama ASC';
        $rows = Database::fetchAll($sql, $params);

        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Data Siswa');
        foreach (ExcelService::SISWA_HEADERS as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValue($col . '1', $h);
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $r = 2;
        foreach ($rows as $idx => $s) {
            $vals = [
                $idx + 1, $s['nis_lokal'], $s['nisn'], $s['nama'], $s['jk'], $s['tempat_lahir'],
                $s['tgl_lahir'] ? date('d-m-Y', strtotime($s['tgl_lahir'])) : '', '',
                $s['alamat'], $s['agama'], $s['status_keluarga'], $s['anak_ke'], $s['no_hp'],
                $s['sekolah_asal'], $s['tgl_terima'] ? date('d-m-Y', strtotime($s['tgl_terima'])) : '',
                $s['tingkat_awal'], $s['nama_ayah'], $s['nama_ibu'], $s['pekerjaan_ayah'],
                $s['pekerjaan_ibu'], $s['alamat_ortu'], $s['nama_wali'], $s['pekerjaan_wali'], $s['alamat_wali'],
            ];
            foreach ($vals as $ci => $v) {
                $col = Coordinate::stringFromColumnIndex($ci + 1);
                $sh->setCellValueExplicit($col . $r, (string)$v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $r++;
        }
        ExcelService::streamXlsx($ss, 'export_siswa_madrapts.xlsx');
    }

    public static function mutasi(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $status = in_array($in['status'] ?? 'mutasi', ['mutasi', 'lulus', 'keluar'], true) ? $in['status'] : 'mutasi';
        $alasan = trim((string)($in['alasan'] ?? ''));
        $tgl = !empty($in['tgl_mutasi']) ? (string)$in['tgl_mutasi'] : date('Y-m-d');
        Database::execute('UPDATE siswa SET status=?, tgl_mutasi=?, alasan_mutasi=? WHERE id=?', [$status, $tgl, $alasan, $id]);
        Bootstrap::jsonOk(null, 'Status mutasi/alumni siswa berhasil disimpan.');
    }

    public static function batalMutasi(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('UPDATE siswa SET status="aktif", tgl_mutasi=NULL, alasan_mutasi="" WHERE id=?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Mutasi dibatalkan, siswa kembali aktif.');
    }

    public static function delete(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM siswa WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Data siswa dihapus permanen.');
    }

    public static function riwayat(): void
    {
        Auth::requireOperator();
        $siswaId = (int)($_GET['siswa_id'] ?? 0);
        $rows = Database::fetchAll(
            'SELECT ks.*, k.nama AS kelas_nama, k.tingkat, k.jurusan, s.nama AS semester_nama, ta.nama AS tahun_ajaran_nama
             FROM kelas_siswa ks
             JOIN kelas k ON k.id = ks.kelas_id
             JOIN semester s ON s.id = ks.semester_id
             JOIN tahun_ajaran ta ON ta.id = ks.tahun_ajaran_id
             WHERE ks.siswa_id = ?
             ORDER BY ta.tahun_mulai DESC, s.jenis DESC',
            [$siswaId]
        );
        Bootstrap::jsonOk($rows);
    }
}
