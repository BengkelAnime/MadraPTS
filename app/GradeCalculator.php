<?php
declare(strict_types=1);

namespace App;

/**
 * Mesin hitung nilai & predikat MadraPTS (Kurikulum 2013 & Kurikulum Merdeka)
 * untuk Penilaian Tengah Semester (PTS / STS) Madrasah Aliyah.
 */
class GradeCalculator
{
    public static function hitungNilaiAkhir(float $rataHarian, float $nilaiPts, int $bobotHarian, int $bobotPts): float
    {
        $totalBobot = $bobotHarian + $bobotPts;
        if ($totalBobot <= 0) {
            return round($nilaiPts > 0 ? $nilaiPts : $rataHarian, 2);
        }
        if ($bobotPts === 0) {
            return round($rataHarian, 2);
        }
        if ($bobotHarian === 0) {
            return round($nilaiPts, 2);
        }
        $hasil = (($rataHarian * $bobotHarian) + ($nilaiPts * $bobotPts)) / $totalBobot;
        return round($hasil, 2);
    }

    public static function hitungPredikat(float $nilai, int $kkm = 75, ?array $batas = null): string
    {
        $n = (int)round($nilai);
        if ($batas !== null && isset($batas['predikat_a'], $batas['predikat_b'], $batas['predikat_c'])) {
            if ($n >= (int)$batas['predikat_a']) return 'A';
            if ($n >= (int)$batas['predikat_b']) return 'B';
            if ($n >= (int)$batas['predikat_c']) return 'C';
            return 'D';
        }
        $kkm = max(1, min(99, $kkm));
        $interval = (100 - $kkm) / 3;
        $batasA = (int)round(100 - $interval);
        $batasB = (int)round($kkm + $interval);
        if ($n >= $batasA) return 'A';
        if ($n >= $batasB) return 'B';
        if ($n >= $kkm) return 'C';
        return 'D';
    }

    public static function deskripsiOtomatisK13(string $predikat, string $mapelNama, array $materiList = [], bool $keterampilan = false): string
    {
        $kata = match ($predikat) {
            'A' => $keterampilan ? 'Sangat terampil' : 'Sangat baik dalam menguasai',
            'B' => $keterampilan ? 'Terampil' : 'Baik dalam menguasai',
            'C' => $keterampilan ? 'Cukup terampil' : 'Cukup baik dalam menguasai',
            default => $keterampilan ? 'Perlu bimbingan dalam keterampilan' : 'Perlu bimbingan dalam memahami',
        };
        $materiText = implode(', ', array_filter(array_map('trim', array_slice($materiList, 0, 3))));
        if ($materiText !== '') {
            return sprintf('%s materi %s pada mata pelajaran %s.', $kata, $materiText, $mapelNama);
        }
        return sprintf('%s kompetensi Penilaian Tengah Semester mata pelajaran %s.', $kata, $mapelNama);
    }

    public static function deskripsiOtomatisKurmer(float $nilai, string $mapelNama, array $materiSkor = []): string
    {
        if (!empty($materiSkor)) {
            usort($materiSkor, fn($a, $b) => $b['nilai'] <=> $a['nilai']);
            $tertinggi = $materiSkor[0];
            $terendah = $materiSkor[count($materiSkor) - 1];
            $bagian1 = sprintf('Menunjukkan penguasaan yang baik dalam %s.', $tertinggi['materi'] ?: $tertinggi['nama']);
            if (count($materiSkor) > 1 && $terendah['nilai'] < 75) {
                $bagian2 = sprintf(' Perlu penguatan dalam %s.', $terendah['materi'] ?: $terendah['nama']);
                return $bagian1 . $bagian2;
            }
            return $bagian1;
        }
        if ($nilai >= 88) {
            return sprintf('Menunjukkan penguasaan materi yang sangat baik pada mata pelajaran %s.', $mapelNama);
        }
        if ($nilai >= 75) {
            return sprintf('Menunjukkan penguasaan materi yang baik pada mata pelajaran %s.', $mapelNama);
        }
        return sprintf('Perlu bimbingan dan pendampingan lebih lanjut pada mata pelajaran %s.', $mapelNama);
    }

