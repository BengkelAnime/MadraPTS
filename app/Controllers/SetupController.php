<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\JenjangConfig;
use App\PeriodService;
use Throwable;

class SetupController
{
    private static function checkDirWritable(string $dir): bool
    {
        if (!is_dir($dir)) {
            return false;
        }
        $probe = $dir . DIRECTORY_SEPARATOR . '.write_test_' . bin2hex(random_bytes(4));
        if (@file_put_contents($probe, 'ok') !== false) {
            @unlink($probe);
            return true;
        }
        return is_writable($dir);
    }

    public static function status(): void
    {
        $installed = Bootstrap::isInstalled();
        $requirements = [
            'php_version' => PHP_VERSION,
            'php_ok' => version_compare(PHP_VERSION, '8.0.0', '>='),
            'extensions' => [
                'pdo_mysql' => extension_loaded('pdo_mysql'),
                'mbstring' => extension_loaded('mbstring'),
                'zip' => extension_loaded('zip'),
                'xml' => extension_loaded('xml'),
                'fileinfo' => extension_loaded('fileinfo'),
                'gd' => extension_loaded('gd'),
            ],
            'storage_writable' => self::checkDirWritable(STORAGE_DIR . DIRECTORY_SEPARATOR . 'config')
                && self::checkDirWritable(STORAGE_DIR . DIRECTORY_SEPARATOR . 'uploads')
                && self::checkDirWritable(STORAGE_DIR . DIRECTORY_SEPARATOR . 'backups'),
        ];

        $branding = null;
        $tahunAjaran = [];
        $semesters = [];
        $defaultSem = null;
        if ($installed) {
            try {
                PeriodService::ensureSchemaUpgraded();
                $branding = Database::fetchOne(
                    'SELECT nama, nsm, npsn, jenjang, logo, logo_kiri, logo_kanan, judul_aplikasi, subjudul_penilaian FROM lembaga LIMIT 1'
                );
                $tahunAjaran = Database::fetchAll('SELECT id, nama, tahun_mulai, aktif FROM tahun_ajaran ORDER BY tahun_mulai DESC, id DESC');
                $semesters = Database::fetchAll(
                    'SELECT s.id, s.tahun_ajaran_id, s.jenis, s.nama, s.aktif, ta.nama AS tahun_ajaran_nama
                     FROM semester s JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id
                     ORDER BY ta.tahun_mulai DESC, s.jenis ASC'
                );
                foreach ($semesters as $s) {
                    if ((int)$s['aktif'] === 1) {
                        $defaultSem = $s;
                        break;
                    }
                }
                if (!$defaultSem && !empty($semesters)) {
                    $defaultSem = $semesters[0];
                }
            } catch (Throwable) {
                $branding = null;
            }
        }

        Bootstrap::jsonOk([
            'installed' => $installed,
            'requirements' => $requirements,
            'branding' => $branding,
            'jenjang_options' => JenjangConfig::allOptions(),
            'jenjang_meta' => $installed ? JenjangConfig::meta() : null,
            'tahun_ajaran' => $tahunAjaran,
            'semesters' => $semesters,
            'default_semester' => $defaultSem,
        ]);
    }

    public static function testDb(): void
    {
        if (Bootstrap::isInstalled()) {
            Bootstrap::jsonErr('Aplikasi sudah terinstal.', 403);
        }
        $in = Bootstrap::getInput();
        $db = [
            'host' => trim((string)($in['host'] ?? 'localhost')),
            'port' => (int)($in['port'] ?? 3306),
            'database' => trim((string)($in['database'] ?? '')),
            'username' => trim((string)($in['username'] ?? '')),
            'password' => (string)($in['password'] ?? ''),
        ];
        if ($db['database'] === '' || $db['username'] === '') {
            Bootstrap::jsonErr('Nama database dan username database wajib diisi.', 422);
        }
        $res = Database::testConnection($db);
        if (!$res['ok']) {
            Bootstrap::jsonErr('Koneksi database gagal: ' . $res['error'], 400);
        }
        Bootstrap::jsonOk($res, 'Koneksi database berhasil!');
    }

