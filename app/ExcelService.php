<?php
declare(strict_types=1);

namespace App;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

/**
 * Layanan Import & Export Excel MadraPTS dengan STRICT VALIDATOR.
 * Jika format file, header, tipe data, duplikat, atau rentang nilai tidak valid,
 * seluruh import ditolak (all-or-nothing) dengan rincian error per baris & kolom.
 */
class ExcelService
{
    public const SISWA_HEADERS = [
        'No', 'Nis Lokal', 'NISN', 'NAMA', 'JENIS KELAMIN', 'Tempat Lahir',
        'Tgl Lahir (dd-mm-yyyy)', 'Password', 'Alamat Siswa', 'Agama',
        'Status Keluarga', 'Anak Ke', 'Nomor HP', 'Sekolah Asal', 'Tgl Terima',
        'Tingkat Awal', 'Nama Ayah', 'Nama Ibu', 'Pekerjaan Ayah', 'Pekerjaan Ibu',
        'Alamat Orang Tua', 'Nama Wali', 'Pekerjaan Wali', 'Alamat Wali',
    ];

    public const GURU_HEADERS = [
        'No', 'NUPTK', 'NIP', 'NAMA', 'JENIS KELAMIN', 'Tempat Lahir',
        'Tgl Lahir (dd-mm-yyyy)', 'Pendidikan Terakhir', 'Password',
    ];

    public const NILAI_HEADERS = ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'];
    public const KETERAMPILAN_HEADERS = ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Portofolio', 'Praktek', 'Proyek'];
    public const EKSKUL_MASTER_HEADERS = ['No', 'Nama Ekstrakurikuler', 'Username Pembina (Opsional)'];
    public const EKSKUL_NILAI_HEADERS = ['No', 'ID Siswa', 'NIS', 'NISN', 'Nama Siswa', 'Kelas', 'Kode Nilai (A/B/C/D)', 'Keterangan (Opsional)'];

    public static function ekskulPredikatFromKode(string $kode, string $namaEkskul = 'Ekstrakurikuler'): array
    {
        $k = strtoupper(trim($kode));
        return match ($k) {
            'A' => [
                'kode' => 'A',
                'predikat' => 'Sangat Baik',
                'keterangan' => "Sangat aktif dan menunjukkan prestasi sangat baik dalam kegiatan {$namaEkskul}.",
            ],
            'B' => [
                'kode' => 'B',
                'predikat' => 'Baik',
                'keterangan' => "Aktif dan menunjukkan perkembangan yang baik dalam kegiatan {$namaEkskul}.",
            ],
            'C' => [
                'kode' => 'C',
                'predikat' => 'Cukup',
                'keterangan' => "Cukup aktif dalam mengikuti kegiatan {$namaEkskul}.",
            ],
            'D' => [
                'kode' => 'D',
                'predikat' => 'Kurang',
                'keterangan' => "Perlu bimbingan dan peningkatan keaktifan dalam kegiatan {$namaEkskul}.",
            ],
            default => [
                'kode' => 'B',
                'predikat' => 'Baik',
                'keterangan' => "Aktif dan menunjukkan perkembangan yang baik dalam kegiatan {$namaEkskul}.",
            ],
        };
    }

