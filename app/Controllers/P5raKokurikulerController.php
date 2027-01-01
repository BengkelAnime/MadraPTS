<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Bootstrap;
use App\Database;
use App\JenjangConfig;

class P5raKokurikulerController
{
    // ===================== MASTER TARGET P5RA (100% CUSTOM CRUD) =====================
    public static function listTargets(): void
    {
        Auth::requireAuth();
        Bootstrap::jsonOk(Database::fetchAll('SELECT * FROM p5ra_target ORDER BY dimensi ASC, id ASC'));
    }

    public static function saveTarget(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $dimensi = trim((string)($in['dimensi'] ?? ''));
        $elemen = trim((string)($in['elemen'] ?? ''));
        $subelemen = trim((string)($in['subelemen'] ?? ''));
        $defaultFase = implode('/', JenjangConfig::meta()['fase_list']);
        $fase = trim((string)($in['fase'] ?? $defaultFase));
        $nilaiRa = trim((string)($in['nilai_ra'] ?? ''));
        $detail = trim((string)($in['target_detail'] ?? ''));

        if ($dimensi === '' || $detail === '') {
            Bootstrap::jsonErr('Dimensi dan Target Capaian wajib diisi.', 422);
        }

        if ($id > 0) {
            Database::execute(
                'UPDATE p5ra_target SET dimensi=?, elemen=?, subelemen=?, fase=?, nilai_ra=?, target_detail=? WHERE id=?',
                [$dimensi, $elemen, $subelemen, $fase, $nilaiRa, $detail, $id]
            );
            Bootstrap::jsonOk(['id' => $id], 'Target P5RA diperbarui.');
        }
        $newId = Database::insert(
            'INSERT INTO p5ra_target (dimensi, elemen, subelemen, fase, nilai_ra, target_detail) VALUES (?,?,?,?,?,?)',
            [$dimensi, $elemen, $subelemen, $fase, $nilaiRa, $detail]
        );
        Bootstrap::jsonOk(['id' => $newId], 'Target P5RA ditambahkan.');
    }

    public static function deleteTarget(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM p5ra_target WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Target P5RA dihapus.');
    }

    // ===================== PEMBINA / KOORDINATOR P5RA =====================
    public static function listPembina(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $rows = Database::fetchAll(
            'SELECT p.*, k.nama AS kelas_nama, k.tingkat, g.nama AS guru_nama,
                    (SELECT COUNT(*) FROM p5ra_proyek pr WHERE pr.pembina_id = p.id) AS jumlah_proyek
             FROM p5ra_pembina p
             JOIN kelas k ON k.id = p.kelas_id
             JOIN guru g ON g.id = p.guru_id
             WHERE p.semester_id = ?
             ORDER BY k.tingkat ASC, k.nama ASC',
            [$sem['id']]
        );
        Bootstrap::jsonOk($rows);
    }

    public static function savePembina(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $kelasId = (int)($in['kelas_id'] ?? 0);
        $guruId = (int)($in['guru_id'] ?? 0);
        if ($kelasId <= 0 || $guruId <= 0) Bootstrap::jsonErr('Kelas dan Guru Pembina wajib dipilih.', 422);

        Database::execute(
            'INSERT IGNORE INTO p5ra_pembina (kelas_id, guru_id, semester_id, kirim) VALUES (?,?,?,0)',
            [$kelasId, $guruId, $sem['id']]
        );
        Bootstrap::jsonOk(null, 'Koordinator/Pembina P5RA berhasil ditetapkan.');
    }

    public static function deletePembina(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM p5ra_pembina WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Pembina P5RA dihapus.');
    }

    public static function p5raWorkspace(): void
    {
        Auth::requireAuth();
        $pembinaId = (int)($_GET['pembina_id'] ?? 0);
        $pembina = Database::fetchOne(
            'SELECT p.*, k.nama AS kelas_nama, k.tingkat, g.nama AS guru_nama
             FROM p5ra_pembina p
             JOIN kelas k ON k.id = p.kelas_id
             JOIN guru g ON g.id = p.guru_id
             WHERE p.id = ?',
            [$pembinaId]
        );
        if (!$pembina) Bootstrap::jsonErr('Data pembina P5RA tidak ditemukan.', 404);

        $proyeks = Database::fetchAll('SELECT * FROM p5ra_proyek WHERE pembina_id = ? ORDER BY id ASC', [$pembinaId]);
        foreach ($proyeks as &$pr) {
            $pr['targets'] = Database::fetchAll(
                'SELECT t.* FROM p5ra_proyek_target pt JOIN p5ra_target t ON t.id = pt.target_id WHERE pt.proyek_id = ?',
                [$pr['id']]
            );
            $scoresRaw = Database::fetchAll('SELECT * FROM p5ra_nilai WHERE proyek_id = ?', [$pr['id']]);
            $pr['scores'] = $scoresRaw;
        }
        unset($pr);

        $siswas = Database::fetchAll(
            'SELECT s.id, s.nis_lokal, s.nisn, s.nama, s.jk FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id WHERE ks.kelas_id = ? AND s.status = "aktif" ORDER BY s.nama ASC',
            [$pembina['kelas_id']]
        );
        $allTargets = Database::fetchAll('SELECT * FROM p5ra_target ORDER BY dimensi ASC, id ASC');

        Bootstrap::jsonOk([
            'pembina' => $pembina,
            'proyeks' => $proyeks,
            'siswas' => $siswas,
            'all_targets' => $allTargets,
        ]);
    }

