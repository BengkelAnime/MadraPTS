<?php
declare(strict_types=1);

/**
 * Seed data lengkap per Jenjang Madrasah (MI, MTs, MA) untuk MadraPTS:
 * - Mata Pelajaran K13 & Kurikulum Merdeka per jenjang
 * - Target P5RA sesuai Fase (MI: A/B/C, MTs: D, MA: E/F)
 * - Ekstrakurikuler default per jenjang
 * Seluruh data 100% lokal & dapat diedit, ditambah, atau dihapus bebas oleh Operator.
 */
return function (string $jenjang): array {
    $j = strtoupper(trim($jenjang));

    // ===================== MI — MADRASAH IBTIDAIYAH (KELAS 1-6 / FASE A, B, C) =====================
    if ($j === 'MI') {
        return [
            'mapel' => [
                ['kode' => 'QH',   'nama' => 'Al-Qur\'an Hadis', 'nama_singkat' => 'QH', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 1, 'jenis_nilai' => 1, 'kkm_default' => 70],
                ['kode' => 'AA',   'nama' => 'Akidah Akhlak', 'nama_singkat' => 'AA', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 2, 'jenis_nilai' => 1, 'kkm_default' => 70],
                ['kode' => 'FQH',  'nama' => 'Fikih', 'nama_singkat' => 'FQH', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 3, 'jenis_nilai' => 1, 'kkm_default' => 70],
                ['kode' => 'SKI',  'nama' => 'Sejarah Kebudayaan Islam', 'nama_singkat' => 'SKI', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 4, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'BARB', 'nama' => 'Bahasa Arab', 'nama_singkat' => 'B.Arab', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 5, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila', 'nama_singkat' => 'PPKn', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 6, 'jenis_nilai' => 1, 'kkm_default' => 70],
                ['kode' => 'BIND', 'nama' => 'Bahasa Indonesia', 'nama_singkat' => 'B.Ind', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 7, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'MTK',  'nama' => 'Matematika', 'nama_singkat' => 'MTK', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 8, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'IPAS', 'nama' => 'Ilmu Pengetahuan Alam dan Sosial (IPAS)', 'nama_singkat' => 'IPAS', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 2, 'urutan' => 9, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'IPA',  'nama' => 'Ilmu Pengetahuan Alam', 'nama_singkat' => 'IPA', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 1, 'urutan' => 10, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'IPS',  'nama' => 'Ilmu Pengetahuan Sosial', 'nama_singkat' => 'IPS', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 1, 'urutan' => 11, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'BING', 'nama' => 'Bahasa Inggris', 'nama_singkat' => 'B.Ing', 'kelompok' => 'B', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 12, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'SBDP', 'nama' => 'Seni Budaya dan Prakarya', 'nama_singkat' => 'SBdP', 'kelompok' => 'B', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 13, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'PJOK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'nama_singkat' => 'PJOK', 'kelompok' => 'B', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 14, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'BDR',  'nama' => 'Bahasa Daerah', 'nama_singkat' => 'B.Daerah', 'kelompok' => 'MULOK', 'sub_kelompok' => 'Muatan Lokal', 'kurikulum_id' => 0, 'urutan' => 20, 'jenis_nilai' => 0, 'kkm_default' => 70],
                ['kode' => 'TAHF', 'nama' => 'Tahfidz / Baca Tulis Al-Qur\'an', 'nama_singkat' => 'BTQ', 'kelompok' => 'MULOK', 'sub_kelompok' => 'Muatan Lokal', 'kurikulum_id' => 0, 'urutan' => 21, 'jenis_nilai' => 0, 'kkm_default' => 70],
            ],
            'p5ra_target' => [
                ['dimensi' => 'Beriman, Bertakwa Kepada Tuhan Yang Maha Esa, dan Berakhlak Mulia', 'elemen' => 'Akhlak Beragama', 'subelemen' => 'Pelaksanaan Ritual Ibadah', 'fase' => 'A/B/C', 'nilai_ra' => 'Berkeadaban (Ta\'addub)', 'target_detail' => 'Membiasakan melaksanakan ibadah wajib dan sunnah sesuai tuntunan agama dengan tertib dan penuh kesadaran.'],
                ['dimensi' => 'Berkebinekaan Global', 'elemen' => 'Mengenal dan Menghargai Budaya', 'subelemen' => 'Mendalami Budaya dan Identitas', 'fase' => 'A/B/C', 'nilai_ra' => 'Toleransi (Tasamuh)', 'target_detail' => 'Mengenal dan menghargai keberagaman kebiasaan, budaya, dan teman di lingkungan madrasah dan masyarakat.'],
                ['dimensi' => 'Bergotong Royong', 'elemen' => 'Kolaborasi', 'subelemen' => 'Kerja Sama', 'fase' => 'A/B/C', 'nilai_ra' => 'Musyawarah (Syura)', 'target_detail' => 'Menampilkan tindakan yang sesuai dengan harapan dan tujuan kelompok saat bekerja bersama teman.'],
                ['dimensi' => 'Mandiri', 'elemen' => 'Regulasi Diri', 'subelemen' => 'Percaya Diri dan Tangguh', 'fase' => 'A/B/C', 'nilai_ra' => 'Keteladanan (Qudwah)', 'target_detail' => 'Mengerjakan tugas belajar dan menjaga kebersihan diri serta lingkungan secara mandiri.'],
                ['dimensi' => 'Kreatif', 'elemen' => 'Menghasilkan Karya Orisinal', 'subelemen' => 'Mengeksplorasi Gagasan', 'fase' => 'A/B/C', 'nilai_ra' => 'Dinamis dan Inovatif (Tathawwur wa Ibtikar)', 'target_detail' => 'Mengeksplorasi dan mengekspresikan pikiran dalam bentuk karya sederhana yang bermanfaat.'],
            ],
            'ekstrakurikuler' => ['Pramuka', 'Tahfidz Al-Qur\'an', 'Kaligrafi', 'Drumband', 'Hadroh / Banjari', 'Olahraga / Futsal', 'Seni Tari'],
        ];
    }

    // ===================== MTs — MADRASAH TSANAWIYAH (KELAS 7-9 / FASE D) =====================
    if ($j === 'MTS') {
        return [
            'mapel' => [
                ['kode' => 'QH',   'nama' => 'Al-Qur\'an Hadis', 'nama_singkat' => 'QH', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 1, 'jenis_nilai' => 1, 'kkm_default' => 75],
                ['kode' => 'AA',   'nama' => 'Akidah Akhlak', 'nama_singkat' => 'AA', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 2, 'jenis_nilai' => 1, 'kkm_default' => 75],
                ['kode' => 'FQH',  'nama' => 'Fikih', 'nama_singkat' => 'FQH', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 3, 'jenis_nilai' => 1, 'kkm_default' => 75],
                ['kode' => 'SKI',  'nama' => 'Sejarah Kebudayaan Islam', 'nama_singkat' => 'SKI', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 4, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'BARB', 'nama' => 'Bahasa Arab', 'nama_singkat' => 'B.Arab', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 5, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila', 'nama_singkat' => 'PPKn', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 6, 'jenis_nilai' => 1, 'kkm_default' => 75],
                ['kode' => 'BIND', 'nama' => 'Bahasa Indonesia', 'nama_singkat' => 'B.Ind', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 7, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'MTK',  'nama' => 'Matematika', 'nama_singkat' => 'MTK', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 8, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'IPA',  'nama' => 'Ilmu Pengetahuan Alam', 'nama_singkat' => 'IPA', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 9, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'IPS',  'nama' => 'Ilmu Pengetahuan Sosial', 'nama_singkat' => 'IPS', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 10, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'BING', 'nama' => 'Bahasa Inggris', 'nama_singkat' => 'B.Ing', 'kelompok' => 'A', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 11, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'SB',   'nama' => 'Seni Budaya', 'nama_singkat' => 'SBK', 'kelompok' => 'B', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 12, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'PJOK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'nama_singkat' => 'PJOK', 'kelompok' => 'B', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 13, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'PKRY', 'nama' => 'Prakarya', 'nama_singkat' => 'Prakarya', 'kelompok' => 'B', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 0, 'urutan' => 14, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'INF',  'nama' => 'Informatika', 'nama_singkat' => 'INF', 'kelompok' => 'B', 'sub_kelompok' => 'Umum', 'kurikulum_id' => 2, 'urutan' => 15, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'BDR',  'nama' => 'Bahasa Daerah', 'nama_singkat' => 'B.Daerah', 'kelompok' => 'MULOK', 'sub_kelompok' => 'Muatan Lokal', 'kurikulum_id' => 0, 'urutan' => 20, 'jenis_nilai' => 0, 'kkm_default' => 75],
                ['kode' => 'TAHF', 'nama' => 'Tahfidz Al-Qur\'an', 'nama_singkat' => 'Tahfidz', 'kelompok' => 'MULOK', 'sub_kelompok' => 'Muatan Lokal', 'kurikulum_id' => 0, 'urutan' => 21, 'jenis_nilai' => 0, 'kkm_default' => 75],
            ],
            'p5ra_target' => [
                ['dimensi' => 'Beriman, Bertakwa Kepada Tuhan Yang Maha Esa, dan Berakhlak Mulia', 'elemen' => 'Akhlak Beragama', 'subelemen' => 'Pelaksanaan Ritual Ibadah', 'fase' => 'D', 'nilai_ra' => 'Berkeadaban (Ta\'addub)', 'target_detail' => 'Melaksanakan ibadah secara rutin dan mandiri sesuai dengan tuntunan agama serta berpartisipasi aktif dalam kegiatan keagamaan.'],
                ['dimensi' => 'Berkebinekaan Global', 'elemen' => 'Mengenal dan Menghargai Budaya', 'subelemen' => 'Menumbuhkan Rasa Menghormati', 'fase' => 'D', 'nilai_ra' => 'Toleransi (Tasamuh)', 'target_detail' => 'Memahami pentingnya melestarikan tradisi dan budaya serta menghormati perbedaan di lingkungan masyarakat.'],
                ['dimensi' => 'Bergotong Royong', 'elemen' => 'Kolaborasi', 'subelemen' => 'Kerja Sama', 'fase' => 'D', 'nilai_ra' => 'Musyawarah (Syura)', 'target_detail' => 'Menyelaraskan tindakan sendiri dengan tindakan orang lain untuk melaksanakan kegiatan dan mencapai tujuan kelompok.'],
                ['dimensi' => 'Mandiri', 'elemen' => 'Regulasi Diri', 'subelemen' => 'Menunjukkan Inisiatif', 'fase' => 'D', 'nilai_ra' => 'Keteladanan (Qudwah)', 'target_detail' => 'Mengkritisi efektivitas dirinya dalam bekerja secara mandiri dengan mengidentifikasi hal-hal yang menunjang maupun menghambat.'],
                ['dimensi' => 'Bernalar Kritis', 'elemen' => 'Memperoleh dan Memproses Informasi', 'subelemen' => 'Mengidentifikasi & Mengolah Informasi', 'fase' => 'D', 'nilai_ra' => 'Lurus dan Tegas (I\'tidal)', 'target_detail' => 'Mengidentifikasi, mengklarifikasi, dan menganalisis informasi yang relevan serta memprioritaskan gagasan tertentu.'],
                ['dimensi' => 'Kreatif', 'elemen' => 'Menghasilkan Karya Orisinal', 'subelemen' => 'Menghasilkan Karya & Tindakan', 'fase' => 'D', 'nilai_ra' => 'Dinamis dan Inovatif (Tathawwur wa Ibtikar)', 'target_detail' => 'Mengeksplorasi dan mengekspresikan pikiran dalam bentuk karya yang memiliki nilai manfaat dan estetika.'],
            ],
            'ekstrakurikuler' => ['Pramuka', 'PMR', 'Paskibra', 'Tahfidz Al-Qur\'an', 'Banjari / Hadroh', 'Futsal / Olahraga', 'KIR / Sains Club', 'Kaligrafi'],
        ];
    }

    // ===================== MA — MADRASAH ALIYAH (KELAS 10-12 / FASE E, F) =====================
    $maSeed = require __DIR__ . '/seed_ma.php';
    return [
        'mapel' => $maSeed['mapel_ma'],
        'p5ra_target' => $maSeed['p5ra_target'],
        'ekstrakurikuler' => $maSeed['ekstrakurikuler_ma'],
    ];
};
