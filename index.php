<?php
declare(strict_types=1);

require_once __DIR__ . '/app/Bootstrap.php';

use App\Bootstrap;
use App\Controllers\AuthController;
use App\Controllers\BackupController;
use App\Controllers\CetakController;
use App\Controllers\GuruController;
use App\Controllers\MasterController;
use App\Controllers\OperatorController;
use App\Controllers\P5raKokurikulerController;
use App\Controllers\SetupController;
use App\Controllers\SiswaController;
use App\Controllers\WalasController;

Bootstrap::init();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = Bootstrap::basePath();
if ($basePath !== '' && str_starts_with($uriPath, $basePath)) {
    $uriPath = substr($uriPath, strlen($basePath)) ?: '/';
}
$route = '/' . ltrim($uriPath, '/');

// ==================== API ROUTER ====================
if (str_starts_with($route, '/api/')) {
    try {
        // Endpoint Setup Wizard selalu terbuka
        if ($route === '/api/setup/status' && $method === 'GET') SetupController::status();
        if ($route === '/api/setup/test-db' && $method === 'POST') SetupController::testDb();
        if ($route === '/api/setup/install' && $method === 'POST') SetupController::install();

        if (!Bootstrap::isInstalled()) {
            Bootstrap::jsonErr('Aplikasi belum diinstal. Selesaikan Setup Wizard terlebih dahulu.', 503);
        }

        // Auth & 2-Way Access (Operator <-> Guru)
        if ($route === '/api/auth/login' && $method === 'POST') AuthController::login();
        if ($route === '/api/auth/logout' && $method === 'POST') AuthController::logout();
        if ($route === '/api/auth/me' && $method === 'GET') AuthController::me();
        if ($route === '/api/auth/switch-semester' && $method === 'POST') AuthController::switchSemester();
        if ($route === '/api/auth/change-password' && $method === 'POST') AuthController::changePassword();
        if ($route === '/api/auth/impersonate' && $method === 'POST') AuthController::impersonate();
        if ($route === '/api/auth/stop-impersonate' && $method === 'POST') AuthController::stopImpersonate();
        if ($route === '/api/search' && $method === 'GET') AuthController::globalSearch();

        // Operator Dashboard, Profil, Pengaturan, TA/Semester, Cetak Layout, Admin
        if ($route === '/api/operator/dashboard' && $method === 'GET') OperatorController::dashboard();
        if ($route === '/api/operator/profile' && $method === 'GET') OperatorController::getProfile();
        if ($route === '/api/operator/profile' && $method === 'POST') OperatorController::saveProfile();
        if ($route === '/api/operator/profile/upload-image' && $method === 'POST') OperatorController::uploadBrandImage();
        if ($route === '/api/operator/profile/delete-image' && $method === 'POST') OperatorController::deleteBrandImage();
        if ($route === '/api/operator/pengaturan' && $method === 'GET') OperatorController::getPengaturan();
        if ($route === '/api/operator/pengaturan' && $method === 'POST') OperatorController::savePengaturan();
        if ($route === '/api/operator/periods' && $method === 'GET') OperatorController::listPeriods();
        if ($route === '/api/operator/tahun-ajaran' && $method === 'POST') OperatorController::saveTahunAjaran();
        if ($route === '/api/operator/semester/activate' && $method === 'POST') OperatorController::activateSemester();
        if ($route === '/api/operator/cetak-settings' && $method === 'GET') OperatorController::getPengaturanCetak();
        if ($route === '/api/operator/cetak-settings' && $method === 'POST') OperatorController::savePengaturanCetak();
        if ($route === '/api/operator/admins' && $method === 'GET') OperatorController::listOperators();
        if ($route === '/api/operator/admins' && $method === 'POST') OperatorController::saveOperator();
        if ($route === '/api/operator/admins/delete' && $method === 'POST') OperatorController::deleteOperator();

        // Master Data MA (Mapel, Kelas, Guru, Ajar, Ekskul, KKM)
        if ($route === '/api/master/mapel' && $method === 'GET') MasterController::listMapel();
        if ($route === '/api/master/mapel' && $method === 'POST') MasterController::saveMapel();
        if ($route === '/api/master/mapel/move' && $method === 'POST') MasterController::moveMapel();
        if ($route === '/api/master/mapel/delete' && $method === 'POST') MasterController::deleteMapel();

        if ($route === '/api/master/kelas' && $method === 'GET') MasterController::listKelas();
        if ($route === '/api/master/kelas' && $method === 'POST') MasterController::saveKelas();
        if ($route === '/api/master/kelas/batch' && $method === 'POST') MasterController::saveKelasBatch();
        if ($route === '/api/master/kelas/delete' && $method === 'POST') MasterController::deleteKelas();
        if ($route === '/api/master/pindah-kelas' && $method === 'POST') MasterController::pindahKelas();
        if ($route === '/api/master/pindah-semester' && $method === 'POST') MasterController::pindahSemester();
        if ($route === '/api/master/naik-kelas' && $method === 'POST') MasterController::naikKelas();

        if ($route === '/api/master/guru' && $method === 'GET') MasterController::listGuru();
        if ($route === '/api/master/guru' && $method === 'POST') MasterController::saveGuru();
        if ($route === '/api/master/guru/toggle' && $method === 'POST') MasterController::toggleGuruAktif();
        if ($route === '/api/master/guru/delete' && $method === 'POST') MasterController::deleteGuru();
        if ($route === '/api/master/guru/template' && $method === 'GET') MasterController::downloadTemplateGuru();
        if ($route === '/api/master/guru/import' && $method === 'POST') MasterController::importGuruExcel();

        if ($route === '/api/master/ajar' && $method === 'GET') MasterController::listAjar();
        if ($route === '/api/master/ajar' && $method === 'POST') MasterController::saveAjar();
        if ($route === '/api/master/ajar/delete' && $method === 'POST') MasterController::deleteAjar();
        if ($route === '/api/master/ajar/lock' && $method === 'POST') MasterController::toggleLockNilai();

        if ($route === '/api/master/ekskul' && $method === 'GET') MasterController::listEkskul();
        if ($route === '/api/master/ekskul' && $method === 'POST') MasterController::saveEkskul();
        if ($route === '/api/master/ekskul/delete' && $method === 'POST') MasterController::deleteEkskul();
        if ($route === '/api/master/ekskul/template' && $method === 'GET') MasterController::downloadTemplateEkskul();
        if ($route === '/api/master/ekskul/import' && $method === 'POST') MasterController::importEkskulExcel();

        if ($route === '/api/master/kkm' && $method === 'GET') MasterController::listKkm();
        if ($route === '/api/master/kkm' && $method === 'POST') MasterController::saveKkm();

        // Siswa (Manual + Strict Bulk Excel + Mutasi/Alumni)
        if ($route === '/api/siswa' && $method === 'GET') SiswaController::list();
        if ($route === '/api/siswa' && $method === 'POST') SiswaController::save();
        if ($route === '/api/siswa/template' && $method === 'GET') SiswaController::downloadTemplate();
        if ($route === '/api/siswa/import' && $method === 'POST') SiswaController::importExcel();
        if ($route === '/api/siswa/export' && $method === 'GET') SiswaController::exportExcel();
        if ($route === '/api/siswa/mutasi' && $method === 'POST') SiswaController::mutasi();
        if ($route === '/api/siswa/batal-mutasi' && $method === 'POST') SiswaController::batalMutasi();
        if ($route === '/api/siswa/delete' && $method === 'POST') SiswaController::delete();
        if ($route === '/api/siswa/riwayat' && $method === 'GET') SiswaController::riwayat();

        // P5RA & Kokurikuler
        if ($route === '/api/p5ra/targets' && $method === 'GET') P5raKokurikulerController::listTargets();
        if ($route === '/api/p5ra/targets' && $method === 'POST') P5raKokurikulerController::saveTarget();
        if ($route === '/api/p5ra/targets/delete' && $method === 'POST') P5raKokurikulerController::deleteTarget();
        if ($route === '/api/p5ra/pembina' && $method === 'GET') P5raKokurikulerController::listPembina();
        if ($route === '/api/p5ra/pembina' && $method === 'POST') P5raKokurikulerController::savePembina();
        if ($route === '/api/p5ra/pembina/delete' && $method === 'POST') P5raKokurikulerController::deletePembina();
        if ($route === '/api/p5ra/workspace' && $method === 'GET') P5raKokurikulerController::p5raWorkspace();
        if ($route === '/api/p5ra/proyek' && $method === 'POST') P5raKokurikulerController::saveProyek();
        if ($route === '/api/p5ra/proyek/delete' && $method === 'POST') P5raKokurikulerController::deleteProyek();
        if ($route === '/api/p5ra/nilai' && $method === 'POST') P5raKokurikulerController::saveNilaiP5ra();
        if ($route === '/api/p5ra/kirim' && $method === 'POST') P5raKokurikulerController::toggleKirimP5ra();

        if ($route === '/api/kokurikuler/koordinator' && $method === 'GET') P5raKokurikulerController::listKoordinator();
        if ($route === '/api/kokurikuler/koordinator' && $method === 'POST') P5raKokurikulerController::saveKoordinator();
        if ($route === '/api/kokurikuler/koordinator/delete' && $method === 'POST') P5raKokurikulerController::deleteKoordinator();
        if ($route === '/api/kokurikuler/workspace' && $method === 'GET') P5raKokurikulerController::kokurikulerWorkspace();
        if ($route === '/api/kokurikuler/kegiatan' && $method === 'POST') P5raKokurikulerController::saveKegiatan();
        if ($route === '/api/kokurikuler/kegiatan/delete' && $method === 'POST') P5raKokurikulerController::deleteKegiatan();
        if ($route === '/api/kokurikuler/nilai' && $method === 'POST') P5raKokurikulerController::saveNilaiKokurikuler();
        if ($route === '/api/kokurikuler/kirim' && $method === 'POST') P5raKokurikulerController::toggleKirimKokurikuler();

        // Guru Penilaian (K13 + Kurmer + PTS/STS + Excel Import)
        if ($route === '/api/guru/dashboard' && $method === 'GET') GuruController::dashboard();
        if ($route === '/api/guru/kelas' && $method === 'GET') GuruController::kelasDetail();
        if ($route === '/api/guru/bobot' && $method === 'POST') GuruController::saveBobot();
        if ($route === '/api/guru/pengetahuan' && $method === 'POST') GuruController::savePengetahuanDetail();
        if ($route === '/api/guru/pengetahuan/delete' && $method === 'POST') GuruController::deletePengetahuanDetail();
        if ($route === '/api/guru/pts' && $method === 'POST') GuruController::savePts();
        if ($route === '/api/guru/deskripsi' && $method === 'POST') GuruController::saveDeskripsiPengetahuan();
        if ($route === '/api/guru/keterampilan' && $method === 'POST') GuruController::saveKeterampilanDetail();
        if ($route === '/api/guru/keterampilan/delete' && $method === 'POST') GuruController::deleteKeterampilanDetail();
        if ($route === '/api/guru/sikap' && $method === 'POST') GuruController::saveSikapMapel();
        if ($route === '/api/guru/kirim' && $method === 'POST') GuruController::toggleKirim();
        if ($route === '/api/guru/template-nilai' && $method === 'GET') GuruController::downloadTemplateNilai();
        if ($route === '/api/guru/import-nilai' && $method === 'POST') GuruController::importNilaiExcel();

        // Wali Kelas & Pembina Ekskul
        if ($route === '/api/walas/workspace' && $method === 'GET') WalasController::workspace();
        if ($route === '/api/walas/absen' && $method === 'POST') WalasController::saveAbsen();
        if ($route === '/api/walas/catatan' && $method === 'POST') WalasController::saveCatatan();
        if ($route === '/api/walas/prestasi' && $method === 'POST') WalasController::savePrestasi();
        if ($route === '/api/walas/prestasi/delete' && $method === 'POST') WalasController::deletePrestasi();
        if ($route === '/api/walas/sikap' && $method === 'POST') WalasController::saveSikap();
        if ($route === '/api/ekskul/workspace' && $method === 'GET') WalasController::ekskulWorkspace();
        if ($route === '/api/ekskul/nilai' && $method === 'POST') WalasController::saveEkskulNilai();
        if ($route === '/api/ekskul/peserta/delete' && $method === 'POST') WalasController::deleteEkskulPeserta();
        if ($route === '/api/ekskul/template-nilai' && $method === 'GET') WalasController::downloadTemplateEkskulNilai();
        if ($route === '/api/ekskul/import-nilai' && $method === 'POST') WalasController::importEkskulNilaiExcel();

        // Cetak Rapor PTS, Legger & Status Nilai
        if ($route === '/api/cetak/status-nilai' && $method === 'GET') CetakController::statusNilai();
        if ($route === '/api/cetak/rapor' && $method === 'GET') CetakController::raporData();
        if ($route === '/api/cetak/legger' && $method === 'GET') CetakController::leggerData();
        if ($route === '/api/cetak/legger-excel' && $method === 'GET') CetakController::leggerExcel();

        // Backup & Restore
        if ($route === '/api/backup' && $method === 'GET') BackupController::list();
        if ($route === '/api/backup/create' && $method === 'POST') BackupController::create();
        if ($route === '/api/backup/download' && $method === 'GET') BackupController::download();
        if ($route === '/api/backup/restore' && $method === 'POST') BackupController::restore();
        if ($route === '/api/backup/delete' && $method === 'POST') BackupController::delete();

        Bootstrap::jsonErr("Endpoint API tidak ditemukan: {$method} {$route}", 404);
    } catch (\Throwable $e) {
        Bootstrap::jsonErr('Terjadi kesalahan server: ' . $e->getMessage(), 500);
    }
}