    public static function saveProyek(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $pembinaId = (int)($in['pembina_id'] ?? 0);
        $tema = trim((string)($in['tema'] ?? ''));
        $judul = trim((string)($in['judul'] ?? ''));
        $deskripsi = trim((string)($in['deskripsi'] ?? ''));
        $targetIds = $in['target_ids'] ?? [];

        if ($pembinaId <= 0 || $judul === '') Bootstrap::jsonErr('Judul proyek P5RA wajib diisi.', 422);

        Database::begin();
        try {
            if ($id > 0) {
                Database::execute('UPDATE p5ra_proyek SET tema=?, judul=?, deskripsi=? WHERE id=?', [$tema, $judul, $deskripsi, $id]);
                $proyekId = $id;
            } else {
                $proyekId = Database::insert('INSERT INTO p5ra_proyek (pembina_id, tema, judul, deskripsi) VALUES (?,?,?,?)', [$pembinaId, $tema, $judul, $deskripsi]);
            }
            if (is_array($targetIds)) {
                Database::execute('DELETE FROM p5ra_proyek_target WHERE proyek_id = ?', [$proyekId]);
                foreach ($targetIds as $tid) {
                    Database::execute('INSERT IGNORE INTO p5ra_proyek_target (proyek_id, target_id) VALUES (?,?)', [$proyekId, (int)$tid]);
                }
            }
            Database::commit();
            Bootstrap::jsonOk(['id' => $proyekId], 'Proyek P5RA disimpan.');
        } catch (\Throwable $e) {
            Database::rollback();
            Bootstrap::jsonErr('Gagal menyimpan proyek P5RA: ' . $e->getMessage(), 500);
        }
    }

    public static function deleteProyek(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM p5ra_proyek WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Proyek P5RA dihapus.');
    }

