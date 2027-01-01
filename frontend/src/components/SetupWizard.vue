<template>
  <div class="auth-bg">
    <button
      type="button"
      class="theme-toggle-btn"
      style="position:fixed;top:16px;right:16px;z-index:20;"
      @click="toggleTheme"
      :title="appState.theme === 'dark' ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Malam'"
    >
      {{ appState.theme === 'dark' ? '☀️ Terang' : '🌙 Malam' }}
    </button>

    <div class="wizard-card">
      <div class="wizard-header">
        <div style="display:flex;align-items:center;gap:14px;">
          <img
            :src="assetUrl('assets/logo-madrapts.png')"
            alt="Logo MadraPTS"
            class="app-brand-logo"
            style="width:50px;height:50px;border:1px solid rgba(255,255,255,0.28);"
          />
          <div>
            <h2 style="margin:0;font-size:20px;">Instalasi Awal — Rapor Digital Tengah Semester Madrasah</h2>
            <div style="font-size:13px;opacity:0.9;">
              Sistem Mandiri Penilaian Tengah Semester (MI / MTs / MA). Nama aplikasi, logo lembaga &amp; kop rapor dapat diubah bebas oleh Proktor.
            </div>
          </div>
        </div>
      </div>

      <div class="wizard-steps">
        <span :class="['wizard-step-pill', step === 1 ? 'active' : step > 1 ? 'done' : '']">1. Database Hosting</span>
        <span :class="['wizard-step-pill', step === 2 ? 'active' : step > 2 ? 'done' : '']">2. Data Madrasah / Lembaga</span>
        <span :class="['wizard-step-pill', step === 3 ? 'active' : step > 3 ? 'done' : '']">3. Akademik & PTS</span>
        <span :class="['wizard-step-pill', step === 4 ? 'active' : '']">4. Akun Operator Utama</span>
      </div>

      <div class="card-body">
        <!-- STEP 1: DATABASE HOSTING -->
        <div v-if="step === 1">
          <div v-if="req" class="alert alert-info">
            <strong>Status Server Hosting:</strong> PHP {{ req.php_version }}
            ({{ req.php_ok ? 'OK' : 'Butuh PHP 8.0+' }}) •
            PDO MySQL: <strong>{{ req.extensions?.pdo_mysql ? 'OK' : 'Belum Aktif' }}</strong> •
            Zip: <strong>{{ req.extensions?.zip ? 'OK' : 'Belum Aktif' }}</strong> •
            Storage Writable: <strong>{{ req.storage_writable ? 'OK' : 'Periksa chmod 755' }}</strong>
          </div>

          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Host Database *</label>
              <input v-model="form.db.host" class="form-control" placeholder="localhost" />
            </div>
            <div class="form-group">
              <label class="form-label">Port MySQL</label>
              <input v-model.number="form.db.port" type="number" class="form-control" placeholder="3306" />
            </div>
            <div class="form-group">
              <label class="form-label">Nama Database Hosting *</label>
              <input v-model="form.db.database" class="form-control" placeholder="contoh: cpaneluser_rdmpts" />
            </div>
            <div class="form-group">
              <label class="form-label">Username Database *</label>
              <input v-model="form.db.username" class="form-control" placeholder="contoh: cpaneluser_dbuser" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Password Database</label>
            <input v-model="form.db.password" type="password" class="form-control" placeholder="Kosongkan jika localhost tanpa password" />
          </div>

          <div v-if="dbTestResult" :class="['alert', dbTestResult.ok ? 'alert-success' : 'alert-danger']">
            {{ dbTestResult.message }}
            <div v-if="dbTestResult.ok && dbTestResult.table_count > 0" style="margin-top:8px;padding-top:8px;border-top:1px solid var(--border);">
              <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:700;">
                <input type="checkbox" v-model="form.db.reset_existing" />
                Database ini berisi {{ dbTestResult.table_count }} tabel lama — centang untuk membersihkan &amp; instal ulang bersih.
              </label>
            </div>
          </div>

          <div class="btn-row" style="justify-content:space-between;margin-top:16px;">
            <button type="button" class="btn btn-outline" :disabled="testingDb" @click="testDb">
              {{ testingDb ? 'Menguji...' : 'Uji Koneksi Database' }}
            </button>
            <button type="button" class="btn btn-primary" @click="nextFromDb">
              Lanjut ke Data Madrasah &rarr;
            </button>
          </div>
        </div>

        <!-- STEP 2: DATA LEMBAGA & PILIH JENJANG (TERKUNCI PERMANEN) -->
        <div v-if="step === 2">
          <div class="form-group">
            <label class="form-label">Pilih Jenjang Madrasah * (Dikunci Permanen Setelah Instalasi)</label>
            <div class="grid grid-3" style="gap:10px;">
              <button
                v-for="opt in jenjangOptions"
                :key="opt.kode"
                type="button"
                @click="form.lembaga.jenjang = opt.kode"
                :class="['jenjang-card', form.lembaga.jenjang === opt.kode ? 'selected' : '']"
              >
                <div style="display:flex;justify-content:space-between;align-items:center;">
                  <strong style="font-size:16px;color:var(--text-strong);">{{ opt.kode }}</strong>
                  <span v-if="form.lembaga.jenjang === opt.kode" class="badge badge-green">Dipilih</span>
                </div>
                <div style="font-size:12.5px;font-weight:600;color:var(--text-soft);margin-top:2px;">{{ opt.nama_lengkap }}</div>
                <div style="font-size:11.5px;color:var(--muted);margin-top:4px;">
                  Kelas {{ opt.tingkat_list[0].roman }}–{{ opt.tingkat_list[opt.tingkat_list.length - 1].roman }} •
                  Fase {{ opt.fase_list.join('/') }}
                  <span v-if="opt.has_jurusan"> • Ada Jurusan</span>
                </div>
              </button>
            </div>
            <div class="alert alert-warning" style="margin-top:10px;margin-bottom:4px;font-size:12.5px;">
              🔒 <strong>Penting:</strong> Pilihan jenjang (<strong>{{ selectedJenjangMeta.label }}</strong>) akan <strong>dikunci permanen</strong> setelah instalasi selesai dan tidak bisa diubah lagi di pengaturan, agar struktur kelas, fase, template Excel, dan data nilai siswa tidak rusak.
            </div>
          </div>

          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Nama {{ selectedJenjangMeta.nama_lengkap }} *</label>
              <input v-model="form.lembaga.nama" class="form-control" :placeholder="namaPlaceholder" />
            </div>
            <div class="form-group">
              <label class="form-label">Status Madrasah</label>
              <select v-model="form.lembaga.status_madrasah" class="form-control">
                <option value="Swasta">Swasta</option>
                <option value="Negeri">Negeri</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">NSM (Nomor Statistik Madrasah)</label>
              <input v-model="form.lembaga.nsm" class="form-control" placeholder="12 digit NSM" />
            </div>
            <div class="form-group">
              <label class="form-label">NPSN / Kode Sekolah *</label>
              <input v-model="form.lembaga.npsn" class="form-control" placeholder="8 digit NPSN" />
            </div>
            <div class="form-group">
              <label class="form-label">Nama Kepala Madrasah</label>
              <input v-model="form.lembaga.kepala_nama" class="form-control" placeholder="Drs. H. Ahmad, M.Pd." />
            </div>
            <div class="form-group">
              <label class="form-label">NIP Kepala Madrasah</label>
              <input v-model="form.lembaga.kepala_nip" class="form-control" placeholder="Kosongkan atau isi '-' jika non-PNS" />
            </div>
            <div class="form-group">
              <label class="form-label">Kabupaten / Kota</label>
              <input v-model="form.lembaga.kabupaten" class="form-control" placeholder="Digunakan untuk titimangsa rapor" />
            </div>
            <div class="form-group">
              <label class="form-label">Provinsi</label>
              <input v-model="form.lembaga.provinsi" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label">Kecamatan</label>
              <input v-model="form.lembaga.kecamatan" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label">Telepon / Email Madrasah</label>
              <input v-model="form.lembaga.telepon" class="form-control" placeholder="021-xxxxxxx" />
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Alamat Lengkap Madrasah</label>
            <textarea v-model="form.lembaga.alamat" rows="2" class="form-control" placeholder="Jl. Pendidikan No. 1 ..."></textarea>
          </div>
          <div class="btn-row" style="justify-content:space-between;margin-top:16px;">
            <button type="button" class="btn btn-outline" @click="step = 1">&larr; Kembali</button>
            <button type="button" class="btn btn-primary" @click="nextFromLembaga">Lanjut ke Akademik &rarr;</button>
          </div>
        </div>

        <!-- STEP 3: AKADEMIK & PTS -->
        <div v-if="step === 3">
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Tahun Ajaran Aktif *</label>
              <input v-model="form.akademik.tahun_ajaran" class="form-control" placeholder="2025/2026" />
            </div>
            <div class="form-group">
              <label class="form-label">Semester Aktif *</label>
              <select v-model.number="form.akademik.semester_jenis" class="form-control">
                <option :value="1">Semester Ganjil (1)</option>
                <option :value="2">Semester Genap (2)</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Nama / Judul Aplikasi (Dapat Diubah Proktor Kapan Saja)</label>
            <input v-model="form.lembaga.judul_aplikasi" class="form-control" placeholder="Rapor Digital Tengah Semester Madrasah" />
          </div>
          <div class="form-group">
            <label class="form-label">Judul Penilaian Utama (Khusus Tengah Semester)</label>
            <input v-model="form.akademik.judul_penilaian" class="form-control" placeholder="Penilaian Tengah Semester (PTS)" />
            <small style="color:var(--muted);">Aplikasi ini fokus khusus untuk <strong>Penilaian Tengah Semester (PTS / STS)</strong> secara mandiri dan fleksibel.</small>
          </div>
          <div class="form-group inset-box">
            <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:600;">
              <input type="checkbox" v-model="form.akademik.seed_default" />
              Muat otomatis Data Awal {{ selectedJenjangMeta.nama_lengkap }} ({{ selectedJenjangMeta.kode }}): Mapel K13 &amp; Kurikulum Merdeka, Target P5RA Fase {{ selectedJenjangMeta.fase_list.join('/') }}, dan Ekstrakurikuler
            </label>
            <div style="font-size:12px;color:var(--muted);margin-left:24px;margin-top:4px;">
              Semua data ini 100% lokal &amp; dapat diedit, ditambah, atau dihapus bebas tanpa perlu sinkronisasi pusat.
            </div>
          </div>
          <div class="btn-row" style="justify-content:space-between;margin-top:16px;">
            <button type="button" class="btn btn-outline" @click="step = 2">&larr; Kembali</button>
            <button type="button" class="btn btn-primary" @click="step = 4">Lanjut ke Akun Operator &rarr;</button>
          </div>
        </div>

        <!-- STEP 4: AKUN OPERATOR -->
        <div v-if="step === 4">
          <div class="alert alert-warning">
            Akun <strong>Operator / Proktor Utama</strong> ini digunakan untuk mengelola seluruh data madrasah, akun guru, siswa, penataan rapor, serta backup database.
          </div>
          <div class="alert alert-info" style="font-size:12.5px;">
            <strong>Ringkasan Instalasi:</strong><br />
            Database: <code>{{ form.db.host }}:{{ form.db.port }}/{{ form.db.database }}</code> (User: <code>{{ form.db.username }}</code>)<br />
            Jenjang (Terkunci Permanen): <strong>🔒 {{ selectedJenjangMeta.label }}</strong><br />
            Madrasah: <strong>{{ form.lembaga.nama }}</strong> (NPSN: {{ form.lembaga.npsn || '-' }} | NSM: {{ form.lembaga.nsm || '-' }})<br />
            Periode Awal: <strong>Semester {{ form.akademik.semester_jenis === 2 ? 'Genap' : 'Ganjil' }} TA {{ form.akademik.tahun_ajaran }}</strong> — {{ form.akademik.judul_penilaian }}
          </div>

          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Nama Lengkap Operator *</label>
              <input v-model="form.operator.nama" class="form-control" placeholder="Operator Madrasah" />
            </div>
            <div class="form-group">
              <label class="form-label">Username Login *</label>
              <input v-model="form.operator.username" class="form-control" placeholder="admin / operator" />
            </div>
            <div class="form-group">
              <label class="form-label">Password (min 6 karakter) *</label>
              <input v-model="form.operator.password" :type="showPass ? 'text' : 'password'" class="form-control" />
            </div>
            <div class="form-group">
              <label class="form-label">Konfirmasi Password *</label>
              <input v-model="confirmPass" :type="showPass ? 'text' : 'password'" class="form-control" />
            </div>
          </div>
          <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;cursor:pointer;margin-bottom:8px;">
            <input type="checkbox" v-model="showPass" /> Tampilkan password
          </label>

          <div class="btn-row" style="justify-content:space-between;margin-top:18px;">
            <button type="button" class="btn btn-outline" @click="step = 3">&larr; Kembali</button>
            <button type="button" class="btn btn-primary" :disabled="installing" @click="runInstall">
              {{ installing ? 'Menginstal Database & Konfigurasi...' : 'Instal & Mulai Aplikasi' }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue';
import { appState, apiPost, assetUrl, notify, refreshMe, toggleTheme } from '../api';

const step = ref(1);
const testingDb = ref(false);
const installing = ref(false);
const dbTestResult = ref(null);
const confirmPass = ref('');
const showPass = ref(false);
const req = computed(() => appState.requirements);
const FALLBACK_JENJANG = [
  { kode: 'MI', nama_lengkap: 'Madrasah Ibtidaiyah', label: 'MI — Madrasah Ibtidaiyah (Kelas I–VI)', has_jurusan: false, fase_list: ['A', 'B', 'C'], tingkat_list: [{ value: 1, roman: 'I' }, { value: 6, roman: 'VI' }] },
  { kode: 'MTs', nama_lengkap: 'Madrasah Tsanawiyah', label: 'MTs — Madrasah Tsanawiyah (Kelas VII–IX)', has_jurusan: false, fase_list: ['D'], tingkat_list: [{ value: 7, roman: 'VII' }, { value: 9, roman: 'IX' }] },
  { kode: 'MA', nama_lengkap: 'Madrasah Aliyah', label: 'MA — Madrasah Aliyah (Kelas X–XII)', has_jurusan: true, fase_list: ['E', 'F'], tingkat_list: [{ value: 10, roman: 'X' }, { value: 12, roman: 'XII' }] },
];
const jenjangOptions = computed(() => (appState.jenjangOptions?.length ? appState.jenjangOptions : FALLBACK_JENJANG));

const form = reactive({
  db: { host: 'localhost', port: 3306, database: '', username: '', password: '', reset_existing: false },
  lembaga: {
    jenjang: 'MA',
    judul_aplikasi: 'Rapor Digital Tengah Semester Madrasah',
    nama: '', status_madrasah: 'Swasta', nsm: '', npsn: '',
    kepala_nama: '', kepala_nip: '', alamat: '', kecamatan: '', kabupaten: '', provinsi: '', telepon: '',
  },
  akademik: {
    tahun_ajaran: '2025/2026',
    semester_jenis: 1,
    judul_penilaian: 'Penilaian Tengah Semester (PTS)',
    seed_default: true,
  },
  operator: { nama: 'Operator Madrasah', username: 'operator', password: '' },
});

const selectedJenjangMeta = computed(() =>
  jenjangOptions.value.find((o) => o.kode === form.lembaga.jenjang) || jenjangOptions.value[jenjangOptions.value.length - 1]
);

const namaPlaceholder = computed(() => {
  if (form.lembaga.jenjang === 'MI') return 'contoh: MIN 1 / MI Al-Hidayah';
  if (form.lembaga.jenjang === 'MTs') return 'contoh: MTsN 1 / MTs Nurul Huda';
  return 'contoh: MAN 1 / MAS Nurul Huda';
});

async function testDb() {
  testingDb.value = true;
  dbTestResult.value = null;
  try {
    const res = await apiPost('/api/setup/test-db', form.db, { silent: true });
    dbTestResult.value = {
      ok: true,
      table_count: Number(res.data.table_count || 0),
      message: `Koneksi berhasil! MySQL/MariaDB v${res.data.version} (tabel eksisting: ${res.data.table_count}).`,
    };
  } catch (e) {
    dbTestResult.value = { ok: false, message: e.message };
  } finally {
    testingDb.value = false;
  }
}

function nextFromDb() {
  if (!form.db.database || !form.db.username) {
    notify('Nama database dan username database wajib diisi.', 'error');
    return;
  }
  step.value = 2;
}

function nextFromLembaga() {
  if (!form.lembaga.jenjang) {
    notify('Pilih jenjang madrasah (MI, MTs, atau MA) terlebih dahulu.', 'error');
    return;
  }
  if (!form.lembaga.nama.trim()) {
    notify(`Nama ${selectedJenjangMeta.value.nama_lengkap} wajib diisi.`, 'error');
    return;
  }
  step.value = 3;
}

async function runInstall() {
  if (!form.operator.username || form.operator.password.length < 6) {
    notify('Username wajib diisi dan password minimal 6 karakter.', 'error');
    return;
  }
  if (form.operator.password !== confirmPass.value) {
    notify('Konfirmasi password tidak cocok.', 'error');
    return;
  }
  installing.value = true;
  try {
    await apiPost('/api/setup/install', form);
    notify('Instalasi berhasil! Memuat dashboard Operator...');
    appState.installed = true;
    await refreshMe();
  } catch {
    // toast sudah ditampilkan oleh apiPost
  } finally {
    installing.value = false;
  }
}
</script>
