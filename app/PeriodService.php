<?php
declare(strict_types=1);

namespace App;

/**
 * Manajemen otomatis Tahun Ajaran (bertambah otomatis setiap 12 Juli)
 * serta sinkronisasi otomatis data kelas, siswa, jadwal ajar, dan ekstrakurikuler
 * ketika berpindah semester (Ganjil -> Genap atau Tahun Ajaran baru).
 */
class PeriodService
{
    private static bool $checkedThisRequest = false;

    /**
     * Pastikan schema upgrade minor (kolom/tabel baru) aman untuk database yang sudah terinstal di hosting.
     */
    public static function ensureSchemaUpgraded(): void
    {
        if (self::$checkedThisRequest || !Bootstrap::isInstalled()) {
            return;
        }
        self::$checkedThisRequest = true;

        try {
            $pdo = Database::pdo();
            // Tabel activity_logs
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS `activity_logs` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `user_role` VARCHAR(30) NOT NULL DEFAULT "",
                  `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                  `user_nama` VARCHAR(150) NOT NULL DEFAULT "",
                  `username` VARCHAR(100) NOT NULL DEFAULT "",
                  `aksi` VARCHAR(60) NOT NULL DEFAULT "login",
                  `keterangan` VARCHAR(255) NOT NULL DEFAULT "",
                  `ip_address` VARCHAR(64) NOT NULL DEFAULT "",
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  PRIMARY KEY (`id`),
                  KEY `idx_act_role_user` (`user_role`, `user_id`),
                  KEY `idx_act_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );

            self::addColumnIfMissing($pdo, 'lembaga', 'logo_kiri', 'VARCHAR(255) NOT NULL DEFAULT ""');
            self::addColumnIfMissing($pdo, 'pengaturan_cetak', 'tampil_tanggapan_ortu', 'TINYINT(1) NOT NULL DEFAULT 1');
            self::addColumnIfMissing($pdo, 'pengaturan_cetak', 'tampil_qr', 'TINYINT(1) NOT NULL DEFAULT 1');
            self::addColumnIfMissing($pdo, 'ekstrakurikuler_nilai', 'kode_nilai', 'VARCHAR(5) NOT NULL DEFAULT "B"');

            // Jalankan pengecekan otomatis tahun ajaran baru (setiap 12 Juli)
            self::ensureAutoAcademicYear();
        } catch (\Throwable) {
            // Jangan gagalkan request utama jika upgrade ringan tidak perlu
        }
    }

    private static function addColumnIfMissing(\PDO $pdo, string $table, string $column, string $definition): void
    {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        if ((int)$stmt->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        }
    }

    /**
     * Hitung tahun mulai Tahun Ajaran berdasarkan kalender (berubah setiap 12 Juli).
     */
    public static function currentCalendarAcademicYear(?\DateTimeInterface $now = null): int
    {
        $dt = $now ?? new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
        $y = (int)$dt->format('Y');
        $m = (int)$dt->format('n');
        $d = (int)$dt->format('j');
        // Mulai 12 Juli setiap tahun masuk Tahun Ajaran baru (Y / Y+1)
        if ($m > 7 || ($m === 7 && $d >= 12)) {
            return $y;
        }
        return $y - 1;
    }

    /**
     * Secara otomatis memastikan Tahun Ajaran hingga tahun ajaran berjalan (berdasarkan aturan 12 Juli)
     * sudah tersedia beserta Semester Ganjil & Genap, dan membawa siswa dari TA sebelumnya bila baru dibuat.
     */
    public static function ensureAutoAcademicYear(): void
    {
        $targetStartYear = self::currentCalendarAcademicYear();
        $latestTa = Database::fetchOne('SELECT * FROM tahun_ajaran ORDER BY tahun_mulai DESC LIMIT 1');
        if (!$latestTa) {
            return;
        }
        $latestYear = (int)$latestTa['tahun_mulai'];
        if ($latestYear >= $targetStartYear) {
            return;
        }

        // Buat tahun ajaran yang terlewat hingga tahun ajaran berjalan (12 Juli)
        $prevTaId = (int)$latestTa['id'];
        for ($yr = $latestYear + 1; $yr <= $targetStartYear; $yr++) {
            $nama = $yr . '/' . ($yr + 1);
            $exists = Database::fetchOne('SELECT id FROM tahun_ajaran WHERE nama = ? OR tahun_mulai = ?', [$nama, $yr]);
            if ($exists) {
                $prevTaId = (int)$exists['id'];
                continue;
            }
            $newTaId = self::createAcademicYearWithSemesters($nama, $yr);
            // Bawa data kelas & siswa aktif dari semester terakhir TA sebelumnya ke Ganjil TA baru
            // agar data tidak kosong dan siap dinaikkan kelas / diluluskan oleh operator
            $prevSem = Database::fetchOne('SELECT id FROM semester WHERE tahun_ajaran_id = ? ORDER BY jenis DESC LIMIT 1', [$prevTaId]);
            $newGanjil = Database::fetchOne('SELECT id FROM semester WHERE tahun_ajaran_id = ? AND jenis = 1 LIMIT 1', [$newTaId]);
            if ($prevSem && $newGanjil) {
                self::carryForwardSemesterData((int)$prevSem['id'], (int)$newGanjil['id']);
            }
            $prevTaId = $newTaId;
        }
    }

    public static function createAcademicYearWithSemesters(string $nama, int $tahunMulai): int
    {
        $taId = Database::insert('INSERT INTO tahun_ajaran (nama, tahun_mulai, aktif) VALUES (?, ?, 0)', [$nama, $tahunMulai]);
        $s1 = Database::insert('INSERT INTO semester (tahun_ajaran_id, jenis, nama, aktif) VALUES (?, 1, "Ganjil", 0)', [$taId]);
        $s2 = Database::insert('INSERT INTO semester (tahun_ajaran_id, jenis, nama, aktif) VALUES (?, 2, "Genap", 0)', [$taId]);

        $lastCetak = Database::fetchOne('SELECT * FROM pengaturan_cetak ORDER BY id DESC LIMIT 1');
        $lembaga = Database::fetchOne('SELECT * FROM lembaga LIMIT 1');
        foreach ([$s1, $s2] as $sid) {
            Database::insert(
                'INSERT INTO pengaturan_cetak (semester_id, judul_rapor, subjudul_rapor, cetak_tempat, cetak_tanggal, kop_baris1, kop_baris2, kop_baris3, kop_logo_kiri, kop_logo_kanan, urutan_seksi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $sid,
                    $lastCetak['judul_rapor'] ?? 'CAPAIAN HASIL PENILAIAN TENGAH SEMESTER (PTS)',
                    $lastCetak['subjudul_rapor'] ?? strtoupper((string)($lembaga['nama'] ?? JenjangConfig::meta()['nama_lengkap'])),
                    $lastCetak['cetak_tempat'] ?? ($lembaga['kabupaten'] ?? ''),
                    date('Y-m-d'),
                    $lastCetak['kop_baris1'] ?? '',
                    $lastCetak['kop_baris2'] ?? strtoupper((string)($lembaga['nama'] ?? '')),
                    $lastCetak['kop_baris3'] ?? ($lembaga['alamat'] ?? ''),
                    isset($lastCetak['kop_logo_kiri']) ? (int)$lastCetak['kop_logo_kiri'] : 1,
                    isset($lastCetak['kop_logo_kanan']) ? (int)$lastCetak['kop_logo_kanan'] : 1,
                    $lastCetak['urutan_seksi'] ?? json_encode(['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan']),
                ]
            );
        }
        return $taId;
    }

    /**
     * Jika semester tujuan masih kosong (0 kelas), otomatis bawa data kelas, siswa aktif,
     * jadwal mengajar (ajar), ekstrakurikuler, KKM, P5RA pembina, dan koordinator kokurikuler
     * dari semester sebelumnya (mis. Ganjil -> Genap di TA yang sama, atau semester terbaru yang terisi).
     */
    public static function autoCarryIfEmpty(int $targetSemesterId): int
    {
        $existingKelas = (int)Database::fetchValue('SELECT COUNT(*) FROM kelas WHERE semester_id = ?', [$targetSemesterId]);
        if ($existingKelas > 0) {
            return 0;
        }
        $targetSem = Database::fetchOne(
            'SELECT s.*, ta.tahun_mulai FROM semester s JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id WHERE s.id = ?',
            [$targetSemesterId]
        );
        if (!$targetSem) {
            return 0;
        }

        // Prioritas 1: Jika ini Semester Genap (jenis=2), cari Semester Ganjil (jenis=1) pada TA yang sama
        $sourceSemId = 0;
        if ((int)$targetSem['jenis'] === 2) {
            $ganjil = Database::fetchOne(
                'SELECT s.id FROM semester s
                 WHERE s.tahun_ajaran_id = ? AND s.jenis = 1
                 AND EXISTS (SELECT 1 FROM kelas k WHERE k.semester_id = s.id) LIMIT 1',
                [$targetSem['tahun_ajaran_id']]
            );
            if ($ganjil) {
                $sourceSemId = (int)$ganjil['id'];
            }
        }

        // Prioritas 2: Cari semester sebelumnya yang paling dekat dan memiliki data kelas
        if ($sourceSemId === 0) {
            $prev = Database::fetchOne(
                'SELECT s.id FROM semester s
                 JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id
                 WHERE s.id <> ?
                 AND (ta.tahun_mulai < ? OR (ta.tahun_mulai = ? AND s.jenis < ?))
                 AND EXISTS (SELECT 1 FROM kelas k WHERE k.semester_id = s.id)
                 ORDER BY ta.tahun_mulai DESC, s.jenis DESC LIMIT 1',
                [$targetSemesterId, $targetSem['tahun_mulai'], $targetSem['tahun_mulai'], $targetSem['jenis']]
            );
            if ($prev) {
                $sourceSemId = (int)$prev['id'];
            }
        }

        if ($sourceSemId === 0) {
            return 0;
        }

        return self::carryForwardSemesterData($sourceSemId, $targetSemesterId);
    }

    /**
     * Salin kelas, penempatan siswa aktif, ajar, ekskul, KKM, pembina P5RA & koordinator kokurikuler
     * dari satu semester ke semester tujuan (tanpa menghapus nilai semester lama).
     */
    public static function carryForwardSemesterData(int $sourceSemId, int $targetSemId): int
    {
        $targetSem = Database::fetchOne('SELECT * FROM semester WHERE id = ?', [$targetSemId]);
        if (!$targetSem || $sourceSemId === $targetSemId) {
            return 0;
        }
        $srcKelas = Database::fetchAll('SELECT * FROM kelas WHERE semester_id = ? ORDER BY tingkat ASC, nama ASC', [$sourceSemId]);
        if (empty($srcKelas)) {
            return 0;
        }

        $startedTx = !Database::pdo()->inTransaction();
        if ($startedTx) {
            Database::begin();
        }
        try {
            $copied = 0;
            foreach ($srcKelas as $k) {
                // Cek apakah kelas dengan nama sama sudah ada di semester tujuan
                $existing = Database::fetchOne('SELECT id FROM kelas WHERE semester_id = ? AND nama = ? LIMIT 1', [$targetSemId, $k['nama']]);
                if ($existing) {
                    $newKelasId = (int)$existing['id'];
                } else {
                    $newKelasId = Database::insert(
                        'INSERT INTO kelas (tahun_ajaran_id, semester_id, tingkat, jurusan, nama, kurikulum_id, wali_kelas_id, aktif)
                         VALUES (?,?,?,?,?,?,?,1)',
                        [$targetSem['tahun_ajaran_id'], $targetSemId, $k['tingkat'], $k['jurusan'], $k['nama'], $k['kurikulum_id'], $k['wali_kelas_id']]
                    );
                    $copied++;
                }

                // Bawa hanya siswa berstatus aktif
                $ksRows = Database::fetchAll(
                    'SELECT ks.siswa_id FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id WHERE ks.kelas_id = ? AND s.status = "aktif"',
                    [$k['id']]
                );
                foreach ($ksRows as $ks) {
                    Database::execute(
                        'INSERT IGNORE INTO kelas_siswa (kelas_id, siswa_id, semester_id, tahun_ajaran_id) VALUES (?,?,?,?)',
                        [$newKelasId, $ks['siswa_id'], $targetSemId, $targetSem['tahun_ajaran_id']]
                    );
                }

                // Bawa penugasan mengajar (ajar) dengan status kirim reset ke 0
                $ajarRows = Database::fetchAll('SELECT * FROM ajar WHERE kelas_id = ?', [$k['id']]);
                foreach ($ajarRows as $a) {
                    Database::execute(
                        'INSERT IGNORE INTO ajar (kelas_id, mapel_id, guru_id, semester_id, tahun_ajaran_id, jtm, bobot_harian, bobot_pts, kkm)
                         VALUES (?,?,?,?,?,?,?,?,?)',
                        [$newKelasId, $a['mapel_id'], $a['guru_id'], $targetSemId, $targetSem['tahun_ajaran_id'], $a['jtm'], $a['bobot_harian'], $a['bobot_pts'], $a['kkm']]
                    );
                }

                // Bawa Pembina P5RA & Koordinator Kokurikuler
                $p5Rows = Database::fetchAll('SELECT guru_id FROM p5ra_pembina WHERE kelas_id = ? AND semester_id = ?', [$k['id'], $sourceSemId]);
                foreach ($p5Rows as $p5) {
                    Database::execute(
                        'INSERT IGNORE INTO p5ra_pembina (kelas_id, guru_id, semester_id, kirim) VALUES (?,?,?,0)',
                        [$newKelasId, $p5['guru_id'], $targetSemId]
                    );
                }
                $koRows = Database::fetchAll('SELECT guru_id FROM kokurikuler_koordinator WHERE kelas_id = ? AND semester_id = ?', [$k['id'], $sourceSemId]);
                foreach ($koRows as $ko) {
                    Database::execute(
                        'INSERT IGNORE INTO kokurikuler_koordinator (kelas_id, guru_id, semester_id, kirim) VALUES (?,?,?,0)',
                        [$newKelasId, $ko['guru_id'], $targetSemId]
                    );
                }
            }

            // Bawa Ekstrakurikuler bila semester tujuan belum punya
            $hasEkskul = (int)Database::fetchValue('SELECT COUNT(*) FROM ekstrakurikuler WHERE semester_id = ?', [$targetSemId]);
            if ($hasEkskul === 0) {
                $eksRows = Database::fetchAll('SELECT nama, pembina_guru_id FROM ekstrakurikuler WHERE semester_id = ? AND aktif = 1', [$sourceSemId]);
                foreach ($eksRows as $ek) {
                    Database::execute(
                        'INSERT INTO ekstrakurikuler (semester_id, nama, pembina_guru_id, aktif) VALUES (?,?,?,1)',
                        [$targetSemId, $ek['nama'], $ek['pembina_guru_id']]
                    );
                }
            }

            // Bawa KKM tingkat bila belum ada
            $kkmRows = Database::fetchAll('SELECT tingkat, mapel_id, kkm, predikat_a, predikat_b, predikat_c FROM kkm_tingkat WHERE semester_id = ?', [$sourceSemId]);
            foreach ($kkmRows as $kr) {
                Database::execute(
                    'INSERT IGNORE INTO kkm_tingkat (semester_id, tingkat, mapel_id, kkm, predikat_a, predikat_b, predikat_c) VALUES (?,?,?,?,?,?,?)',
                    [$targetSemId, $kr['tingkat'], $kr['mapel_id'], $kr['kkm'], $kr['predikat_a'], $kr['predikat_b'], $kr['predikat_c']]
                );
            }

            if ($startedTx) {
                Database::commit();
            }
            return $copied;
        } catch (\Throwable $e) {
            if ($startedTx) {
                Database::rollback();
            }
            throw $e;
        }
    }

    public static function logActivity(string $role, int $userId, string $nama, string $username, string $aksi, string $keterangan = ''): void
    {
        try {
            $ip = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
            if (str_contains($ip, ',')) {
                $ip = trim(explode(',', $ip)[0]);
            }
            Database::execute(
                'INSERT INTO activity_logs (user_role, user_id, user_nama, username, aksi, keterangan, ip_address) VALUES (?,?,?,?,?,?,?)',
                [$role, $userId, $nama, $username, $aksi, $keterangan, substr($ip, 0, 64)]
            );
        } catch (\Throwable) {
            // Jangan gagalkan operasi utama bila log gagal
        }
    }
}
