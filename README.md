<div align="center">

<img src="assets/logo-madrapts.png" alt="Logo Resmi MadraPTS" width="170" />

# MadraPTS
### Rapor Digital Tengah Semester Madrasah (MI, MTs & MA)

Aplikasi web **open-source & clean-room** khusus untuk pengelolaan dan pencetakan **Penilaian Tengah Semester (PTS / STS)** pada jenjang **Madrasah Ibtidaiyah (MI)**, **Madrasah Tsanawiyah (MTs)**, dan **Madrasah Aliyah (MA)** — ringan, mandiri tanpa sinkronisasi pusat, tanpa ionCube, dan siap pakai di shared hosting.

<p>
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-GNU_GPLv3-0d9488?style=for-the-badge&logo=gnu&logoColor=white" alt="License: GPLv3" /></a>
  <a href="https://www.php.net/"><img src="https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.0+" /></a>
  <a href="https://vuejs.org/"><img src="https://img.shields.io/badge/Vue.js-3.5-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white" alt="Vue.js 3.5" /></a>
  <a href="https://vitejs.dev/"><img src="https://img.shields.io/badge/Vite-6.1-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite 6.1" /></a>
  <img src="https://img.shields.io/badge/MySQL_%2F_MariaDB-PDO_InnoDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL / MariaDB" />
</p>
<p>
  <img src="https://img.shields.io/badge/PhpSpreadsheet-1.30_XLSX-217346?style=for-the-badge&logo=microsoftexcel&logoColor=white" alt="PhpSpreadsheet" />
  <img src="https://img.shields.io/badge/Apache_%2F_cPanel-Shared_Hosting_Ready-D22128?style=for-the-badge&logo=apache&logoColor=white" alt="Shared Hosting Ready" />
  <img src="https://img.shields.io/badge/ionCube-Tidak_Diperlukan-10b981?style=for-the-badge" alt="No ionCube" />
  <img src="https://img.shields.io/badge/Jenjang-MI_%7C_MTs_%7C_MA-0284c7?style=for-the-badge" alt="MI MTs MA" />
  <img src="https://img.shields.io/badge/UI-Mode_Terang_%2F_Malam-1e293b?style=for-the-badge" alt="Light and Dark Mode" />
</p>
<p>
  <a href="https://www.youtube.com/@bengkelnime" target="_blank" rel="noopener noreferrer"><img src="https://img.shields.io/badge/YouTube-@bengkelnime-FF0000?style=for-the-badge&logo=youtube&logoColor=white" alt="YouTube BengkelAnime" /></a>
  <a href="https://github.com/BengkelAnime" target="_blank" rel="noopener noreferrer"><img src="https://img.shields.io/badge/GitHub-BengkelAnime-181717?style=for-the-badge&logo=github&logoColor=white" alt="GitHub BengkelAnime" /></a>
</p>

</div>

---

## Tentang Aplikasi

Di banyak madrasah, pengelolaan **Penilaian Tengah Semester (PTS / STS)** masih dilakukan secara manual menggunakan spreadsheet terpisah, rawan salah rumus, memakan waktu saat merekap nilai lintas guru, dan sulit dicetak rapi untuk dibagikan kepada wali murid. Sementara itu, aplikasi rapor akhir semester biasanya terikat sinkronisasi pusat, membutuhkan ekstensi berbayar/tertutup seperti ionCube, atau tidak menyediakan format khusus tengah semester yang fleksibel.

**MadraPTS** (*nama default: **Rapor Digital Tengah Semester Madrasah**, dapat diubah bebas oleh Proktor*) hadir untuk menyelesaikan masalah tersebut:

- **100% Mandiri & Open-Source**: Seluruh data lembaga, kurikulum, mata pelajaran, siswa, guru, KKM/KKTP, hingga tata letak cetak dikelola penuh di server madrasah tanpa ketergantungan sinkronisasi pusat.
- **Siap Copy-Paste ke Hosting**: Tidak memerlukan ionCube Loader; begitu diunggah ke hosting, **Setup Wizard 4 Langkah** muncul otomatis untuk konfigurasi database, pemilihan jenjang, profil madrasah, dan pembuatan akun Proktor utama.
- **Kertas Cetak Rapor 100% Bersih**: Dokumen rapor PTS siswa, sampul, identitas, maupun legger PDF dicetak bersih dengan format formal madrasah tanpa watermark atau kredit pengembang.