// ==================== SPA ENTRYPOINT HTML ====================
$spaHtml = APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'index.html';
$baseHref = ($basePath === '' ? '' : $basePath) . '/';
header('Content-Type: text/html; charset=utf-8');
if (is_file($spaHtml)) {
    $html = file_get_contents($spaHtml);
    // Tulis ulang path /assets/app/ agar bekerja otomatis di root domain maupun subfolder hosting
    $html = str_replace(
        ['src="/assets/app/', 'href="/assets/app/'],
        ['src="' . htmlspecialchars($baseHref, ENT_QUOTES, 'UTF-8') . 'assets/app/', 'href="' . htmlspecialchars($baseHref, ENT_QUOTES, 'UTF-8') . 'assets/app/'],
        $html
    );
    $bootTags = '<base href="' . htmlspecialchars($baseHref, ENT_QUOTES, 'UTF-8') . '" />' . "\n"
        . '<script>try{if(localStorage.getItem("madrapts_theme")==="dark"){document.documentElement.setAttribute("data-theme","dark");}}catch(e){}window.__APP_BASE__=' . json_encode($basePath) . ';window.__APP_INSTALLED__=' . (Bootstrap::isInstalled() ? 'true' : 'false') . ';</script>';
    $html = str_replace('<head>', "<head>\n  " . $bootTags, $html);
    echo $html;
} else {
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Rapor Digital Tengah Semester Madrasah</title></head><body><h2>Frontend belum dibuild</h2><p>Jalankan <code>npm run build</code> di folder <code>frontend/</code>.</p></body></html>';
}
