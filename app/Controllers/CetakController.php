<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\ExcelService;
use App\JenjangConfig;

class CetakController
{
    public static function statusNilai(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $kelasId = (int)($_GET['kelas_id'] ?? 0);

        $sql = 'SELECT a.id AS ajar_id, a.kelas_id, a.jtm, a.kkm, a.kirim_pengetahuan, a.kirim_keterampilan, a.kirim_sikap, a.lock_nilai,
                       k.nama AS kelas_nama, k.tingkat, k.kurikulum_id,
                       m.nama AS mapel_nama, m.kode AS mapel_kode, m.kelompok, g.nama AS guru_nama,
                       (SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.kelas_id = a.kelas_id) AS total_siswa,
                       (SELECT COUNT(*) FROM nilai_pts_siswa p WHERE p.ajar_id = a.id AND p.nilai_akhir > 0) AS siswa_dinilai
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

    /**
     * Bangun paket data lengkap untuk cetak Rapor PTS (1 siswa atau 1 kelas penuh).
     */
    public static function raporData(): void
    {
        Auth::requireAuth();
        $sem = Auth::activeSemester();
        $kelasId = (int)($_GET['kelas_id'] ?? 0);
        $siswaId = (int)($_GET['siswa_id'] ?? 0);

        if ($kelasId <= 0) Bootstrap::jsonErr('Pilih kelas terlebih dahulu.', 422);

        $kelas = Database::fetchOne(
            'SELECT k.*, g.nama AS walas_nama, g.nip AS walas_nip, g.ttd_image AS walas_ttd
             FROM kelas k
             LEFT JOIN guru g ON g.id = k.wali_kelas_id
             WHERE k.id = ?',
            [$kelasId]
        );
        if (!$kelas) Bootstrap::jsonErr('Kelas tidak ditemukan.', 404);

        $lembaga = Database::fetchOne('SELECT * FROM lembaga LIMIT 1') ?: [];
        $jMeta = JenjangConfig::meta();
        $cetak = Database::fetchOne('SELECT * FROM pengaturan_cetak WHERE semester_id = ?', [$sem['id']]);
        if (!$cetak) {
            $cetak = [
                'judul_rapor' => 'CAPAIAN HASIL PENILAIAN TENGAH SEMESTER (PTS)',
                'subjudul_rapor' => strtoupper((string)($lembaga['nama'] ?? $jMeta['nama_lengkap'])),
                'cetak_tempat' => (string)($lembaga['kabupaten'] ?? ''),
                'cetak_tanggal' => date('Y-m-d'),
                'cetak_watermark' => '',
                'watermark_logo' => 0,
                'watermark_opacity' => 0.08,
                'kertas' => 'A4',
                'orientasi' => 'portrait',
                'margin_top' => 12,
                'margin_bottom' => 12,
                'margin_left' => 15,
                'margin_right' => 15,
                'font_size' => 11,
                'line_height' => 1.35,
                'kop_tampil' => 1,
                'kop_baris1' => '',
                'kop_baris2' => strtoupper((string)($lembaga['nama'] ?? '')),
                'kop_baris3' => (string)($lembaga['alamat'] ?? ''),
                'kop_logo_kiri' => 1,
                'kop_logo_kanan' => 0,
                'tampil_nomor_halaman' => 1,
                'footer_teks' => 'Rapor Penilaian Tengah Semester (PTS)',
                'tampil_sampul' => 1,
                'tampil_identitas' => 1,
                'tampil_sikap' => 1,
                'tampil_kkm' => 1,
                'tampil_predikat' => 1,
                'tampil_deskripsi' => 1,
                'tampil_p5ra' => 1,
                'tampil_kokurikuler' => 1,
                'tampil_ekstra' => 1,
                'tampil_prestasi' => 1,
                'tampil_absen' => 1,
                'tampil_catatan' => 1,
                'tampil_tanggapan_ortu' => 1,
                'tampil_qr' => 1,
                'tampil_ttd_ortu' => 1,
                'tampil_ttd_walas' => 1,
                'tampil_ttd_kepala' => 1,
                'label_ttd_ortu' => 'Orang Tua / Wali',
                'label_ttd_walas' => 'Wali Kelas',
                'label_ttd_kepala' => 'Kepala Madrasah',
                'urutan_seksi' => ['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan'],
            ];
        } else {
            $cetak['urutan_seksi'] = json_decode((string)$cetak['urutan_seksi'], true) ?: ['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan'];
        }

        $siswaSql = 'SELECT s.* FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id WHERE ks.kelas_id = ? AND s.status = "aktif"';
        $siswaParams = [$kelasId];
        if ($siswaId > 0) {
            $siswaSql .= ' AND s.id = ?';
            $siswaParams[] = $siswaId;
        }
        $siswaSql .= ' ORDER BY s.nama ASC';
        $siswas = Database::fetchAll($siswaSql, $siswaParams);

        $ajars = Database::fetchAll(
            'SELECT a.*, m.kode AS mapel_kode, m.nama AS mapel_nama, m.nama_singkat, m.kelompok, m.sub_kelompok, m.urutan, g.nama AS guru_nama
             FROM ajar a
             JOIN mapel m ON m.id = a.mapel_id
             JOIN guru g ON g.id = a.guru_id
             WHERE a.kelas_id = ?
             ORDER BY m.urutan ASC',
            [$kelasId]
        );

        // Preload semua nilai per kelas agar cepat (O(1) query per tabel)
        $ptsRows = Database::fetchAll(
            'SELECT p.* FROM nilai_pts_siswa p JOIN ajar a ON a.id = p.ajar_id WHERE a.kelas_id = ?',
            [$kelasId]
        );
        $ptsIdx = [];
        foreach ($ptsRows as $r) $ptsIdx[(int)$r['siswa_id']][(int)$r['ajar_id']] = $r;

        $ketRows = Database::fetchAll(
            'SELECT r.* FROM nilai_keterampilan_rekap r JOIN ajar a ON a.id = r.ajar_id WHERE a.kelas_id = ?',
            [$kelasId]
        );
        $ketIdx = [];
        foreach ($ketRows as $r) $ketIdx[(int)$r['siswa_id']][(int)$r['ajar_id']] = $r;

        $absenRows = Database::fetchAll('SELECT * FROM walas_absen WHERE kelas_id = ? AND semester_id = ?', [$kelasId, $sem['id']]);
        $absenIdx = [];
        foreach ($absenRows as $r) $absenIdx[(int)$r['siswa_id']] = $r;

        $catatanRows = Database::fetchAll('SELECT * FROM walas_catatan WHERE kelas_id = ? AND semester_id = ?', [$kelasId, $sem['id']]);
        $catatanIdx = [];
        foreach ($catatanRows as $r) $catatanIdx[(int)$r['siswa_id']] = $r['catatan'];

        $prestasiRows = Database::fetchAll('SELECT * FROM walas_prestasi WHERE kelas_id = ? AND semester_id = ?', [$kelasId, $sem['id']]);
        $prestasiIdx = [];
        foreach ($prestasiRows as $r) $prestasiIdx[(int)$r['siswa_id']][] = $r;

        $sikapRows = Database::fetchAll('SELECT * FROM walas_sikap WHERE kelas_id = ? AND semester_id = ?', [$kelasId, $sem['id']]);
        $sikapIdx = [];
        foreach ($sikapRows as $r) $sikapIdx[(int)$r['siswa_id']][$r['jenis']] = $r;

        $ekskulRows = Database::fetchAll(
            'SELECT en.*, e.nama AS ekskul_nama
             FROM ekstrakurikuler_nilai en
             JOIN ekstrakurikuler e ON e.id = en.ekstrakurikuler_id
             WHERE e.semester_id = ?',
            [$sem['id']]
        );
        $ekskulIdx = [];
        foreach ($ekskulRows as $r) $ekskulIdx[(int)$r['siswa_id']][] = $r;

        $p5Rows = Database::fetchAll(
            'SELECT pn.*, pr.tema, pr.judul AS proyek_judul, pr.deskripsi AS proyek_deskripsi,
                    t.dimensi, t.elemen, t.subelemen, t.nilai_ra, t.target_detail
             FROM p5ra_nilai pn
             JOIN p5ra_proyek pr ON pr.id = pn.proyek_id
             JOIN p5ra_pembina pb ON pb.id = pr.pembina_id
             JOIN p5ra_target t ON t.id = pn.target_id
             WHERE pb.kelas_id = ? AND pb.semester_id = ?',
            [$kelasId, $sem['id']]
        );
        $p5Idx = [];
        foreach ($p5Rows as $r) $p5Idx[(int)$r['siswa_id']][] = $r;

        $koRows = Database::fetchAll(
            'SELECT kn.*, kg.dimensi, kg.nama_kegiatan, kg.deskripsi
             FROM kokurikuler_nilai kn
             JOIN kokurikuler_kegiatan kg ON kg.id = kn.kegiatan_id
             JOIN kokurikuler_koordinator kc ON kc.id = kg.koordinator_id
             WHERE kc.kelas_id = ? AND kc.semester_id = ?',
            [$kelasId, $sem['id']]
        );
        $koIdx = [];
        foreach ($koRows as $r) $koIdx[(int)$r['siswa_id']][] = $r;

        $raporList = [];
        foreach ($siswas as $s) {
            $sid = (int)$s['id'];
            $nilaiMapel = [];
            $totalNilai = 0.0;
            $countMapel = 0;

            foreach ($ajars as $a) {
                $aid = (int)$a['id'];
                $p = $ptsIdx[$sid][$aid] ?? null;
                $k = $ketIdx[$sid][$aid] ?? null;
                $nilaiAkhir = $p ? (float)$p['nilai_akhir'] : 0.0;
                if ($nilaiAkhir > 0) {
                    $totalNilai += $nilaiAkhir;
                    $countMapel++;
                }
                $nilaiMapel[] = [
                    'ajar_id' => $aid,
                    'mapel_id' => (int)$a['mapel_id'],
                    'kode' => $a['mapel_kode'],
                    'nama' => $a['mapel_nama'],
                    'kelompok' => $a['kelompok'],
                    'sub_kelompok' => $a['sub_kelompok'],
                    'kkm' => (int)$a['kkm'],
                    'nilai_harian' => $p ? (float)$p['nilai_harian_avg'] : 0.0,
                    'nilai_pts' => $p ? (float)$p['nilai_pts'] : 0.0,
                    'nilai_akhir' => $nilaiAkhir,
                    'predikat' => $p['predikat'] ?? '',
                    'deskripsi' => $p['deskripsi'] ?? '',
                    'ket_nilai' => $k ? (float)$k['nilai_akhir'] : 0.0,
                    'ket_predikat' => $k['predikat'] ?? '',
                    'ket_deskripsi' => $k['deskripsi'] ?? '',
                ];
            }

            // Gabungkan narasi kokurikuler siswa menjadi satu paragraf ringkas
            $koList = $koIdx[$sid] ?? [];
            $koParts = [];
            foreach ($koList as $koItem) {
                $predLabel = match ((int)($koItem['nilai'] ?? 3)) {
                    4 => 'sangat baik',
                    3 => 'baik',
                    2 => 'cukup baik',
                    default => 'perlu bimbingan',
                };
                $desc = trim((string)($koItem['catatan'] ?: $koItem['deskripsi'] ?: $koItem['nama_kegiatan']));
                $koParts[] = "menunjukkan perkembangan yang {$predLabel} dalam {$desc}";
            }
            $koNarasi = !empty($koParts) ? 'Siswa ' . implode(', dan ', $koParts) . '.' : '';

            $raporList[] = [
                'siswa' => $s,
                'nilai_mapel' => $nilaiMapel,
                'jumlah_nilai' => round($totalNilai, 2),
                'rata_rata' => $countMapel > 0 ? round($totalNilai / $countMapel, 2) : 0.0,
                'sikap' => $sikapIdx[$sid] ?? [],
                'absen' => $absenIdx[$sid] ?? ['sakit' => 0, 'izin' => 0, 'alpha' => 0],
                'catatan' => $catatanIdx[$sid] ?? '',
                'prestasi' => $prestasiIdx[$sid] ?? [],
                'ekskul' => $ekskulIdx[$sid] ?? [],
                'p5ra' => $p5Idx[$sid] ?? [],
                'kokurikuler' => $koList,
                'kokurikuler_narasi' => $koNarasi,
            ];
        }

        $kelas['fase'] = JenjangConfig::faseForTingkat((int)$kelas['tingkat']);

        Bootstrap::jsonOk([
            'lembaga' => $lembaga,
            'jenjang_meta' => $jMeta,
            'semester' => $sem,
            'cetak' => $cetak,
            'kelas' => $kelas,
            'rapor' => $raporList,
        ]);
    }

    private static function computeLegger(int $kelasId): array
    {
        $sem = Auth::activeSemester();
        $kelas = Database::fetchOne(
            'SELECT k.*, g.nama AS walas_nama FROM kelas k LEFT JOIN guru g ON g.id = k.wali_kelas_id WHERE k.id = ?',
            [$kelasId]
        );
        if (!$kelas) Bootstrap::jsonErr('Kelas tidak ditemukan.', 404);

        $mapels = Database::fetchAll(
            'SELECT m.id, m.kode, m.nama, m.nama_singkat, a.id AS ajar_id, a.kkm
             FROM ajar a JOIN mapel m ON m.id = a.mapel_id
             WHERE a.kelas_id = ? ORDER BY m.urutan ASC',
            [$kelasId]
        );
        $siswas = Database::fetchAll(
            'SELECT s.id, s.nis_lokal, s.nisn, s.nama, s.jk
             FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id
             WHERE ks.kelas_id = ? AND s.status = "aktif" ORDER BY s.nama ASC',
            [$kelasId]
        );
        $ptsRows = Database::fetchAll(
            'SELECT p.siswa_id, a.mapel_id, p.nilai_akhir
             FROM nilai_pts_siswa p JOIN ajar a ON a.id = p.ajar_id
             WHERE a.kelas_id = ?',
            [$kelasId]
        );
        $scoreIdx = [];
        foreach ($ptsRows as $r) {
            $scoreIdx[(int)$r['siswa_id']][(int)$r['mapel_id']] = (float)$r['nilai_akhir'];
        }

        $rows = [];
        foreach ($siswas as $s) {
            $sid = (int)$s['id'];
            $nMap = [];
            $sum = 0.0;
            $cnt = 0;
            foreach ($mapels as $m) {
                $mid = (int)$m['id'];
                $val = $scoreIdx[$sid][$mid] ?? null;
                $nMap[$mid] = $val;
                if ($val !== null && $val > 0) {
                    $sum += $val;
                    $cnt++;
                }
            }
            $rows[] = [
                'id' => $sid,
                'nis_lokal' => $s['nis_lokal'],
                'nisn' => $s['nisn'],
                'nama' => $s['nama'],
                'jk' => $s['jk'],
                'nilai_mapel' => $nMap,
                'jumlah' => round($sum, 2),
                'rata_rata' => $cnt > 0 ? round($sum / $cnt, 2) : 0.0,
                'peringkat' => 0,
            ];
        }

        // Hitung peringkat berdasarkan jumlah nilai
        $sorted = $rows;
        usort($sorted, fn($a, $b) => $b['jumlah'] <=> $a['jumlah']);
        $rankMap = [];
        foreach ($sorted as $idx => $sr) {
            $rankMap[$sr['id']] = $idx + 1;
        }
        foreach ($rows as &$r) {
            $r['peringkat'] = $rankMap[$r['id']] ?? 0;
        }
        unset($r);

        return ['kelas' => $kelas, 'semester' => $sem, 'mapels' => $mapels, 'rows' => $rows];
    }

    public static function leggerData(): void
    {
        Auth::requireAuth();
        $kelasId = (int)($_GET['kelas_id'] ?? 0);
        if ($kelasId <= 0) Bootstrap::jsonErr('Pilih kelas terlebih dahulu.', 422);
        Bootstrap::jsonOk(self::computeLegger($kelasId));
    }

    public static function leggerExcel(): void
    {
        Auth::requireAuth();
        $kelasId = (int)($_GET['kelas_id'] ?? 0);
        if ($kelasId <= 0) Bootstrap::jsonErr('Pilih kelas terlebih dahulu.', 422);
        $data = self::computeLegger($kelasId);
        $lembaga = Database::fetchOne('SELECT nama FROM lembaga LIMIT 1');
        $ss = ExcelService::buildLeggerExcel([
            'lembaga_nama' => $lembaga['nama'] ?? JenjangConfig::meta()['nama_lengkap'],
            'kelas_nama' => $data['kelas']['nama'],
            'walas_nama' => $data['kelas']['walas_nama'] ?? '-',
            'semester_nama' => $data['semester']['nama'],
            'tahun_ajaran_nama' => $data['semester']['tahun_ajaran_nama'],
        ], $data['mapels'], $data['rows']);
        ExcelService::streamXlsx($ss, 'legger_pts_' . $data['kelas']['nama'] . '.xlsx');
    }
}
