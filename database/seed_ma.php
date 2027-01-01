<?php
declare(strict_types=1);

/**
 * Seed default data Madrasah Aliyah (MA) — Kurikulum 2013 & Kurikulum Merdeka,
 * Master Target P5RA Fase E/F, dan Master Ekstrakurikuler.
 * Seluruh data ini dapat diedit, ditambah, atau dihapus bebas oleh Operator.
 */
return [
    'mapel_ma' => [
        // PAI (Berlaku K13 & Kurikulum Merdeka — kurikulum_id = 0)
        ['kode' => 'QH',  'nama' => 'Al-Qur\'an Hadis', 'nama_singkat' => 'QH', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 1, 'jenis_nilai' => 1, 'kkm_default' => 75],
        ['kode' => 'AA',  'nama' => 'Akidah Akhlak', 'nama_singkat' => 'AA', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 2, 'jenis_nilai' => 1, 'kkm_default' => 75],
        ['kode' => 'FQH', 'nama' => 'Fikih', 'nama_singkat' => 'FQH', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 3, 'jenis_nilai' => 1, 'kkm_default' => 75],
        ['kode' => 'SKI', 'nama' => 'Sejarah Kebudayaan Islam', 'nama_singkat' => 'SKI', 'kelompok' => 'A', 'sub_kelompok' => 'Pendidikan Agama Islam', 'kurikulum_id' => 0, 'urutan' => 4, 'jenis_nilai' => 0, 'kkm_default' => 75],

        // Kelompok A (Umum)
        ['kode' => 'PPKN', 'nama' => 'Pendidikan Pancasila dan Kewarganegaraan', 'nama_singkat' => 'PPKn', 'kelompok' => 'A', 'sub_kelompok' => 'Kelompok A (Umum)', 'kurikulum_id' => 0, 'urutan' => 5, 'jenis_nilai' => 1, 'kkm_default' => 75],
        ['kode' => 'BIND', 'nama' => 'Bahasa Indonesia', 'nama_singkat' => 'B.Ind', 'kelompok' => 'A', 'sub_kelompok' => 'Kelompok A (Umum)', 'kurikulum_id' => 0, 'urutan' => 6, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'BARB', 'nama' => 'Bahasa Arab', 'nama_singkat' => 'B.Arab', 'kelompok' => 'A', 'sub_kelompok' => 'Kelompok A (Umum)', 'kurikulum_id' => 0, 'urutan' => 7, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'MTK',  'nama' => 'Matematika', 'nama_singkat' => 'MTK', 'kelompok' => 'A', 'sub_kelompok' => 'Kelompok A (Umum)', 'kurikulum_id' => 0, 'urutan' => 8, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'SEJI', 'nama' => 'Sejarah Indonesia', 'nama_singkat' => 'Sej.Ind', 'kelompok' => 'A', 'sub_kelompok' => 'Kelompok A (Umum)', 'kurikulum_id' => 0, 'urutan' => 9, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'BING', 'nama' => 'Bahasa Inggris', 'nama_singkat' => 'B.Ing', 'kelompok' => 'A', 'sub_kelompok' => 'Kelompok A (Umum)', 'kurikulum_id' => 0, 'urutan' => 10, 'jenis_nilai' => 0, 'kkm_default' => 75],

        // Kelompok B (Umum)
        ['kode' => 'SB',   'nama' => 'Seni Budaya', 'nama_singkat' => 'SBK', 'kelompok' => 'B', 'sub_kelompok' => 'Kelompok B (Umum)', 'kurikulum_id' => 0, 'urutan' => 11, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'PJOK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'nama_singkat' => 'PJOK', 'kelompok' => 'B', 'sub_kelompok' => 'Kelompok B (Umum)', 'kurikulum_id' => 0, 'urutan' => 12, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'PKWU', 'nama' => 'Prakarya dan Kewirausahaan', 'nama_singkat' => 'PKWU', 'kelompok' => 'B', 'sub_kelompok' => 'Kelompok B (Umum)', 'kurikulum_id' => 0, 'urutan' => 13, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'INF',  'nama' => 'Informatika', 'nama_singkat' => 'INF', 'kelompok' => 'B', 'sub_kelompok' => 'Kelompok B (Umum)', 'kurikulum_id' => 2, 'urutan' => 14, 'jenis_nilai' => 0, 'kkm_default' => 75],

        // Kelompok C Peminatan / Pilihan MA (IPA, IPS, Bahasa, Keagamaan)
        ['kode' => 'MTKP', 'nama' => 'Matematika Peminatan / Tingkat Lanjut', 'nama_singkat' => 'MTK-P', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan MIPA', 'kurikulum_id' => 0, 'urutan' => 20, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'BIO',  'nama' => 'Biologi', 'nama_singkat' => 'BIO', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan MIPA', 'kurikulum_id' => 0, 'urutan' => 21, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'FIS',  'nama' => 'Fisika', 'nama_singkat' => 'FIS', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan MIPA', 'kurikulum_id' => 0, 'urutan' => 22, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'KIM',  'nama' => 'Kimia', 'nama_singkat' => 'KIM', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan MIPA', 'kurikulum_id' => 0, 'urutan' => 23, 'jenis_nilai' => 0, 'kkm_default' => 75],

        ['kode' => 'GEO',  'nama' => 'Geografi', 'nama_singkat' => 'GEO', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan IPS', 'kurikulum_id' => 0, 'urutan' => 24, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'SEJ',  'nama' => 'Sejarah', 'nama_singkat' => 'SEJ', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan IPS', 'kurikulum_id' => 0, 'urutan' => 25, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'SOS',  'nama' => 'Sosiologi', 'nama_singkat' => 'SOS', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan IPS', 'kurikulum_id' => 0, 'urutan' => 26, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'EKO',  'nama' => 'Ekonomi', 'nama_singkat' => 'EKO', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan / Pilihan IPS', 'kurikulum_id' => 0, 'urutan' => 27, 'jenis_nilai' => 0, 'kkm_default' => 75],

        ['kode' => 'TAF',  'nama' => 'Ilmu Tafsir', 'nama_singkat' => 'Tafsir', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan Keagamaan', 'kurikulum_id' => 0, 'urutan' => 28, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'HAD',  'nama' => 'Ilmu Hadis', 'nama_singkat' => 'Hadis', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan Keagamaan', 'kurikulum_id' => 0, 'urutan' => 29, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'USH',  'nama' => 'Ushul Fikih', 'nama_singkat' => 'Ushul', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan Keagamaan', 'kurikulum_id' => 0, 'urutan' => 30, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'KLM',  'nama' => 'Ilmu Kalam', 'nama_singkat' => 'Kalam', 'kelompok' => 'C', 'sub_kelompok' => 'Peminatan Keagamaan', 'kurikulum_id' => 0, 'urutan' => 31, 'jenis_nilai' => 0, 'kkm_default' => 75],

        // Muatan Lokal
        ['kode' => 'TAHF', 'nama' => 'Tahfidz Al-Qur\'an', 'nama_singkat' => 'Tahfidz', 'kelompok' => 'MULOK', 'sub_kelompok' => 'Muatan Lokal', 'kurikulum_id' => 0, 'urutan' => 40, 'jenis_nilai' => 0, 'kkm_default' => 75],
        ['kode' => 'BDR',  'nama' => 'Bahasa Daerah', 'nama_singkat' => 'B.Daerah', 'kelompok' => 'MULOK', 'sub_kelompok' => 'Muatan Lokal', 'kurikulum_id' => 0, 'urutan' => 41, 'jenis_nilai' => 0, 'kkm_default' => 75],
    ],

    'p5ra_target' => [
        [
            'dimensi' => 'Beriman, Bertakwa Kepada Tuhan Yang Maha Esa, dan Berakhlak Mulia',
            'elemen' => 'Akhlak Beragama',
            'subelemen' => 'Pelaksanaan Ritual Ibadah',
            'fase' => 'E/F',
            'nilai_ra' => 'Berkeadaban (Ta\'addub)',
            'target_detail' => 'Melaksanakan ibadah secara rutin dan mandiri serta menyadari arti penting ibadah tersebut dan berpartisipasi aktif pada kegiatan keagamaan atau kepercayaan.',
        ],
        [
            'dimensi' => 'Beriman, Bertakwa Kepada Tuhan Yang Maha Esa, dan Berakhlak Mulia',
            'elemen' => 'Akhlak kepada Alam',
            'subelemen' => 'Menjaga Lingkungan Alam Sekitar',
            'fase' => 'E/F',
            'nilai_ra' => 'Keteladanan (Qudwah)',
            'target_detail' => 'Mewujudkan rasa syukur dengan membangun kesadaran peduli lingkungan alam dengan menciptakan dan mengimplementasikan solusi dari permasalahan lingkungan yang ada.',
        ],
        [
            'dimensi' => 'Berkebinekaan Global',
            'elemen' => 'Mengenal dan Menghargai Budaya',
            'subelemen' => 'Mendalami Budaya dan Identitas Budaya',
            'fase' => 'E/F',
            'nilai_ra' => 'Toleransi (Tasamuh)',
            'target_detail' => 'Menganalisis pengaruh keanggotaan kelompok lokal, regional, nasional, dan global terhadap pembentukan identitas, termasuk identitas dirinya.',
        ],
        [
            'dimensi' => 'Bergotong Royong',
            'elemen' => 'Kolaborasi',
            'subelemen' => 'Kerja Sama',
            'fase' => 'E/F',
            'nilai_ra' => 'Musyawarah (Syura)',
            'target_detail' => 'Membangun tim dan mengelola kerjasama untuk mencapai tujuan bersama sesuai dengan target yang sudah ditentukan.',
        ],
        [
            'dimensi' => 'Mandiri',
            'elemen' => 'Regulasi Diri',
            'subelemen' => 'Menunjukkan Inisiatif dan Bekerja Secara Mandiri',
            'fase' => 'E/F',
            'nilai_ra' => 'Dinamis dan Inovatif (Tathawwur wa Ibtikar)',
            'target_detail' => 'Menentukan prioritas pribadi, berinisiatif mencari dan mengembangkan pengetahuan dan keterampilan yang spesifik sesuai tujuan di masa depan.',
        ],
        [
            'dimensi' => 'Bernalar Kritis',
            'elemen' => 'Memperoleh dan Memproses Informasi dan Gagasan',
            'subelemen' => 'Mengidentifikasi, Mengklarifikasi, dan Mengolah Informasi',
            'fase' => 'E/F',
            'nilai_ra' => 'Lurus dan Tegas (I\'tidal)',
            'target_detail' => 'Secara kritis mengklarifikasi serta menganalisis gagasan dan informasi yang kompleks dan abstrak dari berbagai sumber.',
        ],
        [
            'dimensi' => 'Kreatif',
            'elemen' => 'Menghasilkan Karya dan Tindakan yang Orisinal',
            'subelemen' => 'Menghasilkan Karya Orisinal',
            'fase' => 'E/F',
            'nilai_ra' => 'Dinamis dan Inovatif (Tathawwur wa Ibtikar)',
            'target_detail' => 'Mengeksplorasi dan mengekspresikan pikiran dan/atau perasaannya dalam bentuk karya dan/atau tindakan serta mengevaluasinya dan mempertimbangkan dampaknya bagi masyarakat.',
        ],
    ],

    'ekstrakurikuler_ma' => [
        'Pramuka',
        'Palang Merah Remaja (PMR)',
        'Paskibra',
        'Rohis / Keagamaan',
        'Tahfidz Al-Qur\'an',
        'Karya Ilmiah Remaja (KIR)',
        'Olahraga / Futsal',
        'Seni Hadroh / Kaligrafi',
    ],
];
