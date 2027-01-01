<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\JenjangConfig;
use App\PeriodService;

class OperatorController
{
    public static function dashboard(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $semId = (int)$sem['id'];

        $counts = [
            'siswa_aktif' => (int)Database::fetchValue('SELECT COUNT(*) FROM siswa WHERE status = "aktif"'),
            'siswa_l' => (int)Database::fetchValue('SELECT COUNT(*) FROM siswa WHERE status = "aktif" AND jk = "L"'),
            'siswa_p' => (int)Database::fetchValue('SELECT COUNT(*) FROM siswa WHERE status = "aktif" AND jk = "P"'),
            'siswa_alumni' => (int)Database::fetchValue('SELECT COUNT(*) FROM siswa WHERE status IN ("lulus","mutasi","keluar")'),
            'guru_aktif' => (int)Database::fetchValue('SELECT COUNT(*) FROM guru WHERE aktif = 1'),
            'guru_total' => (int)Database::fetchValue('SELECT COUNT(*) FROM guru'),
            'kelas' => (int)Database::fetchValue('SELECT COUNT(*) FROM kelas WHERE semester_id = ? AND aktif = 1', [$semId]),
            'mapel' => (int)Database::fetchValue('SELECT COUNT(*) FROM mapel WHERE aktif = 1'),
            'ajar_total' => (int)Database::fetchValue('SELECT COUNT(*) FROM ajar WHERE semester_id = ?', [$semId]),
            'ajar_kirim' => (int)Database::fetchValue('SELECT COUNT(*) FROM ajar WHERE semester_id = ? AND kirim_pengetahuan = 1', [$semId]),
            'ekskul' => (int)Database::fetchValue('SELECT COUNT(*) FROM ekstrakurikuler WHERE semester_id = ? AND aktif = 1', [$semId]),
            'ekskul_peserta' => (int)Database::fetchValue(
                'SELECT COUNT(*) FROM ekstrakurikuler_nilai en JOIN ekstrakurikuler e ON e.id = en.ekstrakurikuler_id WHERE e.semester_id = ?',
                [$semId]
            ),
        ];

        $kelasRingkasan = Database::fetchAll(
            'SELECT k.id, k.nama, k.tingkat, k.jurusan, k.kurikulum_id, g.nama AS walas_nama,
                    (SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.kelas_id = k.id) AS jumlah_siswa,
                    (SELECT COUNT(*) FROM ajar a WHERE a.kelas_id = k.id) AS jumlah_mapel,
                    (SELECT COUNT(*) FROM ajar a WHERE a.kelas_id = k.id AND a.kirim_pengetahuan = 1) AS mapel_kirim
             FROM kelas k
             LEFT JOIN guru g ON g.id = k.wali_kelas_id
             WHERE k.semester_id = ? AND k.aktif = 1
             ORDER BY k.tingkat ASC, k.nama ASC',
            [$semId]
        );

        // Progres pengerjaan & pengumpulan nilai per guru pengampu
        $guruProgres = Database::fetchAll(
            'SELECT g.id AS guru_id, g.nama AS guru_nama,
                    COUNT(a.id) AS total_mapel_kelas,
                    SUM(CASE WHEN a.kirim_pengetahuan = 1 THEN 1 ELSE 0 END) AS terkirim,
                    SUM((SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.kelas_id = a.kelas_id)) AS total_slot_siswa,
                    SUM((SELECT COUNT(*) FROM nilai_pts_siswa p WHERE p.ajar_id = a.id AND p.nilai_akhir > 0)) AS siswa_dinilai
             FROM ajar a
             JOIN guru g ON g.id = a.guru_id
             WHERE a.semester_id = ?
             GROUP BY g.id, g.nama
             ORDER BY terkirim DESC, g.nama ASC',
            [$semId]
        );

        $recentLogins = Database::fetchAll(
            'SELECT id, user_role, user_nama, username, aksi, keterangan, ip_address, created_at
             FROM activity_logs
             ORDER BY id DESC LIMIT 15'
        );

        Bootstrap::jsonOk([
            'counts' => $counts,
            'kelas_ringkasan' => $kelasRingkasan,
            'guru_progres' => $guruProgres,
            'recent_logins' => $recentLogins,
            'semester' => $sem,
        ]);
    }