    public static function saveNilaiP5ra(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $proyekId = (int)($in['proyek_id'] ?? 0);
        $items = $in['items'] ?? [];
        if ($proyekId <= 0) Bootstrap::jsonErr('Proyek tidak valid.', 422);

        $stmt = Database::pdo()->prepare(
            'INSERT INTO p5ra_nilai (proyek_id, target_id, siswa_id, nilai, catatan)
             VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai), catatan=VALUES(catatan)'
        );
        foreach ($items as $it) {
            $tid = (int)($it['target_id'] ?? 0);
            $sid = (int)($it['siswa_id'] ?? 0);
            $val = in_array($it['nilai'] ?? 'BSH', ['BB', 'MB', 'BSH', 'SB'], true) ? $it['nilai'] : 'BSH';
            if ($tid > 0 && $sid > 0) {
                $stmt->execute([$proyekId, $tid, $sid, $val, trim((string)($it['catatan'] ?? ''))]);
            }
        }
        Bootstrap::jsonOk(null, 'Penilaian P5RA berhasil disimpan.');
    }

    public static function toggleKirimP5ra(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $pembinaId = (int)($in['pembina_id'] ?? 0);
        $kirim = !empty($in['kirim']) ? 1 : 0;
        Database::execute('UPDATE p5ra_pembina SET kirim = ? WHERE id = ?', [$kirim, $pembinaId]);
        Bootstrap::jsonOk(null, $kirim ? 'Nilai P5RA dikirim.' : 'Pengiriman P5RA dibatalkan.');
    }

    // ===================== KOKURIKULER =====================
    public static function listKoordinator(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $rows = Database::fetchAll(
            'SELECT c.*, k.nama AS kelas_nama, k.tingkat, g.nama AS guru_nama,
                    (SELECT COUNT(*) FROM kokurikuler_kegiatan kg WHERE kg.koordinator_id = c.id) AS jumlah_kegiatan
             FROM kokurikuler_koordinator c
             JOIN kelas k ON k.id = c.kelas_id
             JOIN guru g ON g.id = c.guru_id
             WHERE c.semester_id = ?
             ORDER BY k.tingkat ASC, k.nama ASC',
            [$sem['id']]
        );
        Bootstrap::jsonOk($rows);
    }

    public static function saveKoordinator(): void
    {
        Auth::requireOperator();
        $sem = Auth::activeSemester();
        $in = Bootstrap::getInput();
        $kelasId = (int)($in['kelas_id'] ?? 0);
        $guruId = (int)($in['guru_id'] ?? 0);
        if ($kelasId <= 0 || $guruId <= 0) Bootstrap::jsonErr('Kelas dan Koordinator wajib dipilih.', 422);

        Database::execute(
            'INSERT IGNORE INTO kokurikuler_koordinator (kelas_id, guru_id, semester_id, kirim) VALUES (?,?,?,0)',
            [$kelasId, $guruId, $sem['id']]
        );
        Bootstrap::jsonOk(null, 'Koordinator Kokurikuler berhasil ditetapkan.');
    }

    public static function deleteKoordinator(): void
    {
        Auth::requireOperator();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM kokurikuler_koordinator WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Koordinator Kokurikuler dihapus.');
    }

    public static function kokurikulerWorkspace(): void
    {
        Auth::requireAuth();
        $koordinatorId = (int)($_GET['koordinator_id'] ?? 0);
        $koor = Database::fetchOne(
            'SELECT c.*, k.nama AS kelas_nama, k.tingkat, g.nama AS guru_nama
             FROM kokurikuler_koordinator c
             JOIN kelas k ON k.id = c.kelas_id
             JOIN guru g ON g.id = c.guru_id
             WHERE c.id = ?',
            [$koordinatorId]
        );
        if (!$koor) Bootstrap::jsonErr('Data koordinator kokurikuler tidak ditemukan.', 404);

        $kegiatan = Database::fetchAll('SELECT * FROM kokurikuler_kegiatan WHERE koordinator_id = ? ORDER BY id ASC', [$koordinatorId]);
        foreach ($kegiatan as &$kg) {
            $kg['scores'] = Database::fetchAll('SELECT * FROM kokurikuler_nilai WHERE kegiatan_id = ?', [$kg['id']]);
        }
        unset($kg);

        $siswas = Database::fetchAll(
            'SELECT s.id, s.nis_lokal, s.nisn, s.nama, s.jk FROM kelas_siswa ks JOIN siswa s ON s.id = ks.siswa_id WHERE ks.kelas_id = ? AND s.status = "aktif" ORDER BY s.nama ASC',
            [$koor['kelas_id']]
        );

        Bootstrap::jsonOk([
            'koordinator' => $koor,
            'kegiatan' => $kegiatan,
            'siswas' => $siswas,
        ]);
    }

    public static function saveKegiatan(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $id = (int)($in['id'] ?? 0);
        $koordinatorId = (int)($in['koordinator_id'] ?? 0);
        $dimensi = trim((string)($in['dimensi'] ?? ''));
        $nama = trim((string)($in['nama_kegiatan'] ?? ''));
        $desk = trim((string)($in['deskripsi'] ?? ''));
        if ($koordinatorId <= 0 || $nama === '') Bootstrap::jsonErr('Nama kegiatan kokurikuler wajib diisi.', 422);

        if ($id > 0) {
            Database::execute('UPDATE kokurikuler_kegiatan SET dimensi=?, nama_kegiatan=?, deskripsi=? WHERE id=?', [$dimensi, $nama, $desk, $id]);
            Bootstrap::jsonOk(['id' => $id], 'Kegiatan kokurikuler diperbarui.');
        }
        $newId = Database::insert(
            'INSERT INTO kokurikuler_kegiatan (koordinator_id, dimensi, nama_kegiatan, deskripsi) VALUES (?,?,?,?)',
            [$koordinatorId, $dimensi, $nama, $desk]
        );
        Bootstrap::jsonOk(['id' => $newId], 'Kegiatan kokurikuler ditambahkan.');
    }

    public static function deleteKegiatan(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        Database::execute('DELETE FROM kokurikuler_kegiatan WHERE id = ?', [(int)($in['id'] ?? 0)]);
        Bootstrap::jsonOk(null, 'Kegiatan kokurikuler dihapus.');
    }

    public static function saveNilaiKokurikuler(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $kegiatanId = (int)($in['kegiatan_id'] ?? 0);
        $items = $in['items'] ?? [];
        if ($kegiatanId <= 0) Bootstrap::jsonErr('Kegiatan tidak valid.', 422);

        $stmt = Database::pdo()->prepare(
            'INSERT INTO kokurikuler_nilai (kegiatan_id, siswa_id, nilai, catatan)
             VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai), catatan=VALUES(catatan)'
        );
        foreach ($items as $it) {
            $sid = (int)($it['siswa_id'] ?? 0);
            $val = max(1, min(4, (int)($it['nilai'] ?? 3)));
            if ($sid > 0) {
                $stmt->execute([$kegiatanId, $sid, $val, trim((string)($it['catatan'] ?? ''))]);
            }
        }
        Bootstrap::jsonOk(null, 'Penilaian kokurikuler disimpan.');
    }

    public static function toggleKirimKokurikuler(): void
    {
        Auth::requireAuth();
        $in = Bootstrap::getInput();
        $id = (int)($in['koordinator_id'] ?? 0);
        $kirim = !empty($in['kirim']) ? 1 : 0;
        Database::execute('UPDATE kokurikuler_koordinator SET kirim = ? WHERE id = ?', [$kirim, $id]);
        Bootstrap::jsonOk(null, $kirim ? 'Nilai kokurikuler dikirim.' : 'Pengiriman kokurikuler dibatalkan.');
    }
}