    public static function install(): void
    {
        if (Bootstrap::isInstalled()) {
            Bootstrap::jsonErr('Aplikasi sudah terinstal. Hapus storage/config/config.php jika ingin mengulang instalasi.', 403);
        }

        // Pra-cek syarat server & izin tulis sebelum menyentuh database hosting
        if (version_compare(PHP_VERSION, '8.0.0', '<')) {
            Bootstrap::jsonErr('Versi PHP hosting minimal 8.0 (saat ini ' . PHP_VERSION . '). Ubah versi PHP di cPanel Select PHP Version.', 422);
        }
        if (!extension_loaded('pdo_mysql')) {
            Bootstrap::jsonErr('Ekstensi PHP pdo_mysql belum aktif di hosting. Aktifkan di cPanel -> Select PHP Version.', 422);
        }
        foreach (['config', 'uploads', 'backups'] as $sub) {
            $dir = STORAGE_DIR . DIRECTORY_SEPARATOR . $sub;
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (!self::checkDirWritable($dir)) {
                Bootstrap::jsonErr("Folder storage/{$sub}/ belum memiliki izin tulis. Ubah permission ke 755 atau 775 di File Manager hosting lalu coba lagi.", 422);
            }
        }

        $in = Bootstrap::getInput();
        $db = $in['db'] ?? [];
        $lembaga = $in['lembaga'] ?? [];
        $akademik = $in['akademik'] ?? [];
        $operator = $in['operator'] ?? [];
        $resetExisting = !empty($db['reset_existing']);

        // Validasi input wajib
        $dbCfg = [
            'host' => trim((string)($db['host'] ?? 'localhost')),
            'port' => (int)($db['port'] ?? 3306),
            'database' => trim((string)($db['database'] ?? '')),
            'username' => trim((string)($db['username'] ?? '')),
            'password' => (string)($db['password'] ?? ''),
        ];
        if ($dbCfg['database'] === '' || $dbCfg['username'] === '') {
            Bootstrap::jsonErr('Pengaturan database (Nama Database & Username) wajib diisi.', 422);
        }

        $namaSekolah = trim((string)($lembaga['nama'] ?? ''));
        $npsn = trim((string)($lembaga['npsn'] ?? ''));
        $nsm = trim((string)($lembaga['nsm'] ?? ''));
        $jenjang = JenjangConfig::normalize((string)($lembaga['jenjang'] ?? ''));
        if ($jenjang === null) {
            Bootstrap::jsonErr('Jenjang Madrasah wajib dipilih (MI, MTs, atau MA). Pilihan ini akan dikunci permanen setelah instalasi.', 422);
        }
        $jMeta = JenjangConfig::meta($jenjang);
        if ($namaSekolah === '') {
            Bootstrap::jsonErr('Nama Madrasah / Sekolah wajib diisi.', 422);
        }

        $opUser = trim((string)($operator['username'] ?? ''));
        $opNama = trim((string)($operator['nama'] ?? 'Operator Madrasah'));
        $opPass = (string)($operator['password'] ?? '');
        if ($opUser === '' || strlen($opUser) < 3) {
            Bootstrap::jsonErr('Username Operator minimal 3 karakter.', 422);
        }
        if (strlen($opPass) < 6) {
            Bootstrap::jsonErr('Password Operator minimal 6 karakter.', 422);
        }

        $taNama = trim((string)($akademik['tahun_ajaran'] ?? '2025/2026'));
        $taMulai = (int)($akademik['tahun_mulai'] ?? (int)substr($taNama, 0, 4) ?: (int)date('Y'));
        $semJenis = (int)($akademik['semester_jenis'] ?? 1) === 2 ? 2 : 1;
        $judulPenilaian = trim((string)($akademik['judul_penilaian'] ?? 'Penilaian Tengah Semester (PTS)'));
        $judulAplikasi = trim((string)($lembaga['judul_aplikasi'] ?? ''));
        if ($judulAplikasi === '') {
            $judulAplikasi = 'Rapor Digital Tengah Semester Madrasah';
        }
        $seedDefault = !isset($akademik['seed_default']) || (bool)$akademik['seed_default'];

        try {
            $pdo = Database::connect($dbCfg);
            $existingTables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            if (!empty($existingTables)) {
                if (!$resetExisting) {
                    Bootstrap::jsonErr(
                        'Database "' . $dbCfg['database'] . '" sudah berisi ' . count($existingTables) . ' tabel. Centang opsi "Timpa / bersihkan tabel lama" pada langkah 1 jika ingin menginstal ulang bersih, atau gunakan database kosong.',
                        409
                    );
                }
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
                foreach ($existingTables as $tbl) {
                    $safeTbl = str_replace('`', '', (string)$tbl);
                    $pdo->exec("DROP TABLE IF EXISTS `{$safeTbl}`");
                }
                $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            }

            Database::runSchemaSql($pdo, APP_ROOT . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sql');

            $pdo->beginTransaction();

            // 1. Insert Lembaga
            $pdo->exec('DELETE FROM lembaga');
            $stmt = $pdo->prepare(
                'INSERT INTO lembaga (nama, nsm, npsn, jenjang, status_madrasah, alamat, kelurahan, kecamatan, kabupaten, provinsi, kode_pos, telepon, email, website, kepala_nama, kepala_nip, judul_aplikasi, subjudul_penilaian)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $namaSekolah,
                $nsm,
                $npsn,
                $jenjang,
                ($lembaga['status_madrasah'] ?? 'Swasta') === 'Negeri' ? 'Negeri' : 'Swasta',
                trim((string)($lembaga['alamat'] ?? '')),
                trim((string)($lembaga['kelurahan'] ?? '')),
                trim((string)($lembaga['kecamatan'] ?? '')),
                trim((string)($lembaga['kabupaten'] ?? '')),
                trim((string)($lembaga['provinsi'] ?? '')),
                trim((string)($lembaga['kode_pos'] ?? '')),
                trim((string)($lembaga['telepon'] ?? '')),
                trim((string)($lembaga['email'] ?? '')),
                trim((string)($lembaga['website'] ?? '')),
                trim((string)($lembaga['kepala_nama'] ?? '')),
                trim((string)($lembaga['kepala_nip'] ?? '')),
                $judulAplikasi,
                $jMeta['nama_lengkap'] . ' ' . $jMeta['nama_singkat'],
            ]);

            // 2. Pengaturan Umum
            $defaults = [
                'nama_penilaian' => $judulPenilaian,
                'singkatan_penilaian' => 'PTS',
                'kunci_input_guru' => '0',
                'tampilkan_p5ra' => '1',
                'tampilkan_kokurikuler' => '1',
                'pembulatan_nilai' => 'round',
            ];
            $pStmt = $pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)');
            foreach ($defaults as $k => $v) {
                $pStmt->execute([$k, $v]);
            }

            // 3. Tahun Ajaran & Semester
            $taStmt = $pdo->prepare('INSERT INTO tahun_ajaran (nama, tahun_mulai, aktif) VALUES (?, ?, 1)');
            $taStmt->execute([$taNama, $taMulai]);
            $taId = (int)$pdo->lastInsertId();

            $sStmt = $pdo->prepare('INSERT INTO semester (tahun_ajaran_id, jenis, nama, aktif) VALUES (?, ?, ?, ?)');
            $sStmt->execute([$taId, 1, 'Ganjil', $semJenis === 1 ? 1 : 0]);
            $sem1Id = (int)$pdo->lastInsertId();
            $sStmt->execute([$taId, 2, 'Genap', $semJenis === 2 ? 1 : 0]);
            $sem2Id = (int)$pdo->lastInsertId();
            $activeSemId = $semJenis === 1 ? $sem1Id : $sem2Id;

            // 4. Pengaturan Cetak Rapor Default (Customizable!)
            $urutanSeksi = json_encode(['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan']);
            $alamatKop = trim((string)($lembaga['alamat'] ?? ''));
            $cStmt = $pdo->prepare(
                'INSERT INTO pengaturan_cetak
                 (semester_id, judul_rapor, subjudul_rapor, cetak_tempat, cetak_tanggal, kop_baris1, kop_baris2, kop_baris3, kop_logo_kiri, kop_logo_kanan, urutan_seksi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?)'
            );
            foreach ([$sem1Id, $sem2Id] as $sid) {
                $cStmt->execute([
                    $sid,
                    'CAPAIAN HASIL ' . strtoupper($judulPenilaian),
                    strtoupper($namaSekolah),
                    trim((string)($lembaga['kabupaten'] ?? '')),
                    date('Y-m-d'),
                    '',
                    strtoupper($namaSekolah),
                    $alamatKop,
                    $urutanSeksi,
                ]);
            }

            // 5. Akun Operator Utama
            $opStmt = $pdo->prepare(
                'INSERT INTO users_operator (username, nama, email, hp, password_hash, level, aktif)
                 VALUES (?, ?, ?, ?, ?, "proktor", 1)'
            );
            $opStmt->execute([
                $opUser,
                $opNama,
                trim((string)($operator['email'] ?? '')),
                trim((string)($operator['hp'] ?? '')),
                password_hash($opPass, PASSWORD_BCRYPT),
            ]);
            $opId = (int)$pdo->lastInsertId();

            // 6. Seed Data Default sesuai Jenjang terpilih (MI / MTs / MA: Mapel K13 + Kurmer, P5RA, Ekskul)
            if ($seedDefault) {
                $seedLoader = require APP_ROOT . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seed_jenjang.php';
                $seed = $seedLoader($jenjang);
                $mStmt = $pdo->prepare(
                    'INSERT INTO mapel (kode, nama, nama_singkat, kelompok, sub_kelompok, kurikulum_id, urutan, jenis_nilai, kkm_default, aktif)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
                );
                foreach ($seed['mapel'] as $m) {
                    $mStmt->execute([
                        $m['kode'], $m['nama'], $m['nama_singkat'], $m['kelompok'],
                        $m['sub_kelompok'], $m['kurikulum_id'], $m['urutan'], $m['jenis_nilai'], $m['kkm_default'],
                    ]);
                }

                $tStmt = $pdo->prepare(
                    'INSERT INTO p5ra_target (dimensi, elemen, subelemen, fase, nilai_ra, target_detail)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($seed['p5ra_target'] as $t) {
                    $tStmt->execute([$t['dimensi'], $t['elemen'], $t['subelemen'], $t['fase'], $t['nilai_ra'], $t['target_detail']]);
                }

                $eStmt = $pdo->prepare('INSERT INTO ekstrakurikuler (semester_id, nama, aktif) VALUES (?, ?, 1)');
                foreach ($seed['ekstrakurikuler'] as $ek) {
                    $eStmt->execute([$activeSemId, $ek]);
                }
            }

            $pdo->commit();

            // 7. Tulis storage/config/config.php (termasuk kunci permanen jenjang)
            $configDir = dirname(CONFIG_FILE);
            if (!is_dir($configDir)) {
                mkdir($configDir, 0755, true);
            }
            $configPayload = [
                'installed' => true,
                'installed_at' => date('c'),
                'jenjang' => $jenjang,
                'app_secret' => bin2hex(random_bytes(32)),
                'db' => $dbCfg,
            ];
            $phpExport = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($configPayload, true) . ";\n";
            if (file_put_contents(CONFIG_FILE, $phpExport, LOCK_EX) === false) {
                Bootstrap::jsonErr('Database berhasil dibuat, tetapi gagal menulis file storage/config/config.php. Periksa permission folder storage/config/.', 500);
            }
            Bootstrap::resetConfigCache();
            JenjangConfig::resetCache();

            // Auto-login operator pertama
            Auth::setSessionUser([
                'id' => $opId,
                'username' => $opUser,
                'nama' => $opNama,
                'role' => 'proktor',
                'foto' => '',
            ]);
            $_SESSION['active_semester_id'] = $activeSemId;

            Bootstrap::jsonOk([
                'installed' => true,
                'operator' => ['id' => $opId, 'username' => $opUser, 'nama' => $opNama, 'role' => 'proktor'],
            ], 'Instalasi berhasil! Selamat datang di ' . $judulAplikasi . '.');
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            Bootstrap::jsonErr('Instalasi gagal: ' . $e->getMessage(), 500);
        }
    }
}