    public static function getProfile(): void
    {
        Auth::requireOperator();
        $lembaga = Database::fetchOne('SELECT * FROM lembaga LIMIT 1');
        Bootstrap::jsonOk($lembaga);
    }

    public static function saveProfile(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $lockedJenjang = JenjangConfig::current();
        $jMeta = JenjangConfig::meta($lockedJenjang);

        // Kunci permanen jenjang: tolak jika ada upaya mengganti jenjang setelah instalasi
        if (isset($in['jenjang']) && trim((string)$in['jenjang']) !== '') {
            $reqJenjang = JenjangConfig::normalize((string)$in['jenjang']);
            if ($reqJenjang !== $lockedJenjang) {
                Bootstrap::jsonErr(
                    "Jenjang madrasah terkunci permanen pada {$jMeta['label']} sejak instalasi awal dan tidak dapat diubah agar struktur tingkat, fase, dan data nilai tetap konsisten.",
                    403
                );
            }
        }

        $existing = Database::fetchOne('SELECT id FROM lembaga LIMIT 1');
        $fields = [
            trim((string)($in['nama'] ?? '')),
            trim((string)($in['nsm'] ?? '')),
            trim((string)($in['npsn'] ?? '')),
            ($in['status_madrasah'] ?? 'Swasta') === 'Negeri' ? 'Negeri' : 'Swasta',
            trim((string)($in['alamat'] ?? '')),
            trim((string)($in['kelurahan'] ?? '')),
            trim((string)($in['kecamatan'] ?? '')),
            trim((string)($in['kabupaten'] ?? '')),
            trim((string)($in['provinsi'] ?? '')),
            trim((string)($in['kode_pos'] ?? '')),
            trim((string)($in['telepon'] ?? '')),
            trim((string)($in['email'] ?? '')),
            trim((string)($in['website'] ?? '')),
            trim((string)($in['kepala_nama'] ?? '')),
            trim((string)($in['kepala_nip'] ?? '')),
            trim((string)($in['judul_aplikasi'] ?? 'Rapor Digital Tengah Semester Madrasah')) ?: 'Rapor Digital Tengah Semester Madrasah',
            trim((string)($in['subjudul_penilaian'] ?? ($jMeta['nama_lengkap'] . ' ' . $jMeta['nama_singkat']))),
        ];
        if ($fields[0] === '') {
            Bootstrap::jsonErr('Nama Madrasah wajib diisi.', 422);
        }
        if ($existing) {
            $fields[] = $existing['id'];
            Database::execute(
                'UPDATE lembaga SET nama=?, nsm=?, npsn=?, status_madrasah=?, alamat=?, kelurahan=?, kecamatan=?, kabupaten=?, provinsi=?, kode_pos=?, telepon=?, email=?, website=?, kepala_nama=?, kepala_nip=?, judul_aplikasi=?, subjudul_penilaian=? WHERE id=?',
                $fields
            );
        } else {
            $fields[] = $lockedJenjang;
            Database::insert(
                'INSERT INTO lembaga (nama, nsm, npsn, status_madrasah, alamat, kelurahan, kecamatan, kabupaten, provinsi, kode_pos, telepon, email, website, kepala_nama, kepala_nip, judul_aplikasi, subjudul_penilaian, jenjang)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                $fields
            );
        }
        Bootstrap::jsonOk(Database::fetchOne('SELECT * FROM lembaga LIMIT 1'), 'Profil madrasah berhasil disimpan.');
    }

    public static function uploadBrandImage(): void
    {
        Auth::requireOperator();
        $jenis = trim((string)($_POST['jenis'] ?? 'logo'));
        if (!in_array($jenis, ['logo', 'logo_kiri', 'logo_kanan', 'kepala_ttd'], true)) {
            Bootstrap::jsonErr('Jenis gambar tidak valid.', 422);
        }
        $subdir = $jenis === 'kepala_ttd' ? 'ttd' : 'logo';
        $path = Bootstrap::safeUploadImage('file', $subdir, $jenis);
        if (!$path) {
            Bootstrap::jsonErr('Pilih file gambar terlebih dahulu.', 422);
        }
        Database::execute("UPDATE lembaga SET {$jenis} = ?", [$path]);
        if ($jenis === 'logo') {
            // Sinkronkan juga ke logo_kanan jika logo_kanan belum diisi
            Database::execute("UPDATE lembaga SET logo_kanan = ? WHERE logo_kanan = ''", [$path]);
        }
        Bootstrap::jsonOk(['path' => $path, 'jenis' => $jenis], 'Gambar berhasil diunggah.');
    }

