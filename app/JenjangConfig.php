<?php
declare(strict_types=1);

namespace App;

/**
 * Konfigurasi Jenjang Madrasah (MI, MTs, MA) untuk MadraPTS.
 * Jenjang dipilih SEKALI pada Setup Wizard Instalasi Awal dan DIKUNCI PERMANEN
 * di storage/config/config.php & tabel lembaga agar struktur tingkat, fase,
 * mapel, dan validasi data tidak rusak setelah aplikasi berjalan.
 */
class JenjangConfig
{
    public const VALID_JENJANG = ['MI', 'MTs', 'MA'];

    private static ?string $cachedJenjang = null;

    public static function normalize(string $raw): ?string
    {
        return match (strtoupper(trim($raw))) {
            'MI', '2', 'MADRASAH IBTIDAIYAH' => 'MI',
            'MTS', '3', 'MADRASAH TSANAWIYAH' => 'MTs',
            'MA', '4', 'MADRASAH ALIYAH' => 'MA',
            default => null,
        };
    }

    public static function resetCache(): void
    {
        self::$cachedJenjang = null;
    }

    /**
     * Ambil jenjang aktif yang terkunci (prioritas: config.php -> lembaga.jenjang -> default MA).
     */
    public static function current(): string
    {
        if (self::$cachedJenjang !== null) {
            return self::$cachedJenjang;
        }
        $cfg = Bootstrap::config();
        if (!empty($cfg['jenjang'])) {
            $norm = self::normalize((string)$cfg['jenjang']);
            if ($norm !== null) {
                self::$cachedJenjang = $norm;
                return $norm;
            }
        }
        if (Bootstrap::isInstalled()) {
            try {
                $dbVal = (string)(Database::fetchValue('SELECT jenjang FROM lembaga LIMIT 1') ?: 'MA');
                $norm = self::normalize($dbVal) ?? 'MA';
                self::$cachedJenjang = $norm;
                return $norm;
            } catch (\Throwable) {
                // fallback
            }
        }
        return 'MA';
    }

    public static function meta(?string $jenjang = null): array
    {
        $j = $jenjang ? (self::normalize($jenjang) ?? 'MA') : self::current();
        return match ($j) {
            'MI' => [
                'kode' => 'MI',
                'jenjang_id' => 2,
                'nama_lengkap' => 'Madrasah Ibtidaiyah',
                'nama_singkat' => '(MI)',
                'label' => 'MI — Madrasah Ibtidaiyah (Kelas I–VI)',
                'has_jurusan' => false,
                'show_kelompok_header' => false, // Header Kelompok Umum/Pilihan hanya untuk MA (jenjang_id == 4)
                'tingkat_lulus' => 6,
                'tingkat_default' => 1,
                'sekolah_asal_label' => 'RA / TK Asal',
                'tingkat_list' => [
                    ['value' => 1, 'roman' => 'I',   'label' => 'Kelas 1 (I / Fase A)',   'fase' => 'A'],
                    ['value' => 2, 'roman' => 'II',  'label' => 'Kelas 2 (II / Fase A)',  'fase' => 'A'],
                    ['value' => 3, 'roman' => 'III', 'label' => 'Kelas 3 (III / Fase B)', 'fase' => 'B'],
                    ['value' => 4, 'roman' => 'IV',  'label' => 'Kelas 4 (IV / Fase B)',  'fase' => 'B'],
                    ['value' => 5, 'roman' => 'V',   'label' => 'Kelas 5 (V / Fase C)',   'fase' => 'C'],
                    ['value' => 6, 'roman' => 'VI',  'label' => 'Kelas 6 (VI / Fase C)',  'fase' => 'C'],
                ],
                'fase_list' => ['A', 'B', 'C'],
                'jurusan_list' => [],
            ],
            'MTs' => [
                'kode' => 'MTs',
                'jenjang_id' => 3,
                'nama_lengkap' => 'Madrasah Tsanawiyah',
                'nama_singkat' => '(MTs)',
                'label' => 'MTs — Madrasah Tsanawiyah (Kelas VII–IX)',
                'has_jurusan' => false,
                'show_kelompok_header' => false,
                'tingkat_lulus' => 9,
                'tingkat_default' => 7,
                'sekolah_asal_label' => 'MI / SD Asal',
                'tingkat_list' => [
                    ['value' => 7, 'roman' => 'VII',  'label' => 'Kelas 7 (VII / Fase D)',  'fase' => 'D'],
                    ['value' => 8, 'roman' => 'VIII', 'label' => 'Kelas 8 (VIII / Fase D)', 'fase' => 'D'],
                    ['value' => 9, 'roman' => 'IX',   'label' => 'Kelas 9 (IX / Fase D)',   'fase' => 'D'],
                ],
                'fase_list' => ['D'],
                'jurusan_list' => [],
            ],
            default => [
                'kode' => 'MA',
                'jenjang_id' => 4,
                'nama_lengkap' => 'Madrasah Aliyah',
                'nama_singkat' => '(MA)',
                'label' => 'MA — Madrasah Aliyah (Kelas X–XII)',
                'has_jurusan' => true,
                'show_kelompok_header' => true,
                'tingkat_lulus' => 12,
                'tingkat_default' => 10,
                'sekolah_asal_label' => 'MTs / SMP Asal',
                'tingkat_list' => [
                    ['value' => 10, 'roman' => 'X',   'label' => 'Kelas 10 (X / Fase E)',   'fase' => 'E'],
                    ['value' => 11, 'roman' => 'XI',  'label' => 'Kelas 11 (XI / Fase F)',  'fase' => 'F'],
                    ['value' => 12, 'roman' => 'XII', 'label' => 'Kelas 12 (XII / Fase F)', 'fase' => 'F'],
                ],
                'fase_list' => ['E', 'F'],
                'jurusan_list' => ['Umum', 'IPA / MIPA', 'IPS', 'Bahasa', 'Keagamaan'],
            ],
        };
    }

    public static function validTingkatValues(?string $jenjang = null): array
    {
        return array_map(fn($t) => (int)$t['value'], self::meta($jenjang)['tingkat_list']);
    }

    public static function faseForTingkat(int $tingkat, ?string $jenjang = null): string
    {
        foreach (self::meta($jenjang)['tingkat_list'] as $t) {
            if ((int)$t['value'] === $tingkat) {
                return (string)$t['fase'];
            }
        }
        return match (true) {
            $tingkat <= 2 => 'A',
            $tingkat <= 4 => 'B',
            $tingkat <= 6 => 'C',
            $tingkat <= 9 => 'D',
            $tingkat === 10 => 'E',
            default => 'F',
        };
    }

    public static function normalizeTingkatInput(string $val, ?string $jenjang = null): ?string
    {
        $m = self::meta($jenjang);
        $v = strtoupper(trim($val));
        if ($v === '' || $v === '-') {
            return (string)$m['tingkat_default'];
        }
        $vClean = preg_replace('/^KELAS\s+/', '', $v);
        foreach ($m['tingkat_list'] as $t) {
            if ($vClean === (string)$t['value'] || $vClean === strtoupper($t['roman'])) {
                return (string)$t['value'];
            }
        }
        return null;
    }

    public static function allOptions(): array
    {
        return [
            self::meta('MI'),
            self::meta('MTs'),
            self::meta('MA'),
        ];
    }
}