---

## Fitur Utama

### Akademik & Multi-Jenjang
- **Dukungan Penuh MI, MTs & MA (Terkunci saat Instalasi)**:
  - **MI**: Kelas I–VI (Tingkat 1–6), Fase A/B/C, tanpa jurusan, kelulusan kelas 6.
  - **MTs**: Kelas VII–IX (Tingkat 7–9), Fase D, tanpa jurusan, kelulusan kelas 9.
  - **MA**: Kelas X–XII (Tingkat 10–12), Fase E/F, mendukung jurusan/peminatan serta pengelompokan *Mata Pelajaran Umum* & *Pilihan*.
- **Kurikulum 2013 (K13) & Kurikulum Merdeka**: Mendukung penilaian harian/sumatif, PTS/STS dengan bobot kustom, keterampilan & sikap (K13), **P5RA**, **Kokurikuler**, serta **Ekstrakurikuler** (input kode predikat `A–D` + import Excel).
- **Tahun Ajaran Otomatis (12 Juli) & Carry-Forward Semester**: Tahun ajaran baru bertambah otomatis setiap 12 Juli; perpindahan semester (misalnya Ganjil → Genap) otomatis membawa data kelas, siswa aktif, pembagian mengajar, dan ekstrakurikuler, lengkap dengan fitur **Naik Kelas** dan **Kelulusan Alumni**.

### Pengelolaan Data & Validasi Ketat
- **Input Manual + Bulk Import Excel Strict (All-or-Nothing)**: Mendukung impor massal Siswa, Guru, Ekstrakurikuler, dan Nilai dari template `.xlsx`. Jika ekstensi palsu, header tidak sesuai, NIS/NISN duplikat, jenis kelamin salah, atau tingkat tidak sesuai jenjang, seluruh impor ditolak otomatis disertai laporan kesalahan per baris dan kolom.
- **Identitas & Kop Mandiri**: Nama aplikasi, profil lembaga, 2 slot logo kop (kosong secara bawaan untuk diisi manual), dan TTD/stempel kepala madrasah bebas diubah kapan saja oleh Proktor.

### Keamanan, Hirarki Akses & UX Modern
- **Hirarki Akses 3 Tingkat + Akses 2 Arah**:
  1. **Level 1 — Operator / Proktor**: Akses penuh, dashboard statistik global, monitoring progres pengerjaan nilai per kelas & per guru, log aktivitas login, serta fitur **Masuk Sebagai Guru** (*impersonate*).
  2. **Level 2 — Wali Kelas & Guru**: Dashboard khusus kelas perwalian (progres nilai mapel, absensi, catatan, prestasi, biodata, dan cetak rapor kelasnya) ditambah tugas mengajar.
  3. **Level 3 — Guru Mapel / Pembina Ekskul**: Dashboard pribadi khusus kelas/mapel dan ekstrakurikuler yang diampu.
- **Penataan Cetak Rapor Custom & Live Preview**: Atur ukuran kertas (`A4` / `F4` / `Letter`), orientasi, margin, ukuran font, kop 2 logo, urutan seksi rapor, QR verifikasi SVG offline, serta opsi cetak lengkap (*Semua Rapor*, *Semua Nilai*, *Sampul*, *Identitas*, *Rekap*, *Lampiran*, *Legger PDF*, dan *Legger Excel*).
- **Mode Terang & Mode Malam (Dark Mode)** + animasi navigasi minimalis + **Pencarian Instan** di setiap tabel & **Global Quick Search (`Ctrl+K`)**.
- **Backup & Restore ZIP**: Ekspor penuh database MySQL beserta folder `uploads` dalam satu arsip `.zip` terverifikasi checksum **SHA-256**.

---

## Tampilan Aplikasi

### 1. Halaman Login Minimalis (Pilih Tahun Ajaran & Semester)
Pemilihan Tahun Ajaran dan Semester langsung tersedia di halaman login, dilengkapi tombol tampilkan password serta pengalih Mode Terang/Malam.
![Halaman Login MadraPTS](docs/screenshots/login.jpg)