    public static function deleteBrandImage(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $jenis = trim((string)($in['jenis'] ?? 'logo'));
        if (!in_array($jenis, ['logo', 'logo_kiri', 'logo_kanan', 'kepala_ttd'], true)) {
            Bootstrap::jsonErr('Jenis gambar tidak valid.', 422);
        }
        Database::execute("UPDATE lembaga SET {$jenis} = ''");
        Bootstrap::jsonOk(null, 'Gambar berhasil dihapus.');
    }

    public static function getPengaturan(): void
    {
        Auth::requireOperator();
        $rows = Database::fetchAll('SELECT kunci, nilai FROM pengaturan');
        $map = [];
        foreach ($rows as $r) {
            $map[$r['kunci']] = $r['nilai'];
        }
        Bootstrap::jsonOk($map);
    }

    public static function savePengaturan(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $allowed = ['nama_penilaian', 'singkatan_penilaian', 'sistem_penilaian', 'kunci_input_guru', 'tampilkan_p5ra', 'tampilkan_kokurikuler', 'pembulatan_nilai'];
        foreach ($allowed as $k) {
            if (array_key_exists($k, $in)) {
                Database::execute(
                    'INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)',
                    [$k, (string)$in[$k]]
                );
            }
        }
        // Jika Operator sekaligus mengubah default Tahun Ajaran & Semester untuk halaman Login
        if (!empty($in['default_tahun_ajaran_id']) && !empty($in['default_semester_jenis'])) {
            $sem = Database::fetchOne(
                'SELECT id, tahun_ajaran_id FROM semester WHERE tahun_ajaran_id = ? AND jenis = ? LIMIT 1',
                [(int)$in['default_tahun_ajaran_id'], (int)$in['default_semester_jenis']]
            );
            if ($sem) {
                Database::execute('UPDATE semester SET aktif = 0');
                Database::execute('UPDATE tahun_ajaran SET aktif = 0');
                Database::execute('UPDATE semester SET aktif = 1 WHERE id = ?', [$sem['id']]);
                Database::execute('UPDATE tahun_ajaran SET aktif = 1 WHERE id = ?', [$sem['tahun_ajaran_id']]);
                Auth::setActiveSemester((int)$sem['id']);
            }
        }
        self::getPengaturan();
    }

    public static function listPeriods(): void
    {
        Auth::requireOperator();
        $ta = Database::fetchAll('SELECT * FROM tahun_ajaran ORDER BY tahun_mulai DESC, id DESC');
        $sem = Database::fetchAll(
            'SELECT s.*, ta.nama AS tahun_ajaran_nama FROM semester s JOIN tahun_ajaran ta ON ta.id = s.tahun_ajaran_id ORDER BY ta.tahun_mulai DESC, s.jenis ASC'
        );
        Bootstrap::jsonOk(['tahun_ajaran' => $ta, 'semesters' => $sem]);
    }