    private static function normHeader(mixed $val): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim((string)$val)));
    }

    public static function loadUploadedSpreadsheet(string $field = 'file'): Spreadsheet
    {
        if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Bootstrap::jsonErr('File Excel tidak ditemukan atau gagal diunggah.', 400);
        }
        $file = $_FILES[$field];
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
            Bootstrap::jsonErr('Ukuran file Excel harus antara 1 byte sampai 5 MB.', 400);
        }
        $origName = (string)($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls'], true)) {
            Bootstrap::jsonErr('Format file ditolak! Wajib menggunakan file Excel (.xlsx atau .xls), bukan .' . ($ext ?: 'unknown'), 422);
        }

        // Pastikan magic bytes bukan HTML/plain text/CSV yang di-rename menjadi .xlsx
        $fp = fopen($file['tmp_name'], 'rb');
        $magic = $fp ? fread($fp, 8) : '';
        if ($fp) fclose($fp);
        $isZip = str_starts_with($magic, "PK\x03\x04");
        $isOle = str_starts_with($magic, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1");
        if (!$isZip && !$isOle) {
            Bootstrap::jsonErr('File ditolak! Isi file bukan workbook Excel yang valid (kemungkinan CSV/HTML yang diubah ekstensinya). Gunakan template resmi.', 422);
        }

        try {
            $reader = IOFactory::createReaderForFile($file['tmp_name']);
            $reader->setReadDataOnly(true);
            return $reader->load($file['tmp_name']);
        } catch (Throwable $e) {
            Bootstrap::jsonErr('Gagal membaca workbook Excel (file rusak atau format tidak didukung): ' . $e->getMessage(), 422);
        }
    }

    private static function validateHeaderRow(array $row, array $expected): array
    {
        $errors = [];
        foreach ($expected as $idx => $expTitle) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $actual = $row[$idx] ?? '';
            if (self::normHeader($actual) !== self::normHeader($expTitle)) {
                $errors[] = [
                    'row' => 1,
                    'column' => $colLetter,
                    'field' => $expTitle,
                    'message' => sprintf(
                        'Header kolom %s tidak sesuai template! Seharusnya "%s", ditemukan "%s".',
                        $colLetter,
                        $expTitle,
                        trim((string)$actual) === '' ? '(kosong)' : trim((string)$actual)
                    ),
                ];
            }
        }
        return $errors;
    }

    private static function parseDateStrict(mixed $val): array
    {
        if ($val === null || trim((string)$val) === '' || trim((string)$val) === '-') {
            return ['ok' => true, 'value' => null];
        }
        if (is_numeric($val) && (float)$val > 10000 && (float)$val < 90000) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float)$val);
                return ['ok' => true, 'value' => $dt->format('Y-m-d')];
            } catch (Throwable) {
                return ['ok' => false, 'value' => null];
            }
        }
        $s = trim((string)$val);
        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d', 'Y/m/d', 'j-n-Y', 'j/n/Y'] as $fmt) {
            $dt = \DateTimeImmutable::createFromFormat('!' . $fmt, $s);
            if ($dt && $dt->format($fmt) === $s) {
                $y = (int)$dt->format('Y');
                if ($y >= 1940 && $y <= (int)date('Y') + 1) {
                    return ['ok' => true, 'value' => $dt->format('Y-m-d')];
                }
            }
        }
        return ['ok' => false, 'value' => null];
    }

    /**
     * Parse & validasi ketat file Excel Import Siswa (24 kolom standar madrasah).
     * Rentang Tingkat Awal menyesuaikan jenjang terkunci (MI: 1-6, MTs: 7-9, MA: 10-12).
     */
    public static function parseSiswaExcel(Spreadsheet $spreadsheet, array $existingNis, array $existingNisn, ?string $jenjang = null): array
    {
        $jMeta = JenjangConfig::meta($jenjang);
        $validAngka = implode(', ', array_map(fn($t) => (string)$t['value'], $jMeta['tingkat_list']));
        $validRomawi = implode(', ', array_map(fn($t) => (string)$t['roman'], $jMeta['tingkat_list']));

        $sheet = $spreadsheet->getActiveSheet();
        $allRows = $sheet->toArray(null, true, false, false);
        if (count($allRows) < 2) {
            return [
                'valid' => false,
                'rows' => [],
                'errors' => [['row' => 1, 'column' => 'A', 'field' => 'Workbook', 'message' => 'File Excel kosong atau tidak memiliki baris data siswa.']],
            ];
        }

        // 1. Validasi eksak 24 kolom header pada baris 1
        $headerErrors = self::validateHeaderRow($allRows[0], self::SISWA_HEADERS);
        if (!empty($headerErrors)) {
            return ['valid' => false, 'rows' => [], 'errors' => $headerErrors];
        }

        $errors = [];
        $parsed = [];
        $seenNis = [];
        $seenNisn = [];
        $existingNisSet = array_flip($existingNis);
        $existingNisnSet = array_flip(array_filter($existingNisn));
        $validAgama = ['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'budha', 'konghucu', 'khonghucu'];

        for ($i = 1; $i < count($allRows); $i++) {
            $rowNum = $i + 1;
            $r = $allRows[$i];

            // Lewati baris kosong total atau baris "Contoh"
            $noCol = strtolower(trim((string)($r[0] ?? '')));
            $nonEmpty = array_filter($r, fn($v) => trim((string)$v) !== '');
            if (empty($nonEmpty) || $noCol === 'contoh') {
                continue;
            }

            $nis = trim((string)($r[1] ?? ''));
            $nisn = preg_replace('/\s+/', '', trim((string)($r[2] ?? '')));
            $nama = trim((string)($r[3] ?? ''));
            $jk = strtoupper(trim((string)($r[4] ?? '')));
            $tempatLahir = trim((string)($r[5] ?? ''));
            $tglLahirRaw = $r[6] ?? null;
            $password = trim((string)($r[7] ?? ''));
            $alamat = trim((string)($r[8] ?? ''));
            $agama = trim((string)($r[9] ?? ''));
            $statusKel = trim((string)($r[10] ?? ''));
            $anakKe = trim((string)($r[11] ?? ''));
            $noHp = trim((string)($r[12] ?? ''));
            $sekolahAsal = trim((string)($r[13] ?? ''));
            $tglTerimaRaw = $r[14] ?? null;
            $tingkatAwalRaw = trim((string)($r[15] ?? ''));

            if ($nis === '') {
                $errors[] = ['row' => $rowNum, 'column' => 'B', 'field' => 'Nis Lokal', 'message' => 'NIS Lokal wajib diisi.'];
            } elseif (isset($seenNis[$nis])) {
                $errors[] = ['row' => $rowNum, 'column' => 'B', 'field' => 'Nis Lokal', 'message' => "NIS Lokal '{$nis}' duplikat di dalam file (sama dengan baris {$seenNis[$nis]})."];
            } elseif (isset($existingNisSet[$nis])) {
                $errors[] = ['row' => $rowNum, 'column' => 'B', 'field' => 'Nis Lokal', 'message' => "NIS Lokal '{$nis}' sudah terdaftar di database."];
            } else {
                $seenNis[$nis] = $rowNum;
            }

            if ($nisn !== '' && $nisn !== '-') {
                if (!preg_match('/^\d{10}$/', $nisn)) {
                    $errors[] = ['row' => $rowNum, 'column' => 'C', 'field' => 'NISN', 'message' => "NISN '{$nisn}' tidak valid — harus tepat 10 digit angka."];
                } elseif (isset($seenNisn[$nisn])) {
                    $errors[] = ['row' => $rowNum, 'column' => 'C', 'field' => 'NISN', 'message' => "NISN '{$nisn}' duplikat di dalam file (sama dengan baris {$seenNisn[$nisn]})."];
                } elseif (isset($existingNisnSet[$nisn])) {
                    $errors[] = ['row' => $rowNum, 'column' => 'C', 'field' => 'NISN', 'message' => "NISN '{$nisn}' sudah terdaftar di database."];
                } else {
                    $seenNisn[$nisn] = $rowNum;
                }
            } else {
                $nisn = '';
            }

            if (mb_strlen($nama) < 2) {
                $errors[] = ['row' => $rowNum, 'column' => 'D', 'field' => 'NAMA', 'message' => 'Nama siswa wajib diisi (minimal 2 karakter).'];
            }

            if (!in_array($jk, ['L', 'P'], true)) {
                $errors[] = ['row' => $rowNum, 'column' => 'E', 'field' => 'JENIS KELAMIN', 'message' => "Jenis Kelamin '{$jk}' tidak valid — wajib 'L' atau 'P'."];
            }

            $tglLahir = self::parseDateStrict($tglLahirRaw);
            if (!$tglLahir['ok']) {
                $errors[] = ['row' => $rowNum, 'column' => 'G', 'field' => 'Tgl Lahir', 'message' => 'Format tanggal lahir salah — gunakan dd-mm-yyyy (contoh: 17-08-2009).'];
            }

            $tglTerima = self::parseDateStrict($tglTerimaRaw);
            if (!$tglTerima['ok']) {
                $errors[] = ['row' => $rowNum, 'column' => 'O', 'field' => 'Tgl Terima', 'message' => 'Format Tgl Terima salah — gunakan dd-mm-yyyy.'];
            }

            if ($agama !== '' && !in_array(strtolower($agama), $validAgama, true)) {
                $errors[] = ['row' => $rowNum, 'column' => 'J', 'field' => 'Agama', 'message' => "Agama '{$agama}' tidak dikenal (pilih: Islam, Kristen, Katolik, Hindu, Buddha, Konghucu)."];
            }

            $tingkatAwal = JenjangConfig::normalizeTingkatInput($tingkatAwalRaw, $jMeta['kode']);
            if ($tingkatAwal === null) {
                $errors[] = ['row' => $rowNum, 'column' => 'P', 'field' => 'Tingkat Awal', 'message' => "Tingkat Awal '{$tingkatAwalRaw}' tidak valid untuk {$jMeta['kode']} — wajib {$validAngka} (atau {$validRomawi})."];
            }

            $parsed[] = [
                'nis_lokal' => $nis,
                'nisn' => $nisn,
                'nama' => $nama,
                'jk' => $jk,
                'tempat_lahir' => $tempatLahir,
                'tgl_lahir' => $tglLahir['value'],
                'password' => $password !== '' ? $password : ($nisn !== '' ? $nisn : $nis),
                'alamat' => $alamat,
                'agama' => $agama !== '' ? ucfirst(strtolower($agama)) : 'Islam',
                'status_keluarga' => $statusKel !== '' ? $statusKel : 'Anak Kandung',
                'anak_ke' => $anakKe,
                'no_hp' => $noHp,
                'sekolah_asal' => $sekolahAsal,
                'tgl_terima' => $tglTerima['value'],
                'tingkat_awal' => $tingkatAwal ?? (string)$jMeta['tingkat_default'],
                'nama_ayah' => trim((string)($r[16] ?? '')),
                'nama_ibu' => trim((string)($r[17] ?? '')),
                'pekerjaan_ayah' => trim((string)($r[18] ?? '')),
                'pekerjaan_ibu' => trim((string)($r[19] ?? '')),
                'alamat_ortu' => trim((string)($r[20] ?? '')),
                'nama_wali' => trim((string)($r[21] ?? '')),
                'pekerjaan_wali' => trim((string)($r[22] ?? '')),
                'alamat_wali' => trim((string)($r[23] ?? '')),
            ];
        }

        if (empty($parsed) && empty($errors)) {
            $errors[] = ['row' => 2, 'column' => 'A', 'field' => 'Data', 'message' => 'Tidak ada baris siswa yang dapat diimpor.'];
        }

        return [
            'valid' => empty($errors),
            'rows' => $parsed,
            'errors' => $errors,
        ];
    }

    /**
     * Parse & validasi ketat Import Guru (9 kolom standar madrasah).
     */
    public static function parseGuruExcel(Spreadsheet $spreadsheet, array $existingUsernames): array
    {
        $allRows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        if (count($allRows) < 2) {
            return ['valid' => false, 'rows' => [], 'errors' => [['row' => 1, 'column' => 'A', 'field' => 'Workbook', 'message' => 'File Excel guru kosong.']]];
        }
        $headerErrors = self::validateHeaderRow($allRows[0], self::GURU_HEADERS);
        if (!empty($headerErrors)) {
            return ['valid' => false, 'rows' => [], 'errors' => $headerErrors];
        }

        $errors = [];
        $parsed = [];
        $usedUsernames = array_flip($existingUsernames);

        for ($i = 1; $i < count($allRows); $i++) {
            $rowNum = $i + 1;
            $r = $allRows[$i];
            $noCol = strtolower(trim((string)($r[0] ?? '')));
            $nonEmpty = array_filter($r, fn($v) => trim((string)$v) !== '');
            if (empty($nonEmpty) || $noCol === 'contoh') continue;

            $nuptk = trim((string)($r[1] ?? ''));
            $nip = trim((string)($r[2] ?? ''));
            $nama = trim((string)($r[3] ?? ''));
            $jk = strtoupper(trim((string)($r[4] ?? '')));
            $tempat = trim((string)($r[5] ?? ''));
            $tglLahir = self::parseDateStrict($r[6] ?? null);
            $pendidikan = trim((string)($r[7] ?? ''));
            $password = trim((string)($r[8] ?? ''));

            if (mb_strlen($nama) < 2) {
                $errors[] = ['row' => $rowNum, 'column' => 'D', 'field' => 'NAMA', 'message' => 'Nama guru wajib diisi (minimal 2 karakter).'];
            }
            if (!in_array($jk, ['L', 'P'], true)) {
                $errors[] = ['row' => $rowNum, 'column' => 'E', 'field' => 'JENIS KELAMIN', 'message' => "Jenis Kelamin '{$jk}' wajib 'L' atau 'P'."];
            }
            if (!$tglLahir['ok']) {
                $errors[] = ['row' => $rowNum, 'column' => 'G', 'field' => 'Tgl Lahir', 'message' => 'Format tanggal lahir salah — gunakan dd-mm-yyyy.'];
            }

            $baseUser = ($nuptk !== '' && $nuptk !== '-')
                ? preg_replace('/[^a-zA-Z0-9._-]/', '', $nuptk)
                : (($nip !== '' && $nip !== '-')
                    ? preg_replace('/[^a-zA-Z0-9._-]/', '', $nip)
                    : strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode(',', $nama)[0])));
            if ($baseUser === '') $baseUser = 'guru' . $rowNum;
            $username = $baseUser;
            $suffix = 1;
            while (isset($usedUsernames[$username])) {
                $username = $baseUser . $suffix++;
            }
            $usedUsernames[$username] = true;

            $parsed[] = [
                'nuptk' => $nuptk === '-' ? '' : $nuptk,
                'nip' => $nip === '-' ? '' : $nip,
                'nama' => $nama,
                'jk' => $jk,
                'tempat_lahir' => $tempat,
                'tgl_lahir' => $tglLahir['value'],
                'pendidikan' => $pendidikan,
                'username' => $username,
                'password' => $password !== '' ? $password : '123456',
            ];
        }

        if (empty($parsed) && empty($errors)) {
            $errors[] = ['row' => 2, 'column' => 'A', 'field' => 'Data', 'message' => 'Tidak ada baris guru valid yang ditemukan.'];
        }
        return ['valid' => empty($errors), 'rows' => $parsed, 'errors' => $errors];
    }

    /**
     * Parse & validasi ketat Import Nilai (header di baris 6 atau baris 1).
     */
    public static function parseNilaiExcel(Spreadsheet $spreadsheet, array $validSiswaIds, bool $isKeterampilan = false): array
    {
        $allRows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        // Header tabel berada di baris 6 (index 5), fallback cek baris 1 (index 0)
        $expected = $isKeterampilan ? self::KETERAMPILAN_HEADERS : self::NILAI_HEADERS;
        $headerIdx = null;
        foreach ([5, 0] as $cand) {
            if (isset($allRows[$cand]) && empty(self::validateHeaderRow($allRows[$cand], $expected))) {
                $headerIdx = $cand;
                break;
            }
        }
        if ($headerIdx === null) {
            $checkRow = $allRows[5] ?? ($allRows[0] ?? []);
            return [
                'valid' => false,
                'rows' => [],
                'errors' => self::validateHeaderRow($checkRow, $expected),
            ];
        }

        $validSet = array_flip($validSiswaIds);
        $errors = [];
        $parsed = [];

        for ($i = $headerIdx + 1; $i < count($allRows); $i++) {
            $rowNum = $i + 1;
            $r = $allRows[$i];
            $nonEmpty = array_filter($r, fn($v) => trim((string)$v) !== '');
            if (empty($nonEmpty)) continue;

            $sid = (int)($r[1] ?? 0);
            if ($sid <= 0 || !isset($validSet[$sid])) {
                $errors[] = ['row' => $rowNum, 'column' => 'B', 'field' => 'ID Siswa', 'message' => "ID Siswa '{$r[1]}' tidak terdaftar di kelas ini."];
                continue;
            }

            if ($isKeterampilan) {
                $entry = ['siswa_id' => $sid, 'portofolio' => null, 'praktek' => null, 'proyek' => null];
                foreach ([5 => ['F', 'portofolio'], 6 => ['G', 'praktek'], 7 => ['H', 'proyek']] as $ci => [$col, $key]) {
                    $raw = trim((string)($r[$ci] ?? ''));
                    if ($raw === '') continue;
                    $rawNum = str_replace(',', '.', $raw);
                    if (!is_numeric($rawNum) || (float)$rawNum < 0 || (float)$rawNum > 100) {
                        $errors[] = ['row' => $rowNum, 'column' => $col, 'field' => ucfirst($key), 'message' => "Nilai '{$raw}' harus berupa angka 0 s/d 100."];
                    } else {
                        $entry[$key] = round((float)$rawNum, 2);
                    }
                }
                $parsed[] = $entry;
            } else {
                $raw = trim((string)($r[5] ?? ''));
                if ($raw === '') continue;
                $rawNum = str_replace(',', '.', $raw);
                if (!is_numeric($rawNum) || (float)$rawNum < 0 || (float)$rawNum > 100) {
                    $errors[] = ['row' => $rowNum, 'column' => 'F', 'field' => 'Nilai', 'message' => "Nilai '{$raw}' harus berupa angka 0 s/d 100."];
                } else {
                    $parsed[] = ['siswa_id' => $sid, 'nilai' => round((float)$rawNum, 2)];
                }
            }
        }

        if (empty($parsed) && empty($errors)) {
            $errors[] = ['row' => $headerIdx + 2, 'column' => 'F', 'field' => 'Nilai', 'message' => 'Tidak ada nilai yang diisi pada file Excel.'];
        }

        return ['valid' => empty($errors), 'rows' => $parsed, 'errors' => $errors];
    }

    public static function streamXlsx(Spreadsheet $spreadsheet, string $filename): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public static function buildTemplateSiswa(?string $jenjang = null): Spreadsheet
    {
        $jMeta = JenjangConfig::meta($jenjang);
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Template Siswa ' . $jMeta['kode']);
        foreach (self::SISWA_HEADERS as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValue($col . '1', $h);
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('A1:X1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '000000']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $contohAsal = match ($jMeta['kode']) {
            'MI' => 'RA Al-Hidayah',
            'MTs' => 'MI Negeri 1',
            default => 'MTsN 1',
        };
        $contohTgl = match ($jMeta['kode']) {
            'MI' => '17-08-2018',
            'MTs' => '17-08-2012',
            default => '17-08-2009',
        };
        // Baris contoh (otomatis dilewati parser)
        $contoh = ['Contoh', '2025001', '0091234567', 'Ahmad Fauzi', 'L', 'Bandung', $contohTgl, '123456', 'Jl. Madrasah No. 10', 'Islam', 'Anak Kandung', '1', '08123456789', $contohAsal, '15-07-2025', (string)$jMeta['tingkat_default'], 'Budi Santoso', 'Siti Aminah', 'Wiraswasta', 'Ibu Rumah Tangga', 'Jl. Madrasah No. 10', '', '', ''];
        foreach ($contoh as $i => $v) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValueExplicit($col . '2', $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }
        return $ss;
    }

    public static function buildTemplateGuru(?string $jenjang = null): Spreadsheet
    {
        $jMeta = JenjangConfig::meta($jenjang);
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Template Guru ' . $jMeta['kode']);
        foreach (self::GURU_HEADERS as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValue($col . '1', $h);
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $contoh = ['Contoh', '1234567890123456', '198501012010011001', 'Drs. H. Abdullah, M.Pd', 'L', 'Jakarta', '01-01-1985', 'Magister (S2)', '123456'];
        foreach ($contoh as $i => $v) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValueExplicit($col . '2', $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }
        return $ss;
    }

    public static function buildTemplateNilai(array $meta, array $siswas, bool $isKeterampilan = false): Spreadsheet
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Template Nilai');
        $lastCol = $isKeterampilan ? 'H' : 'F';

        $sh->mergeCells("A1:{$lastCol}1");
        $sh->setCellValue('A1', strtoupper($meta['judul'] ?? 'DAFTAR NILAI PENILAIAN TENGAH SEMESTER'));
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sh->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sh->setCellValue('A2', 'Nama Penilaian');
        $sh->mergeCells('B2:C2');
        $sh->setCellValue('B2', $meta['nama_penilaian'] ?? 'PTS / Harian');
        $sh->setCellValue('D2', 'Kelas/Mapel:');
        $sh->mergeCells("E2:{$lastCol}2");
        $sh->setCellValue('E2', ($meta['kelas_nama'] ?? '') . ' / ' . ($meta['mapel_nama'] ?? ''));

        $sh->setCellValue('A3', 'Materi');
        $sh->mergeCells("B3:{$lastCol}4");
        $sh->setCellValue('B3', $meta['materi'] ?? '');

        $headers = $isKeterampilan ? self::KETERAMPILAN_HEADERS : self::NILAI_HEADERS;
        foreach ($headers as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValue($col . '6', $h);
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle("A6:{$lastCol}6")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $row = 7;
        foreach ($siswas as $idx => $s) {
            $sh->setCellValue('A' . $row, $idx + 1);
            $sh->setCellValue('B' . $row, (int)$s['id']);
            $sh->setCellValueExplicit('C' . $row, (string)($s['nis_lokal'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sh->setCellValueExplicit('D' . $row, (string)($s['nisn'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sh->setCellValue('E' . $row, $s['nama']);
            if (!$isKeterampilan && isset($s['nilai']) && $s['nilai'] !== null) {
                $sh->setCellValue('F' . $row, (float)$s['nilai']);
            }
            $row++;
        }
        return $ss;
    }

    public static function buildLeggerExcel(array $meta, array $mapels, array $rows): Spreadsheet
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Legger PTS');

        $totalCols = 5 + count($mapels) + 3; // No, NIS, NISN, Nama, JK, [mapels...], Jumlah, Rata-rata, Ranking
        $lastCol = Coordinate::stringFromColumnIndex($totalCols);

        $sh->mergeCells("A1:{$lastCol}1");
        $sh->setCellValue('A1', 'LEGGER NILAI PENILAIAN TENGAH SEMESTER (PTS)');
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sh->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sh->setCellValue('A2', 'Madrasah:');
        $sh->setCellValue('B2', $meta['lembaga_nama'] ?? '');
        $sh->setCellValue('E2', 'Semester:');
        $sh->setCellValue('F2', ($meta['semester_nama'] ?? '') . ' ' . ($meta['tahun_ajaran_nama'] ?? ''));

        $sh->setCellValue('A3', 'Kelas:');
        $sh->setCellValue('B3', $meta['kelas_nama'] ?? '');
        $sh->setCellValue('E3', 'Wali Kelas:');
        $sh->setCellValue('F3', $meta['walas_nama'] ?? '-');

        $baseHeaders = ['No', 'NIS', 'NISN', 'Nama Siswa', 'JK'];
        $c = 1;
        foreach ($baseHeaders as $bh) {
            $col = Coordinate::stringFromColumnIndex($c++);
            $sh->setCellValue($col . '5', $bh);
        }
        foreach ($mapels as $m) {
            $col = Coordinate::stringFromColumnIndex($c++);
            $sh->setCellValue($col . '5', $m['nama_singkat'] ?: $m['kode'] ?: $m['nama']);
        }
        foreach (['Jumlah', 'Rata-Rata', 'Peringkat'] as $th) {
            $col = Coordinate::stringFromColumnIndex($c++);
            $sh->setCellValue($col . '5', $th);
        }

        $sh->getStyle("A5:{$lastCol}5")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $rNum = 6;
        foreach ($rows as $idx => $s) {
            $c = 1;
            $sh->setCellValue(Coordinate::stringFromColumnIndex($c++) . $rNum, $idx + 1);
            $sh->setCellValueExplicit(Coordinate::stringFromColumnIndex($c++) . $rNum, (string)$s['nis_lokal'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sh->setCellValueExplicit(Coordinate::stringFromColumnIndex($c++) . $rNum, (string)$s['nisn'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sh->setCellValue(Coordinate::stringFromColumnIndex($c++) . $rNum, $s['nama']);
            $sh->setCellValue(Coordinate::stringFromColumnIndex($c++) . $rNum, $s['jk']);
            foreach ($mapels as $m) {
                $val = $s['nilai_mapel'][$m['id']] ?? '';
                $sh->setCellValue(Coordinate::stringFromColumnIndex($c++) . $rNum, $val !== '' ? (float)$val : '-');
            }
            $sh->setCellValue(Coordinate::stringFromColumnIndex($c++) . $rNum, $s['jumlah']);
            $sh->setCellValue(Coordinate::stringFromColumnIndex($c++) . $rNum, $s['rata_rata']);
            $sh->setCellValue(Coordinate::stringFromColumnIndex($c++) . $rNum, $s['peringkat']);
            $rNum++;
        }

        for ($i = 1; $i <= $totalCols; $i++) {
            $sh->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        return $ss;
    }

    public static function buildTemplateEkskulMaster(): Spreadsheet
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Template Ekstrakurikuler');
        foreach (self::EKSKUL_MASTER_HEADERS as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValue($col . '1', $h);
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFF00']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sh->fromArray(['Contoh', 'Pramuka', ''], null, 'A2');
        return $ss;
    }

    public static function parseEkskulMasterExcel(Spreadsheet $spreadsheet, array $guruByUsername): array
    {
        $allRows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        if (count($allRows) < 2) {
            return ['valid' => false, 'rows' => [], 'errors' => [['row' => 1, 'column' => 'A', 'field' => 'Workbook', 'message' => 'File Excel ekstrakurikuler kosong.']]];
        }
        $headerErrors = self::validateHeaderRow($allRows[0], self::EKSKUL_MASTER_HEADERS);
        if (!empty($headerErrors)) {
            return ['valid' => false, 'rows' => [], 'errors' => $headerErrors];
        }
        $errors = [];
        $rows = [];
        $seen = [];
        for ($i = 1; $i < count($allRows); $i++) {
            $rowNum = $i + 1;
            $r = $allRows[$i];
            $noCol = strtolower(trim((string)($r[0] ?? '')));
            $nonEmpty = array_filter($r, fn($v) => trim((string)$v) !== '');
            if (empty($nonEmpty) || $noCol === 'contoh') continue;

            $nama = trim((string)($r[1] ?? ''));
            $uPembina = trim((string)($r[2] ?? ''));
            if (mb_strlen($nama) < 2) {
                $errors[] = ['row' => $rowNum, 'column' => 'B', 'field' => 'Nama Ekstrakurikuler', 'message' => 'Nama ekstrakurikuler wajib diisi (minimal 2 karakter).'];
                continue;
            }
            $key = strtolower($nama);
            if (isset($seen[$key])) {
                $errors[] = ['row' => $rowNum, 'column' => 'B', 'field' => 'Nama Ekstrakurikuler', 'message' => "Nama '{$nama}' duplikat di dalam file."];
                continue;
            }
            $seen[$key] = $rowNum;

            $guruId = null;
            if ($uPembina !== '' && $uPembina !== '-') {
                if (!isset($guruByUsername[$uPembina])) {
                    $errors[] = ['row' => $rowNum, 'column' => 'C', 'field' => 'Username Pembina', 'message' => "Username pembina '{$uPembina}' tidak ditemukan pada data guru aktif."];
                    continue;
                }
                $guruId = (int)$guruByUsername[$uPembina];
            }
            $rows[] = ['nama' => $nama, 'pembina_guru_id' => $guruId];
        }
        if (empty($rows) && empty($errors)) {
            $errors[] = ['row' => 2, 'column' => 'B', 'field' => 'Data', 'message' => 'Tidak ada baris ekstrakurikuler yang valid.'];
        }
        return ['valid' => empty($errors), 'rows' => $rows, 'errors' => $errors];
    }

    public static function buildTemplateEkskulNilai(array $ekskul, array $peserta): Spreadsheet
    {
        $ss = new Spreadsheet();
        $sh = $ss->getActiveSheet();
        $sh->setTitle('Nilai Ekskul');

        $sh->mergeCells('A1:H1');
        $sh->setCellValue('A1', 'DAFTAR NILAI EKSTRAKURIKULER: ' . strtoupper((string)($ekskul['nama'] ?? '')));
        $sh->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sh->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sh->mergeCells('A2:H2');
        $sh->setCellValue('A2', 'Petunjuk: Isi kolom Kode Nilai hanya dengan A (Sangat Baik), B (Baik), C (Cukup), atau D (Kurang). Keterangan boleh dikosongkan untuk otomatis.');

        foreach (self::EKSKUL_NILAI_HEADERS as $i => $h) {
            $col = Coordinate::stringFromColumnIndex($i + 1);
            $sh->setCellValue($col . '4', $h);
            $sh->getColumnDimension($col)->setAutoSize(true);
        }
        $sh->getStyle('A4:H4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $r = 5;
        foreach ($peserta as $idx => $p) {
            $sh->setCellValue('A' . $r, $idx + 1);
            $sh->setCellValue('B' . $r, (int)$p['siswa_id']);
            $sh->setCellValueExplicit('C' . $r, (string)($p['nis_lokal'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sh->setCellValueExplicit('D' . $r, (string)($p['nisn'] ?? ''), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sh->setCellValue('E' . $r, $p['nama']);
            $sh->setCellValue('F' . $r, $p['kelas_nama'] ?? '-');
            $sh->setCellValue('G' . $r, $p['kode_nilai'] ?? 'B');
            $sh->setCellValue('H' . $r, $p['keterangan'] ?? '');
            $r++;
        }
        return $ss;
    }

    public static function parseEkskulNilaiExcel(Spreadsheet $spreadsheet, array $validSiswaIds, string $namaEkskul): array
    {
        $allRows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        $headerIdx = null;
        foreach ([3, 0] as $cand) {
            if (isset($allRows[$cand]) && empty(self::validateHeaderRow($allRows[$cand], self::EKSKUL_NILAI_HEADERS))) {
                $headerIdx = $cand;
                break;
            }
        }
        if ($headerIdx === null) {
            return ['valid' => false, 'rows' => [], 'errors' => self::validateHeaderRow($allRows[3] ?? ($allRows[0] ?? []), self::EKSKUL_NILAI_HEADERS)];
        }
        $validSet = array_flip($validSiswaIds);
        $errors = [];
        $rows = [];
        for ($i = $headerIdx + 1; $i < count($allRows); $i++) {
            $rowNum = $i + 1;
            $r = $allRows[$i];
            $nonEmpty = array_filter($r, fn($v) => trim((string)$v) !== '');
            if (empty($nonEmpty)) continue;

            $sid = (int)($r[1] ?? 0);
            if ($sid <= 0 || !isset($validSet[$sid])) {
                $errors[] = ['row' => $rowNum, 'column' => 'B', 'field' => 'ID Siswa', 'message' => "ID Siswa '{$r[1]}' tidak ditemukan pada daftar siswa aktif."];
                continue;
            }
            $kode = strtoupper(trim((string)($r[6] ?? '')));
            if (!in_array($kode, ['A', 'B', 'C', 'D'], true)) {
                $errors[] = ['row' => $rowNum, 'column' => 'G', 'field' => 'Kode Nilai', 'message' => "Kode Nilai '{$kode}' ditolak! Wajib hanya huruf A, B, C, atau D."];
                continue;
            }
            $mapped = self::ekskulPredikatFromKode($kode, $namaEkskul);
            $ket = trim((string)($r[7] ?? ''));
            $rows[] = [
                'siswa_id' => $sid,
                'kode_nilai' => $mapped['kode'],
                'predikat' => $mapped['predikat'],
                'keterangan' => $ket !== '' ? $ket : $mapped['keterangan'],
            ];
        }
        if (empty($rows) && empty($errors)) {
            $errors[] = ['row' => $headerIdx + 2, 'column' => 'G', 'field' => 'Kode Nilai', 'message' => 'Tidak ada baris nilai ekstrakurikuler untuk diimpor.'];
        }
        return ['valid' => empty($errors), 'rows' => $rows, 'errors' => $errors];
    }
}