### 2. Dashboard Operator Utama (Mode Malam)
Menampilkan statistik global siswa, guru, rombel, ekstrakurikuler, progres pengumpulan nilai per kelas, progres pengerjaan nilai per guru pengampu, serta log aktivitas login terakhir.
![Dashboard Operator Mode Malam](docs/screenshots/dashboard-operator-dark.png)

### 3. Dashboard Wali Kelas & Guru + Mode Akses 2 Arah (Mode Terang)
Tampilan terpisah untuk Level 2 (Wali Kelas & Guru) lengkap dengan banner **Mode Akses 2 Arah** ketika Proktor masuk meninjau akun guru.
![Dashboard Wali Kelas dan Guru](docs/screenshots/dashboard-guru-walas.png)

### 4. Profil Madrasah, 2 Slot Logo Kop & Kunci Jenjang Permanen
Pengaturan identitas madrasah mandiri tanpa sinkronisasi pusat, 2 slot logo kop yang kosong secara bawaan agar diisi manual oleh Proktor, serta indikator jenjang terkunci permanen.
![Profil Madrasah dan Logo Kop](docs/screenshots/profil-madrasah.png)

### 5. Pengaturan KKM / KKTP & Batas Predikat
Pengaturan nilai KKM/KKTP beserta ambang batas predikat `A`, `B`, dan `C` untuk setiap mata pelajaran per tingkat.
![Pengaturan KKM dan KKTP](docs/screenshots/pengaturan-kkm.png)

### 6. Penataan Cetak Rapor Custom & Live Preview
Atur judul rapor, kertas, margin, tipografi, kop, urutan seksi, dan tanda tangan dengan pratinjau langsung berkertas putih tinta hitam yang 100% bersih saat dicetak.
![Pengaturan Penataan dan Live Preview Cetak Rapor PTS](docs/screenshots/penataan-cetak-rapor.png)

### 7. Backup & Restore Database (Mode Malam vs Mode Terang)
Pengelolaan arsip backup `.zip` penuh (MySQL + file upload) dengan verifikasi integritas SHA-256 — mendukung Mode Malam maupun Mode Terang secara mulus.

| Mode Malam (Dark Mode) | Mode Terang (Light Mode) |
| :---: | :---: |
| ![Backup dan Restore Mode Malam](docs/screenshots/backup-restore-dark.png) | ![Backup dan Restore Mode Terang](docs/screenshots/backup-restore-light.png) |

---

## Tech Stack

Disusun berdasarkan dependensi aktual pada [`composer.json`](composer.json) dan [`frontend/package.json`](frontend/package.json):

| Lapisan | Teknologi & Paket | Keterangan |
|---|---|---|
| **Backend** | **PHP >= 8.0** (Native MVC + REST API) | 100% open-source, tanpa ionCube, autentikasi session + `password_hash` bcrypt |
| **Database** | **MySQL 5.7+ / 8.x** atau **MariaDB 10.3+** | Akses aman via **PDO Prepared Statements** (36 tabel InnoDB UTF8MB4) |
| **Excel Engine** | **`phpoffice/phpspreadsheet` (`^1.30`)** | Import/export `.xlsx`/`.xls` dengan validasi format ketat (all-or-nothing) |
| **Frontend SPA** | **Vue.js (`^3.5.13`)** Composition API | SPA reaktif, animasi transisi halaman, dual-theme CSS variables, QR SVG offline |
| **Build Tool** | **Vite (`^6.1.0`)** + **`@vitejs/plugin-vue` (`^5.2.1`)** | Production bundle terkompresi otomatis ke `assets/app/` |
| **Web Server** | **Apache / LiteSpeed** (`.htaccess` `mod_rewrite`) | Kompatibel dengan root domain maupun subfolder di shared hosting |

---

## Panduan Instalasi

### A. Instalasi Lokal (Development / Pengujian)

#### Prasyarat
- **PHP >= 8.0** dengan ekstensi: `pdo_mysql`, `mbstring`, `zip`, `xml`, `fileinfo`, `gd`
- **MySQL / MariaDB** (bisa melalui Laragon, XAMPP, atau Docker)
- **Composer** (opsional — folder `vendor/` sudah tersedia untuk distribusi rilis)
- **Node.js >= 18** & **npm** (untuk memodifikasi dan mem-build ulang frontend Vue 3)