    public static function saveTahunAjaran(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $nama = trim((string)($in['nama'] ?? ''));
        $tahunMulai = (int)($in['tahun_mulai'] ?? (int)substr($nama, 0, 4));
        if ($nama === '' || $tahunMulai < 2000) {
            Bootstrap::jsonErr('Nama tahun ajaran wajib diisi (contoh: 2026/2027).', 422);
        }
        $dupTa = Database::fetchOne('SELECT id FROM tahun_ajaran WHERE nama = ?', [$nama]);
        if ($dupTa) {
            Bootstrap::jsonErr("Tahun ajaran '{$nama}' sudah terdaftar.", 422);
        }

        Database::begin();
        try {
            $taId = Database::insert('INSERT INTO tahun_ajaran (nama, tahun_mulai, aktif) VALUES (?, ?, 0)', [$nama, $tahunMulai]);
            $s1 = Database::insert('INSERT INTO semester (tahun_ajaran_id, jenis, nama, aktif) VALUES (?, 1, "Ganjil", 0)', [$taId]);
            $s2 = Database::insert('INSERT INTO semester (tahun_ajaran_id, jenis, nama, aktif) VALUES (?, 2, "Genap", 0)', [$taId]);

            // Salin pengaturan cetak dari semester sebelumnya sebagai default
            $lastCetak = Database::fetchOne('SELECT * FROM pengaturan_cetak ORDER BY id DESC LIMIT 1');
            $lembaga = Database::fetchOne('SELECT * FROM lembaga LIMIT 1');
            foreach ([$s1, $s2] as $sid) {
                Database::insert(
                    'INSERT INTO pengaturan_cetak (semester_id, judul_rapor, subjudul_rapor, cetak_tempat, cetak_tanggal, kop_baris1, kop_baris2, kop_baris3, urutan_seksi)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $sid,
                        $lastCetak['judul_rapor'] ?? 'CAPAIAN HASIL PENILAIAN TENGAH SEMESTER (PTS)',
                        $lastCetak['subjudul_rapor'] ?? strtoupper($lembaga['nama'] ?? JenjangConfig::meta()['nama_lengkap']),
                        $lastCetak['cetak_tempat'] ?? ($lembaga['kabupaten'] ?? ''),
                        date('Y-m-d'),
                        $lastCetak['kop_baris1'] ?? '',
                        $lastCetak['kop_baris2'] ?? strtoupper($lembaga['nama'] ?? ''),
                        $lastCetak['kop_baris3'] ?? ($lembaga['alamat'] ?? ''),
                        $lastCetak['urutan_seksi'] ?? json_encode(['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan']),
                    ]
                );
            }
            Database::commit();
            Bootstrap::jsonOk(['id' => $taId], 'Tahun ajaran baru (beserta Semester Ganjil & Genap) berhasil ditambahkan.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal membuat tahun ajaran: ' . $e->getMessage(), 400);
        }
    }

    public static function activateSemester(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $semId = (int)($in['semester_id'] ?? 0);
        $sem = Database::fetchOne('SELECT * FROM semester WHERE id = ?', [$semId]);
        if (!$sem) {
            Bootstrap::jsonErr('Semester tidak ditemukan.', 404);
        }
        Database::begin();
        Database::execute('UPDATE semester SET aktif = 0');
        Database::execute('UPDATE tahun_ajaran SET aktif = 0');
        Database::execute('UPDATE semester SET aktif = 1 WHERE id = ?', [$semId]);
        Database::execute('UPDATE tahun_ajaran SET aktif = 1 WHERE id = ?', [$sem['tahun_ajaran_id']]);
        Database::commit();
        $active = Auth::setActiveSemester($semId);
        Bootstrap::jsonOk($active, 'Semester aktif sistem berhasil diperbarui.');
    }

    public static function getPengaturanCetak(): void
    {
        Auth::requireAuth();
        $sem = Auth::activeSemester();
        $row = Database::fetchOne('SELECT * FROM pengaturan_cetak WHERE semester_id = ?', [$sem['id']]);
        if (!$row) {
            $lembaga = Database::fetchOne('SELECT * FROM lembaga LIMIT 1');
            $urutan = json_encode(['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan']);
            Database::insert(
                'INSERT INTO pengaturan_cetak (semester_id, judul_rapor, subjudul_rapor, cetak_tempat, cetak_tanggal, kop_baris1, kop_baris2, kop_baris3, urutan_seksi)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $sem['id'],
                    'CAPAIAN HASIL PENILAIAN TENGAH SEMESTER (PTS)',
                    strtoupper($lembaga['nama'] ?? JenjangConfig::meta()['nama_lengkap']),
                    $lembaga['kabupaten'] ?? '',
                    date('Y-m-d'),
                    '',
                    strtoupper($lembaga['nama'] ?? ''),
                    $lembaga['alamat'] ?? '',
                    $urutan,
                ]
            );
            $row = Database::fetchOne('SELECT * FROM pengaturan_cetak WHERE semester_id = ?', [$sem['id']]);
        }
        $row['urutan_seksi'] = json_decode((string)$row['urutan_seksi'], true) ?: ['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan'];
        Bootstrap::jsonOk($row);
    }

    public static function savePengaturanCetak(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();

        $urutan = is_array($in['urutan_seksi'] ?? null)
            ? json_encode(array_values($in['urutan_seksi']))
            : json_encode(['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan']);

        $kertas = in_array($in['kertas'] ?? 'A4', ['A4', 'F4', 'Letter'], true) ? $in['kertas'] : 'A4';
        $orientasi = ($in['orientasi'] ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';

        $params = [
            trim((string)($in['judul_rapor'] ?? 'CAPAIAN HASIL PENILAIAN TENGAH SEMESTER (PTS)')),
            trim((string)($in['subjudul_rapor'] ?? strtoupper(JenjangConfig::meta()['nama_lengkap']))),
            trim((string)($in['cetak_tempat'] ?? '')),
            !empty($in['cetak_tanggal']) ? (string)$in['cetak_tanggal'] : null,
            trim((string)($in['cetak_watermark'] ?? '')),
            !empty($in['watermark_logo']) ? 1 : 0,
            max(0.02, min(0.5, (float)($in['watermark_opacity'] ?? 0.08))),
            $kertas,
            $orientasi,
            max(4, min(40, (int)($in['margin_top'] ?? 12))),
            max(4, min(40, (int)($in['margin_bottom'] ?? 12))),
            max(4, min(40, (int)($in['margin_left'] ?? 15))),
            max(4, min(40, (int)($in['margin_right'] ?? 15))),
            max(8, min(16, (int)($in['font_size'] ?? 11))),
            max(1.0, min(2.0, (float)($in['line_height'] ?? 1.35))),
            !empty($in['kop_tampil']) ? 1 : 0,
            trim((string)($in['kop_baris1'] ?? '')),
            trim((string)($in['kop_baris2'] ?? '')),
            trim((string)($in['kop_baris3'] ?? '')),
            !empty($in['kop_logo_kiri']) ? 1 : 0,
            !empty($in['kop_logo_kanan']) ? 1 : 0,
            !empty($in['tampil_nomor_halaman']) ? 1 : 0,
            trim((string)($in['footer_teks'] ?? '')),
            !empty($in['tampil_sampul']) ? 1 : 0,
            !empty($in['tampil_identitas']) ? 1 : 0,
            !empty($in['tampil_sikap']) ? 1 : 0,
            !empty($in['tampil_kkm']) ? 1 : 0,
            !empty($in['tampil_predikat']) ? 1 : 0,
            !empty($in['tampil_deskripsi']) ? 1 : 0,
            !empty($in['tampil_p5ra']) ? 1 : 0,
            !empty($in['tampil_kokurikuler']) ? 1 : 0,
            !empty($in['tampil_ekstra']) ? 1 : 0,
            !empty($in['tampil_prestasi']) ? 1 : 0,
            !empty($in['tampil_absen']) ? 1 : 0,
            !empty($in['tampil_catatan']) ? 1 : 0,
            !isset($in['tampil_tanggapan_ortu']) || !empty($in['tampil_tanggapan_ortu']) ? 1 : 0,
            !isset($in['tampil_qr']) || !empty($in['tampil_qr']) ? 1 : 0,
            !empty($in['tampil_ttd_ortu']) ? 1 : 0,
            !empty($in['tampil_ttd_walas']) ? 1 : 0,
            !empty($in['tampil_ttd_kepala']) ? 1 : 0,
            trim((string)($in['label_ttd_ortu'] ?? 'Orang Tua / Wali')),
            trim((string)($in['label_ttd_walas'] ?? 'Wali Kelas')),
            trim((string)($in['label_ttd_kepala'] ?? 'Kepala Madrasah')),
            $urutan,
            $sem['id'],
        ];

        Database::execute(
            'UPDATE pengaturan_cetak SET
                judul_rapor=?, subjudul_rapor=?, cetak_tempat=?, cetak_tanggal=?, cetak_watermark=?,
                watermark_logo=?, watermark_opacity=?, kertas=?, orientasi=?,
                margin_top=?, margin_bottom=?, margin_left=?, margin_right=?, font_size=?, line_height=?,
                kop_tampil=?, kop_baris1=?, kop_baris2=?, kop_baris3=?, kop_logo_kiri=?, kop_logo_kanan=?,
                tampil_nomor_halaman=?, footer_teks=?,
                tampil_sampul=?, tampil_identitas=?, tampil_sikap=?, tampil_kkm=?, tampil_predikat=?, tampil_deskripsi=?,
                tampil_p5ra=?, tampil_kokurikuler=?, tampil_ekstra=?, tampil_prestasi=?, tampil_absen=?, tampil_catatan=?,
                tampil_tanggapan_ortu=?, tampil_qr=?,
                tampil_ttd_ortu=?, tampil_ttd_walas=?, tampil_ttd_kepala=?,
                label_ttd_ortu=?, label_ttd_walas=?, label_ttd_kepala=?, urutan_seksi=?
             WHERE semester_id = ?',
            $params
        );
        self::getPengaturanCetak();
    }

    public static function listOperators(): void
    {
        Auth::requireProktorOnly();
        $rows = Database::fetchAll('SELECT id, username, nama, email, hp, level, aktif, created_at FROM users_operator ORDER BY id ASC');
        Bootstrap::jsonOk($rows);
    }

    public static function saveOperator(): void
    {
        Auth::requireProktorOnly();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $username = trim((string)($in['username'] ?? ''));
        $nama = trim((string)($in['nama'] ?? ''));
        $level = ($in['level'] ?? 'staf') === 'proktor' ? 'proktor' : 'staf';
        $aktif = !isset($in['aktif']) || (bool)$in['aktif'] ? 1 : 0;
        $password = (string)($in['password'] ?? '');

        if ($username === '' || $nama === '') {
            Bootstrap::jsonErr('Username dan nama wajib diisi.', 422);
        }
        $dupOp = Database::fetchOne('SELECT id FROM users_operator WHERE username = ? AND id <> ?', [$username, $id]);
        if ($dupOp) {
            Bootstrap::jsonErr("Username '{$username}' sudah digunakan oleh operator lain.", 422);
        }
        $dupGuru = Database::fetchOne('SELECT id FROM guru WHERE username = ?', [$username]);
        if ($dupGuru) {
            Bootstrap::jsonErr("Username '{$username}' sudah dipakai oleh akun Guru. Akun Operator tidak boleh digabung/ditumpuk dengan akun Guru.", 422);
        }

        if ($id > 0) {
            if ($password !== '') {
                if (strlen($password) < 6) Bootstrap::jsonErr('Password minimal 6 karakter.', 422);
                Database::execute(
                    'UPDATE users_operator SET username=?, nama=?, email=?, hp=?, level=?, aktif=?, password_hash=? WHERE id=?',
                    [$username, $nama, trim((string)($in['email'] ?? '')), trim((string)($in['hp'] ?? '')), $level, $aktif, password_hash($password, PASSWORD_BCRYPT), $id]
                );
            } else {
                Database::execute(
                    'UPDATE users_operator SET username=?, nama=?, email=?, hp=?, level=?, aktif=? WHERE id=?',
                    [$username, $nama, trim((string)($in['email'] ?? '')), trim((string)($in['hp'] ?? '')), $level, $aktif, $id]
                );
            }
            Bootstrap::jsonOk(['id' => $id], 'Akun operator diperbarui.');
        }

        if (strlen($password) < 6) {
            Bootstrap::jsonErr('Password akun baru minimal 6 karakter.', 422);
        }
        $newId = Database::insert(
            'INSERT INTO users_operator (username, nama, email, hp, password_hash, level, aktif) VALUES (?,?,?,?,?,?,?)',
            [$username, $nama, trim((string)($in['email'] ?? '')), trim((string)($in['hp'] ?? '')), password_hash($password, PASSWORD_BCRYPT), $level, $aktif]
        );
        Bootstrap::jsonOk(['id' => $newId], 'Akun operator baru berhasil ditambahkan.');
    }

    public static function deleteOperator(): void
    {
        $me = Auth::requireProktorOnly();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        if ($id === (int)$me['id']) {
            Bootstrap::jsonErr('Tidak dapat menghapus akun sendiri yang sedang aktif.', 400);
        }
        Database::execute('DELETE FROM users_operator WHERE id = ?', [$id]);
        Bootstrap::jsonOk(null, 'Akun operator dihapus.');
    }
}
