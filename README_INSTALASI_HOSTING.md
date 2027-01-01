# Rapor Digital Tengah Semester Madrasah — Panduan Instalasi (MI, MTs & MA)

**Rapor Digital Tengah Semester Madrasah** adalah aplikasi web **100% open-source & clean-room** (PHP 8.x native + Vue 3 SPA, tanpa ionCube Loader) yang dibangun khusus untuk mengelola **Penilaian Tengah Semester (PTS / STS)** pada jenjang **MI (Madrasah Ibtidaiyah)**, **MTs (Madrasah Tsanawiyah)**, dan **MA (Madrasah Aliyah)**. Nama aplikasi default dapat diubah bebas oleh Proktor/Operator kapan saja di menu **Profil Madrasah**.

Cukup unggah dan ekstrak ke folder hosting (`public_html` cPanel / DirectAdmin / hPanel), lalu **Setup Wizard Instalasi Awal** akan berjalan otomatis.

## Persyaratan Hosting
- PHP **8.0 / 8.1 / 8.2 / 8.3 / 8.4**
- Ekstensi PHP standar: `pdo_mysql`, `mbstring`, `zip`, `xml`, `fileinfo`, `gd`
- Database MySQL 5.7+ / 8.0+ atau MariaDB 10.3+
- Apache / LiteSpeed (`mod_rewrite` aktif melalui `.htaccess`)

## Langkah Instalasi di Hosting (3 Langkah)
1. **Upload / Ekstrak ZIP ke Hosting**
   - Upload `MadraPTS-v1.0-BengkelAnime-Release.zip` ke `public_html/` (atau subfolder seperti `public_html/pts/`) lalu Extract.
   - Pastikan folder `storage/config/`, `storage/uploads/`, dan `storage/backups/` memiliki izin tulis (`chmod 755`).
2. **Buat Database MySQL di cPanel**
   - Buat 1 database kosong dan 1 user MySQL (*All Privileges*).
3. **Buka Domain di Browser (Setup Wizard Otomatis 4 Langkah)**
   - **Langkah 1 — Database Hosting**: Isi Host (`localhost`), Nama DB, User DB, Password DB → klik **Uji Koneksi Database**.
   - **Langkah 2 — Pilih Jenjang (MI / MTs / MA) & Data Lembaga**:
     - Pilih **MI** (Kelas I–VI / Fase A–C), **MTs** (Kelas VII–IX / Fase D), atau **MA** (Kelas X–XII / Fase E–F + Jurusan).
     - Pilihan jenjang akan **dikunci permanen** setelah instalasi agar struktur tingkat, fase, format rapor, dan validasi Excel tetap konsisten.
   - **Langkah 3 — Akademik & PTS**: Atur Tahun Ajaran, Semester aktif, Judul Penilaian (PTS/STS), dan muat otomatis Mapel K13 & Kurikulum Merdeka, Target P5RA, serta Ekstrakurikuler sesuai jenjang.
   - **Langkah 4 — Akun Operator Utama**: Buat username & password Proktor/Operator.

## Fitur Utama
- **Multi-Jenjang MI, MTs & MA** dengan aturan tingkat, Fase (A–F), peminatan/jurusan, serta kelompok mapel yang menyesuaikan jenjang terkunci.
- **Khusus Penilaian Tengah Semester (PTS / STS)**: Mendukung Kurikulum 2013 (K13), Kurikulum Merdeka, P5RA, Kokurikuler, dan Ekstrakurikuler (kode predikat A–D + Excel import).
- **100% Mandiri & Customizable**: Bebas ubah identitas lembaga, unggah 2 logo kop sendiri (kosong secara bawaan), atur penataan rapor (kertas, margin, font, kop, urutan seksi, QR verifikasi offline).
- **Mode Terang & Mode Malam (Dark Mode)** + animasi navigasi minimalis + **Pencarian Instan & Global Quick Search (`Ctrl+K`)**.
- **Tahun Ajaran Otomatis 12 Juli & Carry-Forward Semester**: Data siswa dan kelas otomatis terbawa saat pindah semester, disertai pilihan Tahun Ajaran & Semester langsung di halaman Login.
- **Input Siswa Manual + Import Bulk Excel Filter Ketat (All-or-Nothing)**.
- **Hirarki Akses 3 Tingkat + Akses 2 Arah**: Level 1 Operator/Proktor, Level 2 Wali Kelas + Guru, Level 3 Guru Mapel & Pembina Ekskul, plus tombol **Masuk Sebagai Guru** untuk Operator.
- **Backup & Restore ZIP** penuh dengan verifikasi checksum SHA-256.

## Hak Cipta & Lisensi
Copyright (C) 2027 **BengkelAnime** ([https://github.com/BengkelAnime](https://github.com/BengkelAnime)).
Didistribusikan di bawah lisensi **GNU GPLv3** (lihat `LICENSE` dan `THIRD_PARTY_LICENSES.md`). Gratis untuk sekolah/madrasah dan pendidikan; dilarang dijual ulang secara tertutup atau menghapus kredit pengembang.

## Tutorial & Dukungan
- **YouTube**: [https://www.youtube.com/@bengkelnime](https://www.youtube.com/@bengkelnime)
- **GitHub**: [https://github.com/BengkelAnime](https://github.com/BengkelAnime)