#### Langkah-langkah
1. **Clone Repositori**
   ```bash
   git clone https://github.com/BengkelAnime/MadraPTS.git
   cd MadraPTS
   ```

2. **Pasang Dependensi Backend PHP** *(jika belum ada folder `vendor/`)*
   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. **Build Frontend Vue 3** *(jika melakukan perubahan di folder `frontend/`)*
   ```bash
   cd frontend
   npm install
   npm run build
   cd ..
   ```
   Hasil build otomatis tersimpan di `assets/app/`.

4. **Siapkan Database MySQL Kosong**
   Buat 1 database kosong di phpMyAdmin / MySQL CLI (misalnya `madrapts_db`). Anda **tidak perlu** mengimpor `database/schema.sql` secara manual karena Setup Wizard akan melakukannya otomatis.

5. **Jalankan di Server Lokal**
   - **Laragon / XAMPP**: Arahkan DocumentRoot (atau salin folder proyek) ke `htdocs/madrapts` / `www/madrapts`, lalu buka `http://localhost/madrapts`.
   - **PHP Built-in Server** *(khusus pengujian cepat)*:
     ```bash
     php -S localhost:8080 index.php
     ```
     Lalu buka `http://localhost:8080` di browser.

6. **Selesaikan Setup Wizard 4 Langkah**
   Saat pertama kali dibuka, pop-up **Instalasi Awal** akan muncul otomatis untuk:
   1. Menguji & menyimpan koneksi database MySQL.
   2. Memilih **Jenjang Madrasah (`MI` / `MTs` / `MA`)** *(dikunci permanen setelah instalasi)* dan mengisi profil lembaga.
   3. Menentukan Tahun Ajaran, Semester, Nama Aplikasi, dan memuat data awal mapel/P5RA/ekskul sesuai jenjang.
   4. Membuat akun **Operator / Proktor Utama**.

### B. Instalasi di Shared Hosting (cPanel / DirectAdmin / hPanel)

Untuk panduan lengkap upload ke shared hosting menggunakan paket rilis ZIP (`MadraPTS-v1.0-BengkelAnime-Release.zip`) tanpa perlu akses SSH/Composer/Node.js, silakan baca dokumentasi khusus berikut:

👉 **[Panduan Instalasi Shared Hosting (`README_INSTALASI_HOSTING.md`)](README_INSTALASI_HOSTING.md)**

---

## Hak Cipta & Lisensi

**Copyright (C) 2027 BengkelAnime** ([https://github.com/BengkelAnime](https://github.com/BengkelAnime))

Proyek ini dilisensikan di bawah **GNU General Public License v3.0 (GNU GPLv3)**. Silakan lihat file [`LICENSE`](LICENSE) untuk naskah lisensi lengkap dan [`THIRD_PARTY_LICENSES.md`](THIRD_PARTY_LICENSES.md) untuk daftar pustaka pihak ketiga berlisensi MIT.

- **Gratis untuk Sekolah, Madrasah & Pendidikan**: Bebas digunakan, dipasang di server/hosting madrasah, dan dimodifikasi untuk kepentingan pendidikan.
- **Dilarang Dijual Ulang Secara Tertutup (*Closed-Source*)**: Setiap distribusi ulang atau karya turunan **wajib** tetap terbuka di bawah lisensi **GNU GPLv3** beserta kode sumbernya.
- **Dilarang Menghapus Kredit Pengembang**: Pemberitahuan hak cipta dan atribusi pembuat (`© 2027 BengkelAnime`) tidak diperkenankan dihapus dari kode sumber maupun antarmuka aplikasi.

---

## Tutorial & Dukungan

Punya pertanyaan, butuh panduan video instalasi, atau ingin melaporkan bug / mengusulkan fitur baru? Kunjungi kanal resmi **BengkelAnime**:

- **YouTube (Tutorial & Demo)**: [https://www.youtube.com/@bengkelnime](https://www.youtube.com/@bengkelnime)
- **GitHub (Kode Sumber & Issues)**: [https://github.com/BengkelAnime](https://github.com/BengkelAnime)