    /**
     * Hitung ulang & simpan nilai akhir pengetahuan/sumatif + PTS/STS untuk seluruh siswa pada satu ajar_id.
     */
    public static function recalculatePengetahuan(int $ajarId): void
    {
        $ajar = Database::fetchOne(
            'SELECT a.*, k.tingkat, k.kurikulum_id, m.nama AS mapel_nama
             FROM ajar a
             JOIN kelas k ON k.id = a.kelas_id
             JOIN mapel m ON m.id = a.mapel_id
             WHERE a.id = ?',
            [$ajarId]
        );
        if (!$ajar) {
            return;
        }
        $batasKkm = Database::fetchOne(
            'SELECT kkm, predikat_a, predikat_b, predikat_c FROM kkm_tingkat
             WHERE semester_id = ? AND tingkat = ? AND mapel_id = ?',
            [$ajar['semester_id'], $ajar['tingkat'], $ajar['mapel_id']]
        );
        $kkm = $batasKkm ? (int)$batasKkm['kkm'] : (int)$ajar['kkm'];

        $siswas = Database::fetchAll(
            'SELECT siswa_id FROM kelas_siswa WHERE kelas_id = ?',
            [$ajar['kelas_id']]
        );
        $details = Database::fetchAll(
            'SELECT id, nama, materi FROM nilai_pengetahuan_detail WHERE ajar_id = ?',
            [$ajarId]
        );
        $detailMap = [];
        foreach ($details as $d) {
            $detailMap[(int)$d['id']] = $d;
        }

        foreach ($siswas as $s) {
            $sid = (int)$s['siswa_id'];
            $scores = Database::fetchAll(
                'SELECT detail_id, nilai FROM nilai_pengetahuan_siswa WHERE ajar_id = ? AND siswa_id = ?',
                [$ajarId, $sid]
            );
            $sum = 0.0;
            $cnt = 0;
            $materiSkor = [];
            foreach ($scores as $sc) {
                $val = (float)$sc['nilai'];
                $sum += $val;
                $cnt++;
                $did = (int)$sc['detail_id'];
                if (isset($detailMap[$did])) {
                    $materiSkor[] = [
                        'nama' => $detailMap[$did]['nama'],
                        'materi' => $detailMap[$did]['materi'],
                        'nilai' => $val,
                    ];
                }
            }
            $avgHarian = $cnt > 0 ? round($sum / $cnt, 2) : 0.0;

            $existing = Database::fetchOne(
                'SELECT id, nilai_pts, deskripsi FROM nilai_pts_siswa WHERE ajar_id = ? AND siswa_id = ?',
                [$ajarId, $sid]
            );
            $nilaiPts = $existing ? (float)$existing['nilai_pts'] : 0.0;
            $nilaiAkhir = self::hitungNilaiAkhir(
                $avgHarian,
                $nilaiPts,
                (int)$ajar['bobot_harian'],
                (int)$ajar['bobot_pts']
            );
            $predikat = self::hitungPredikat($nilaiAkhir, $kkm, $batasKkm);

            $deskripsi = $existing['deskripsi'] ?? '';
            if (trim((string)$deskripsi) === '' && ($cnt > 0 || $nilaiPts > 0)) {
                if ((int)$ajar['kurikulum_id'] === 2) {
                    $deskripsi = self::deskripsiOtomatisKurmer($nilaiAkhir, $ajar['mapel_nama'], $materiSkor);
                } else {
                    $materiNames = array_map(fn($x) => $x['materi'] ?: $x['nama'], $materiSkor);
                    $deskripsi = self::deskripsiOtomatisK13($predikat, $ajar['mapel_nama'], $materiNames, false);
                }
            }

            if ($existing) {
                Database::execute(
                    'UPDATE nilai_pts_siswa SET nilai_harian_avg = ?, nilai_akhir = ?, predikat = ?, deskripsi = ? WHERE id = ?',
                    [$avgHarian, $nilaiAkhir, $predikat, $deskripsi, $existing['id']]
                );
            } else {
                Database::insert(
                    'INSERT INTO nilai_pts_siswa (ajar_id, siswa_id, nilai_harian_avg, nilai_pts, nilai_akhir, predikat, deskripsi)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$ajarId, $sid, $avgHarian, $nilaiPts, $nilaiAkhir, $predikat, $deskripsi]
                );
            }
        }
    }

    /**
     * Hitung ulang rekap nilai keterampilan K13 untuk satu ajar_id.
     */
    public static function recalculateKeterampilan(int $ajarId): void
    {
        $ajar = Database::fetchOne(
            'SELECT a.*, k.tingkat, m.nama AS mapel_nama
             FROM ajar a
             JOIN kelas k ON k.id = a.kelas_id
             JOIN mapel m ON m.id = a.mapel_id
             WHERE a.id = ?',
            [$ajarId]
        );
        if (!$ajar) {
            return;
        }
        $batasKkm = Database::fetchOne(
            'SELECT kkm, predikat_a, predikat_b, predikat_c FROM kkm_tingkat
             WHERE semester_id = ? AND tingkat = ? AND mapel_id = ?',
            [$ajar['semester_id'], $ajar['tingkat'], $ajar['mapel_id']]
        );
        $kkm = $batasKkm ? (int)$batasKkm['kkm'] : (int)$ajar['kkm'];

        $siswas = Database::fetchAll('SELECT siswa_id FROM kelas_siswa WHERE kelas_id = ?', [$ajar['kelas_id']]);
        $details = Database::fetchAll('SELECT id, nama, materi FROM nilai_keterampilan_detail WHERE ajar_id = ?', [$ajarId]);
        $materiNames = array_map(fn($d) => $d['materi'] ?: $d['nama'], $details);

        foreach ($siswas as $s) {
            $sid = (int)$s['siswa_id'];
            $avg = Database::fetchValue(
                'SELECT AVG(nilai) FROM nilai_keterampilan_siswa WHERE ajar_id = ? AND siswa_id = ?',
                [$ajarId, $sid]
            );
            $nilaiAkhir = $avg !== null ? round((float)$avg, 2) : 0.0;
            $predikat = self::hitungPredikat($nilaiAkhir, $kkm, $batasKkm);

            $existing = Database::fetchOne(
                'SELECT id, deskripsi FROM nilai_keterampilan_rekap WHERE ajar_id = ? AND siswa_id = ?',
                [$ajarId, $sid]
            );
            $deskripsi = $existing['deskripsi'] ?? '';
            if (trim((string)$deskripsi) === '' && $nilaiAkhir > 0) {
                $deskripsi = self::deskripsiOtomatisK13($predikat, $ajar['mapel_nama'], $materiNames, true);
            }

            if ($existing) {
                Database::execute(
                    'UPDATE nilai_keterampilan_rekap SET nilai_akhir = ?, predikat = ?, deskripsi = ? WHERE id = ?',
                    [$nilaiAkhir, $predikat, $deskripsi, $existing['id']]
                );
            } else {
                Database::insert(
                    'INSERT INTO nilai_keterampilan_rekap (ajar_id, siswa_id, nilai_akhir, predikat, deskripsi)
                     VALUES (?, ?, ?, ?, ?)',
                    [$ajarId, $sid, $nilaiAkhir, $predikat, $deskripsi]
                );
            }
        }
    }
}
