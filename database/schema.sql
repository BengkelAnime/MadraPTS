-- ============================================================================
-- MadraPTS — Skema Database MySQL 5.7+ / 8.x / MariaDB (MI, MTs, MA)
-- 100% Mandiri, Bebas ionCube, Mendukung K13 + Kurikulum Merdeka + P5RA + Kokurikuler
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `lembaga` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(200) NOT NULL DEFAULT '',
  `nsm` VARCHAR(50) NOT NULL DEFAULT '',
  `npsn` VARCHAR(50) NOT NULL DEFAULT '',
  `jenjang` VARCHAR(20) NOT NULL DEFAULT 'MA',
  `status_madrasah` ENUM('Negeri','Swasta') NOT NULL DEFAULT 'Swasta',
  `alamat` TEXT,
  `kelurahan` VARCHAR(100) NOT NULL DEFAULT '',
  `kecamatan` VARCHAR(100) NOT NULL DEFAULT '',
  `kabupaten` VARCHAR(100) NOT NULL DEFAULT '',
  `provinsi` VARCHAR(100) NOT NULL DEFAULT '',
  `kode_pos` VARCHAR(20) NOT NULL DEFAULT '',
  `telepon` VARCHAR(50) NOT NULL DEFAULT '',
  `email` VARCHAR(150) NOT NULL DEFAULT '',
  `website` VARCHAR(150) NOT NULL DEFAULT '',
  `logo` VARCHAR(255) NOT NULL DEFAULT '',
  `logo_kanan` VARCHAR(255) NOT NULL DEFAULT '',
  `logo_kiri` VARCHAR(255) NOT NULL DEFAULT '',
  `kepala_nama` VARCHAR(150) NOT NULL DEFAULT '',
  `kepala_nip` VARCHAR(50) NOT NULL DEFAULT '',
  `kepala_ttd` VARCHAR(255) NOT NULL DEFAULT '',
  `judul_aplikasi` VARCHAR(150) NOT NULL DEFAULT 'Rapor Digital Tengah Semester Madrasah',
  `subjudul_penilaian` VARCHAR(150) NOT NULL DEFAULT 'Madrasah Aliyah',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengaturan` (
  `kunci` VARCHAR(100) NOT NULL,
  `nilai` TEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users_operator` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(100) NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL DEFAULT '',
  `hp` VARCHAR(50) NOT NULL DEFAULT '',
  `password_hash` VARCHAR(255) NOT NULL,
  `level` ENUM('proktor','staf') NOT NULL DEFAULT 'proktor',
  `foto` VARCHAR(255) NOT NULL DEFAULT '',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_operator_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tahun_ajaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(50) NOT NULL,
  `tahun_mulai` SMALLINT UNSIGNED NOT NULL DEFAULT 2025,
  `aktif` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ta_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `semester` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `jenis` TINYINT(1) NOT NULL COMMENT '1=Ganjil, 2=Genap',
  `nama` VARCHAR(50) NOT NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sem_ta_jenis` (`tahun_ajaran_id`, `jenis`),
  CONSTRAINT `fk_sem_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengaturan_cetak` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `semester_id` INT UNSIGNED NOT NULL,
  `judul_rapor` VARCHAR(200) NOT NULL DEFAULT 'LAPORAN HASIL PENILAIAN TENGAH SEMESTER (PTS)',
  `subjudul_rapor` VARCHAR(200) NOT NULL DEFAULT 'MADRASAH ALIYAH',
  `cetak_tempat` VARCHAR(150) NOT NULL DEFAULT '',
  `cetak_tanggal` DATE NULL,
  `cetak_watermark` VARCHAR(150) NOT NULL DEFAULT '',
  `watermark_logo` TINYINT(1) NOT NULL DEFAULT 0,
  `watermark_opacity` DECIMAL(3,2) NOT NULL DEFAULT 0.08,
  `kertas` ENUM('A4','F4','Letter') NOT NULL DEFAULT 'A4',
  `orientasi` ENUM('portrait','landscape') NOT NULL DEFAULT 'portrait',
  `margin_top` SMALLINT UNSIGNED NOT NULL DEFAULT 12,
  `margin_bottom` SMALLINT UNSIGNED NOT NULL DEFAULT 12,
  `margin_left` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  `margin_right` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
  `font_size` TINYINT UNSIGNED NOT NULL DEFAULT 11,
  `line_height` DECIMAL(3,2) NOT NULL DEFAULT 1.35,
  `kop_tampil` TINYINT(1) NOT NULL DEFAULT 1,
  `kop_baris1` VARCHAR(200) NOT NULL DEFAULT '',
  `kop_baris2` VARCHAR(200) NOT NULL DEFAULT '',
  `kop_baris3` VARCHAR(255) NOT NULL DEFAULT '',
  `kop_logo_kiri` TINYINT(1) NOT NULL DEFAULT 1,
  `kop_logo_kanan` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_nomor_halaman` TINYINT(1) NOT NULL DEFAULT 1,
  `footer_teks` VARCHAR(200) NOT NULL DEFAULT 'Rapor Penilaian Tengah Semester (PTS)',
  `tampil_sampul` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_identitas` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_sikap` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_kkm` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_predikat` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_deskripsi` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_p5ra` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_kokurikuler` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_ekstra` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_prestasi` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_absen` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_catatan` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_tanggapan_ortu` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_qr` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_ttd_ortu` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_ttd_walas` TINYINT(1) NOT NULL DEFAULT 1,
  `tampil_ttd_kepala` TINYINT(1) NOT NULL DEFAULT 1,
  `label_ttd_ortu` VARCHAR(100) NOT NULL DEFAULT 'Orang Tua / Wali',
  `label_ttd_walas` VARCHAR(100) NOT NULL DEFAULT 'Wali Kelas',
  `label_ttd_kepala` VARCHAR(100) NOT NULL DEFAULT 'Kepala Madrasah',
  `urutan_seksi` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cetak_sem` (`semester_id`),
  CONSTRAINT `fk_cetak_sem` FOREIGN KEY (`semester_id`) REFERENCES `semester`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mapel` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(30) NOT NULL DEFAULT '',
  `nama` VARCHAR(150) NOT NULL,
  `nama_singkat` VARCHAR(40) NOT NULL DEFAULT '',
  `kelompok` VARCHAR(40) NOT NULL DEFAULT 'A',
  `sub_kelompok` VARCHAR(60) NOT NULL DEFAULT '',
  `kurikulum_id` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=Keduanya, 1=K13, 2=Kurmer',
  `urutan` INT NOT NULL DEFAULT 100,
  `jenis_nilai` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=Biasa, 1=Ada Sikap Khusus',
  `kkm_default` TINYINT UNSIGNED NOT NULL DEFAULT 75,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_mapel_kur_urut` (`kurikulum_id`, `urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `guru` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nuptk` VARCHAR(50) NOT NULL DEFAULT '',
  `nip` VARCHAR(50) NOT NULL DEFAULT '',
  `nama` VARCHAR(150) NOT NULL,
  `jk` ENUM('L','P') NOT NULL DEFAULT 'L',
  `tempat_lahir` VARCHAR(100) NOT NULL DEFAULT '',
  `tgl_lahir` DATE NULL,
  `pendidikan` VARCHAR(80) NOT NULL DEFAULT '',
  `hp` VARCHAR(50) NOT NULL DEFAULT '',
  `email` VARCHAR(150) NOT NULL DEFAULT '',
  `username` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `foto` VARCHAR(255) NOT NULL DEFAULT '',
  `ttd_image` VARCHAR(255) NOT NULL DEFAULT '',
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_guru_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kelas` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `tingkat` TINYINT UNSIGNED NOT NULL COMMENT '10, 11, 12',
  `jurusan` VARCHAR(60) NOT NULL DEFAULT 'Umum',
  `nama` VARCHAR(100) NOT NULL,
  `kurikulum_id` TINYINT(1) NOT NULL DEFAULT 2 COMMENT '1=K13, 2=Kurmer',
  `wali_kelas_id` INT UNSIGNED NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_kelas_sem` (`semester_id`, `tingkat`),
  CONSTRAINT `fk_kelas_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kelas_sem` FOREIGN KEY (`semester_id`) REFERENCES `semester`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kelas_walas` FOREIGN KEY (`wali_kelas_id`) REFERENCES `guru`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nis_lokal` VARCHAR(50) NOT NULL,
  `nisn` VARCHAR(20) NOT NULL DEFAULT '',
  `nama` VARCHAR(150) NOT NULL,
  `jk` ENUM('L','P') NOT NULL DEFAULT 'L',
  `tempat_lahir` VARCHAR(100) NOT NULL DEFAULT '',
  `tgl_lahir` DATE NULL,
  `password_hash` VARCHAR(255) NOT NULL DEFAULT '',
  `alamat` TEXT,
  `agama` VARCHAR(40) NOT NULL DEFAULT 'Islam',
  `status_keluarga` VARCHAR(60) NOT NULL DEFAULT 'Anak Kandung',
  `anak_ke` VARCHAR(10) NOT NULL DEFAULT '',
  `no_hp` VARCHAR(50) NOT NULL DEFAULT '',
  `sekolah_asal` VARCHAR(150) NOT NULL DEFAULT '',
  `tgl_terima` DATE NULL,
  `tingkat_awal` VARCHAR(20) NOT NULL DEFAULT '10',
  `nama_ayah` VARCHAR(150) NOT NULL DEFAULT '',
  `nama_ibu` VARCHAR(150) NOT NULL DEFAULT '',
  `pekerjaan_ayah` VARCHAR(100) NOT NULL DEFAULT '',
  `pekerjaan_ibu` VARCHAR(100) NOT NULL DEFAULT '',
  `alamat_ortu` TEXT,
  `nama_wali` VARCHAR(150) NOT NULL DEFAULT '',
  `pekerjaan_wali` VARCHAR(100) NOT NULL DEFAULT '',
  `alamat_wali` TEXT,
  `foto` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('aktif','mutasi','lulus','keluar') NOT NULL DEFAULT 'aktif',
  `tgl_mutasi` DATE NULL,
  `alasan_mutasi` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_siswa_nis` (`nis_lokal`),
  KEY `idx_siswa_nisn` (`nisn`),
  KEY `idx_siswa_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kelas_siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `status_naik` ENUM('belum','naik','tinggal','lulus') NOT NULL DEFAULT 'belum',
  `catatan_kenaikan` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ks_sem_siswa` (`semester_id`, `siswa_id`),
  KEY `idx_ks_kelas` (`kelas_id`),
  CONSTRAINT `fk_ks_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ks_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ks_sem` FOREIGN KEY (`semester_id`) REFERENCES `semester`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ajar` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `mapel_id` INT UNSIGNED NOT NULL,
  `guru_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `tahun_ajaran_id` INT UNSIGNED NOT NULL,
  `jtm` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `bobot_harian` TINYINT UNSIGNED NOT NULL DEFAULT 60,
  `bobot_pts` TINYINT UNSIGNED NOT NULL DEFAULT 40,
  `kkm` TINYINT UNSIGNED NOT NULL DEFAULT 75,
  `kirim_pengetahuan` TINYINT(1) NOT NULL DEFAULT 0,
  `kirim_keterampilan` TINYINT(1) NOT NULL DEFAULT 0,
  `kirim_sikap` TINYINT(1) NOT NULL DEFAULT 0,
  `lock_nilai` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ajar_kelas_mapel` (`kelas_id`, `mapel_id`),
  KEY `idx_ajar_guru_sem` (`guru_id`, `semester_id`),
  CONSTRAINT `fk_ajar_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ajar_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mapel`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ajar_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_pengetahuan_detail` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ajar_id` INT UNSIGNED NOT NULL,
  `kode` VARCHAR(30) NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `materi` TEXT,
  `jenis` ENUM('harian','sumatif') NOT NULL DEFAULT 'harian',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_npd_ajar` (`ajar_id`),
  CONSTRAINT `fk_npd_ajar` FOREIGN KEY (`ajar_id`) REFERENCES `ajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_pengetahuan_siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `detail_id` INT UNSIGNED NOT NULL,
  `ajar_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `nilai` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nps_detail_siswa` (`detail_id`, `siswa_id`),
  KEY `idx_nps_ajar_siswa` (`ajar_id`, `siswa_id`),
  CONSTRAINT `fk_nps_detail` FOREIGN KEY (`detail_id`) REFERENCES `nilai_pengetahuan_detail`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nps_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_pts_siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ajar_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `nilai_harian_avg` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `nilai_pts` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `nilai_akhir` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `predikat` VARCHAR(5) NOT NULL DEFAULT '',
  `deskripsi` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pts_ajar_siswa` (`ajar_id`, `siswa_id`),
  CONSTRAINT `fk_pts_ajar` FOREIGN KEY (`ajar_id`) REFERENCES `ajar`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pts_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_keterampilan_detail` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ajar_id` INT UNSIGNED NOT NULL,
  `kode` VARCHAR(30) NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `materi` TEXT,
  `jenis` ENUM('praktek','proyek','portofolio') NOT NULL DEFAULT 'praktek',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nkd_ajar` (`ajar_id`),
  CONSTRAINT `fk_nkd_ajar` FOREIGN KEY (`ajar_id`) REFERENCES `ajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_keterampilan_siswa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `detail_id` INT UNSIGNED NOT NULL,
  `ajar_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `nilai` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nks_detail_siswa` (`detail_id`, `siswa_id`),
  KEY `idx_nks_ajar_siswa` (`ajar_id`, `siswa_id`),
  CONSTRAINT `fk_nks_detail` FOREIGN KEY (`detail_id`) REFERENCES `nilai_keterampilan_detail`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nks_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_keterampilan_rekap` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ajar_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `nilai_akhir` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `predikat` VARCHAR(5) NOT NULL DEFAULT '',
  `deskripsi` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nkr_ajar_siswa` (`ajar_id`, `siswa_id`),
  CONSTRAINT `fk_nkr_ajar` FOREIGN KEY (`ajar_id`) REFERENCES `ajar`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nkr_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nilai_sikap_mapel` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ajar_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `jenis` ENUM('spiritual','sosial') NOT NULL DEFAULT 'spiritual',
  `predikat` VARCHAR(10) NOT NULL DEFAULT 'B',
  `deskripsi` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nsm_ajar_siswa_jenis` (`ajar_id`, `siswa_id`, `jenis`),
  CONSTRAINT `fk_nsm_ajar` FOREIGN KEY (`ajar_id`) REFERENCES `ajar`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_nsm_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kkm_tingkat` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `semester_id` INT UNSIGNED NOT NULL,
  `tingkat` TINYINT UNSIGNED NOT NULL,
  `mapel_id` INT UNSIGNED NOT NULL,
  `kkm` TINYINT UNSIGNED NOT NULL DEFAULT 75,
  `predikat_a` TINYINT UNSIGNED NOT NULL DEFAULT 92,
  `predikat_b` TINYINT UNSIGNED NOT NULL DEFAULT 83,
  `predikat_c` TINYINT UNSIGNED NOT NULL DEFAULT 75,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kkm_sem_tkt_mpl` (`semester_id`, `tingkat`, `mapel_id`),
  CONSTRAINT `fk_kkm_sem` FOREIGN KEY (`semester_id`) REFERENCES `semester`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kkm_mapel` FOREIGN KEY (`mapel_id`) REFERENCES `mapel`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ekstrakurikuler` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `semester_id` INT UNSIGNED NOT NULL,
  `nama` VARCHAR(120) NOT NULL,
  `pembina_guru_id` INT UNSIGNED NULL,
  `aktif` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_ekskul_sem` (`semester_id`),
  CONSTRAINT `fk_ekskul_sem` FOREIGN KEY (`semester_id`) REFERENCES `semester`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ekskul_guru` FOREIGN KEY (`pembina_guru_id`) REFERENCES `guru`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ekstrakurikuler_nilai` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ekstrakurikuler_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `kode_nilai` VARCHAR(5) NOT NULL DEFAULT 'B',
  `predikat` VARCHAR(30) NOT NULL DEFAULT 'Baik',
  `keterangan` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_eksn_eks_siswa` (`ekstrakurikuler_id`, `siswa_id`),
  CONSTRAINT `fk_eksn_eks` FOREIGN KEY (`ekstrakurikuler_id`) REFERENCES `ekstrakurikuler`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_eksn_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `walas_absen` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `sakit` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `izin` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `alpha` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_absen_kss` (`kelas_id`, `siswa_id`, `semester_id`),
  CONSTRAINT `fk_absen_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_absen_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `walas_catatan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `catatan` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_catatan_kss` (`kelas_id`, `siswa_id`, `semester_id`),
  CONSTRAINT `fk_catatan_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_catatan_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `walas_prestasi` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `jenis` VARCHAR(100) NOT NULL DEFAULT '',
  `keterangan` TEXT,
  PRIMARY KEY (`id`),
  KEY `idx_prestasi_kss` (`kelas_id`, `siswa_id`, `semester_id`),
  CONSTRAINT `fk_prestasi_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prestasi_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `walas_sikap` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `jenis` ENUM('spiritual','sosial') NOT NULL,
  `predikat` VARCHAR(30) NOT NULL DEFAULT 'Baik',
  `butir_menonjol` TEXT,
  `butir_meningkat` TEXT,
  `deskripsi` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_wsikap_kssj` (`kelas_id`, `siswa_id`, `semester_id`, `jenis`),
  CONSTRAINT `fk_wsikap_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_wsikap_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `p5ra_target` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dimensi` VARCHAR(150) NOT NULL,
  `elemen` VARCHAR(150) NOT NULL,
  `subelemen` VARCHAR(150) NOT NULL,
  `fase` VARCHAR(20) NOT NULL DEFAULT 'E/F',
  `nilai_ra` VARCHAR(150) NOT NULL DEFAULT '',
  `target_detail` TEXT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `p5ra_pembina` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `guru_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `kirim` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_p5pembina_kg` (`kelas_id`, `guru_id`, `semester_id`),
  CONSTRAINT `fk_p5p_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_p5p_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `p5ra_proyek` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pembina_id` INT UNSIGNED NOT NULL,
  `tema` VARCHAR(150) NOT NULL,
  `judul` VARCHAR(200) NOT NULL,
  `deskripsi` TEXT,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_p5pr_pembina` FOREIGN KEY (`pembina_id`) REFERENCES `p5ra_pembina`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `p5ra_proyek_target` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `proyek_id` INT UNSIGNED NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_p5pt` (`proyek_id`, `target_id`),
  CONSTRAINT `fk_p5pt_proyek` FOREIGN KEY (`proyek_id`) REFERENCES `p5ra_proyek`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_p5pt_target` FOREIGN KEY (`target_id`) REFERENCES `p5ra_target`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `p5ra_nilai` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `proyek_id` INT UNSIGNED NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `nilai` ENUM('BB','MB','BSH','SB') NOT NULL DEFAULT 'BSH',
  `catatan` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_p5n` (`proyek_id`, `target_id`, `siswa_id`),
  CONSTRAINT `fk_p5n_proyek` FOREIGN KEY (`proyek_id`) REFERENCES `p5ra_proyek`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_p5n_target` FOREIGN KEY (`target_id`) REFERENCES `p5ra_target`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_p5n_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kokurikuler_koordinator` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kelas_id` INT UNSIGNED NOT NULL,
  `guru_id` INT UNSIGNED NOT NULL,
  `semester_id` INT UNSIGNED NOT NULL,
  `kirim` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_koko_kg` (`kelas_id`, `guru_id`, `semester_id`),
  CONSTRAINT `fk_koko_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_koko_guru` FOREIGN KEY (`guru_id`) REFERENCES `guru`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kokurikuler_kegiatan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `koordinator_id` INT UNSIGNED NOT NULL,
  `dimensi` VARCHAR(150) NOT NULL DEFAULT '',
  `nama_kegiatan` VARCHAR(200) NOT NULL,
  `deskripsi` TEXT,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_kokeg_koko` FOREIGN KEY (`koordinator_id`) REFERENCES `kokurikuler_koordinator`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `kokurikuler_nilai` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kegiatan_id` INT UNSIGNED NOT NULL,
  `siswa_id` INT UNSIGNED NOT NULL,
  `nilai` TINYINT UNSIGNED NOT NULL DEFAULT 3 COMMENT '1=Perlu Bimbingan, 2=Cukup, 3=Baik, 4=Sangat Baik',
  `catatan` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kon_ks` (`kegiatan_id`, `siswa_id`),
  CONSTRAINT `fk_kon_keg` FOREIGN KEY (`kegiatan_id`) REFERENCES `kokurikuler_kegiatan`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_kon_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_role` VARCHAR(30) NOT NULL DEFAULT '',
  `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `user_nama` VARCHAR(150) NOT NULL DEFAULT '',
  `username` VARCHAR(100) NOT NULL DEFAULT '',
  `aksi` VARCHAR(60) NOT NULL DEFAULT 'login',
  `keterangan` VARCHAR(255) NOT NULL DEFAULT '',
  `ip_address` VARCHAR(64) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_act_role_user` (`user_role`, `user_id`),
  KEY `idx_act_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `backup_log` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `filename` VARCHAR(200) NOT NULL,
  `size_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `sha256` VARCHAR(64) NOT NULL DEFAULT '',
  `created_by` VARCHAR(150) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
