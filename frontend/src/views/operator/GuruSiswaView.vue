<template>
  <div>
    <div class="tabs">
      <button :class="['tab-btn', tab === 'siswa' ? 'active' : '']" @click="tab = 'siswa'; loadSiswa()">Data Siswa Aktif</button>
      <button :class="['tab-btn', tab === 'alumni' ? 'active' : '']" @click="tab = 'alumni'; loadAlumni()">Data Alumni / Mutasi</button>
      <button :class="['tab-btn', tab === 'guru' ? 'active' : '']" @click="tab = 'guru'; loadGuru()">Data Guru &amp; Akses 2 Arah</button>
    </div>

    <!-- TAB SISWA AKTIF -->
    <div v-if="tab === 'siswa'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Data Siswa {{ jMeta.nama_lengkap }} ({{ jMeta.kode }})</h3>
          <div class="card-sub">Filter tingkat &amp; kelas, pencarian instan, input manual, atau import bulk Excel filter ketat</div>
        </div>
        <div class="btn-row">
          <a :href="apiUrl('/api/siswa/template')" class="btn btn-outline btn-sm">Template Excel</a>
          <button class="btn btn-accent btn-sm" @click="openImportSiswa">Import Bulk Excel</button>
          <a :href="apiUrl('/api/siswa/export' + (filterKelas && filterKelas !== 'none' ? '?kelas_id=' + filterKelas : ''))" class="btn btn-outline btn-sm">Export Excel</a>
          <button class="btn btn-primary btn-sm" @click="openSiswaModal()">+ Input Manual</button>
        </div>
      </div>
      <div class="card-body">
        <div class="grid grid-2" style="margin-bottom:12px;">
          <div class="form-group" style="margin:0;">
            <label class="form-label">Tingkat ({{ jMeta.kode }})</label>
            <select v-model="filterTingkat" class="form-control" @change="onTingkatFilterChange">
              <option value="">-- Semua Tingkat --</option>
              <option v-for="t in jMeta.tingkat_list" :key="t.value" :value="String(t.value)">{{ t.roman }} (Kelas {{ t.value }})</option>
            </select>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Kelas</label>
            <select v-model="filterKelas" class="form-control" @change="loadSiswa">
              <option value="">-- Semua Kelas --</option>
              <option value="none">Belum Masuk Kelas</option>
              <option v-for="k in filteredKelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
            </select>
          </div>
        </div>

        <div class="table-toolbar">
          <div class="btn-row" style="font-size:12.5px;color:var(--muted);">
            <span>Tampilkan</span>
            <select v-model.number="siswaPerPage" class="form-control form-control-sm" style="width:82px;" @change="siswaPage = 1">
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
              <option :value="9999">Semua</option>
            </select>
            <span>data</span>
            <span v-if="searchQ.trim()" class="badge badge-indigo">Cocok: {{ filteredSiswas.length }} / {{ siswas.length }}</span>
          </div>
          <SearchInput v-model="searchQ" placeholder="Cari Nama, NIS, NISN, TTL, Kelas..." width="280px" />
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr><th>No</th><th>NIS Lokal</th><th>NISN</th><th>Nama Siswa</th><th>L/P</th><th>Kelas</th><th>TTL</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <tr v-for="(s, idx) in pagedSiswas" :key="s.id">
                <td>{{ (siswaPage - 1) * siswaPerPage + idx + 1 }}</td>
                <td><strong>{{ s.nis_lokal }}</strong></td>
                <td>{{ s.nisn || '-' }}</td>
                <td>{{ s.nama }}</td>
                <td>{{ s.jk }}</td>
                <td><span class="badge badge-blue">{{ s.kelas_nama || 'Belum diatur' }}</span></td>
                <td>{{ s.tempat_lahir }}{{ s.tgl_lahir ? ', ' + s.tgl_lahir : '' }}</td>
                <td class="btn-row">
                  <button class="btn btn-outline btn-sm" @click="openRiwayat(s)">Riwayat</button>
                  <button class="btn btn-outline btn-sm" @click="openSiswaModal(s)">Edit</button>
                  <button class="btn btn-warning btn-sm" @click="mutasiSiswa(s)">Mutasi</button>
                  <button class="btn btn-danger btn-sm" @click="delSiswa(s.id)">Hapus</button>
                </td>
              </tr>
              <tr v-if="!pagedSiswas.length">
                <td colspan="8" style="text-align:center;color:var(--muted);padding:24px;">
                  {{ searchQ.trim() ? `Tidak ada siswa yang cocok dengan "${searchQ}".` : 'Belum ada data siswa. Gunakan tombol Input Manual atau Import Bulk Excel.' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="filteredSiswas.length > 0" class="pagination-bar">
          <span>Menampilkan {{ siswaRangeStart }}–{{ siswaRangeEnd }} dari {{ filteredSiswas.length }} siswa</span>
          <div class="btn-row">
            <button class="btn btn-outline btn-sm" :disabled="siswaPage <= 1" @click="siswaPage--">&larr; Prev</button>
            <span style="padding:0 6px;">Hal {{ siswaPage }} / {{ siswaTotalPages }}</span>
            <button class="btn btn-outline btn-sm" :disabled="siswaPage >= siswaTotalPages" @click="siswaPage++">Next &rarr;</button>
          </div>
        </div>
      </div>
    </div>

    <!-- TAB ALUMNI / MUTASI -->
    <div v-if="tab === 'alumni'" class="card">
      <div class="card-header">
        <h3 class="card-title">Data Alumni &amp; Siswa Mutasi / Keluar</h3>
        <SearchInput v-model="alumniSearch" placeholder="Cari alumni / NIS / NISN / alasan..." width="270px" />
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>NIS Lokal</th><th>NISN</th><th>Nama</th><th>Status</th><th>Tanggal</th><th>Alasan</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-for="s in filteredAlumnis" :key="s.id">
              <td>{{ s.nis_lokal }}</td>
              <td>{{ s.nisn || '-' }}</td>
              <td><strong>{{ s.nama }}</strong></td>
              <td><span class="badge badge-amber">{{ s.status }}</span></td>
              <td>{{ s.tgl_mutasi || '-' }}</td>
              <td>{{ s.alasan_mutasi || '-' }}</td>
              <td class="btn-row">
                <button class="btn btn-primary btn-sm" @click="batalMutasi(s.id)">Aktifkan Kembali</button>
                <button class="btn btn-danger btn-sm" @click="delSiswa(s.id)">Hapus Permanen</button>
              </td>
            </tr>
            <tr v-if="!filteredAlumnis.length">
              <td colspan="7" style="text-align:center;color:var(--muted);padding:20px;">Tidak ada data alumni/mutasi yang cocok.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB GURU -->
    <div v-if="tab === 'guru'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Data Guru &amp; Akses 2 Arah (Masuk Sebagai Guru)</h3>
          <div style="font-size:12px;color:var(--muted);">Operator dapat mengatur akun guru dan langsung login ke tampilan guru dengan tombol <strong>Masuk Sebagai</strong>.</div>
        </div>
        <div class="btn-row">
          <a :href="apiUrl('/api/master/guru/template')" class="btn btn-outline btn-sm">Template Excel Guru</a>
          <button class="btn btn-accent btn-sm" @click="openImportGuru">Import Excel Guru</button>
          <button class="btn btn-primary btn-sm" @click="openGuruModal()">+ Tambah Guru</button>
        </div>
      </div>
      <div class="card-body">
        <div class="table-toolbar">
          <div class="btn-row" style="font-size:12.5px;color:var(--muted);">
            <span>Tampilkan</span>
            <select v-model.number="guruPerPage" class="form-control form-control-sm" style="width:82px;" @change="guruPage = 1">
              <option :value="10">10</option>
              <option :value="25">25</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
              <option :value="9999">Semua</option>
            </select>
            <span>data</span>
            <span v-if="guruSearch.trim()" class="badge badge-indigo">Cocok: {{ filteredGurus.length }} / {{ gurus.length }}</span>
          </div>
          <SearchInput v-model="guruSearch" placeholder="Cari Nama, Username, NUPTK, NIP..." width="280px" />
        </div>

        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>No</th><th>Nama Guru</th><th>Username</th><th>NUPTK / NIP</th><th>L/P</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              <tr v-for="(g, idx) in pagedGurus" :key="g.id">
                <td>{{ (guruPage - 1) * guruPerPage + idx + 1 }}</td>
                <td><strong>{{ g.nama }}</strong></td>
                <td><code>{{ g.username }}</code></td>
                <td>{{ g.nuptk || '-' }} / {{ g.nip || '-' }}</td>
                <td>{{ g.jk }}</td>
                <td><span :class="['badge', Number(g.aktif) ? 'badge-green' : 'badge-red']">{{ Number(g.aktif) ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="btn-row">
                  <button v-if="Number(g.aktif)" class="btn btn-primary btn-sm" @click="masukSebagai(g)">Masuk Sebagai</button>
                  <button class="btn btn-outline btn-sm" @click="openGuruModal(g)">Edit</button>
                  <button class="btn btn-warning btn-sm" @click="toggleGuru(g.id)">{{ Number(g.aktif) ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                  <button class="btn btn-danger btn-sm" @click="delGuru(g.id)">Hapus</button>
                </td>
              </tr>
              <tr v-if="!pagedGurus.length">
                <td colspan="7" style="text-align:center;color:var(--muted);padding:20px;">
                  {{ guruSearch.trim() ? `Tidak ada guru yang cocok dengan "${guruSearch}".` : 'Belum ada data guru.' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="filteredGurus.length > 0" class="pagination-bar">
          <span>Menampilkan {{ guruRangeStart }}–{{ guruRangeEnd }} dari {{ filteredGurus.length }} guru</span>
          <div class="btn-row">
            <button class="btn btn-outline btn-sm" :disabled="guruPage <= 1" @click="guruPage--">&larr; Prev</button>
            <span style="padding:0 6px;">Hal {{ guruPage }} / {{ guruTotalPages }}</span>
            <button class="btn btn-outline btn-sm" :disabled="guruPage >= guruTotalPages" @click="guruPage++">Next &rarr;</button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL INPUT / EDIT SISWA MANUAL -->
    <div v-if="siswaModal" class="modal-backdrop" @click.self="siswaModal = false">
      <div class="modal-box modal-lg">
        <div class="modal-header"><h3 class="card-title">{{ siswaForm.id ? 'Edit Data Siswa' : `Input Manual Siswa ${jMeta.kode}` }}</h3><button class="btn btn-outline btn-sm" @click="siswaModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveSiswa">
          <div class="grid grid-3">
            <div class="form-group"><label class="form-label">NIS Lokal *</label><input v-model="siswaForm.nis_lokal" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">NISN (10 digit)</label><input v-model="siswaForm.nisn" class="form-control" maxlength="10" placeholder="10 digit angka" /></div>
            <div class="form-group">
              <label class="form-label">Kelas Saat Ini</label>
              <select v-model="siswaForm.kelas_id" class="form-control">
                <option value="">-- Belum Ditempatkan --</option>
                <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
              </select>
            </div>
            <div class="form-group" style="grid-column:span 2;"><label class="form-label">Nama Lengkap Siswa *</label><input v-model="siswaForm.nama" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Jenis Kelamin *</label><select v-model="siswaForm.jk" class="form-control"><option value="L">Laki-laki (L)</option><option value="P">Perempuan (P)</option></select></div>
            <div class="form-group"><label class="form-label">Tempat Lahir</label><input v-model="siswaForm.tempat_lahir" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Tanggal Lahir</label><input v-model="siswaForm.tgl_lahir" type="date" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Agama</label><input v-model="siswaForm.agama" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Status Keluarga</label><input v-model="siswaForm.status_keluarga" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Anak Ke</label><input v-model="siswaForm.anak_ke" class="form-control" /></div>
            <div class="form-group"><label class="form-label">No HP</label><input v-model="siswaForm.no_hp" class="form-control" /></div>
            <div class="form-group"><label class="form-label">{{ jMeta.sekolah_asal_label }}</label><input v-model="siswaForm.sekolah_asal" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Tgl Diterima</label><input v-model="siswaForm.tgl_terima" type="date" class="form-control" /></div>
            <div class="form-group">
              <label class="form-label">Tingkat Awal ({{ jMeta.kode }})</label>
              <select v-model="siswaForm.tingkat_awal" class="form-control">
                <option v-for="t in jMeta.tingkat_list" :key="t.value" :value="String(t.value)">{{ t.value }} ({{ t.roman }})</option>
              </select>
            </div>
            <div class="form-group" style="grid-column:span 3;"><label class="form-label">Alamat Siswa</label><input v-model="siswaForm.alamat" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Nama Ayah</label><input v-model="siswaForm.nama_ayah" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Pekerjaan Ayah</label><input v-model="siswaForm.pekerjaan_ayah" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Nama Ibu</label><input v-model="siswaForm.nama_ibu" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Pekerjaan Ibu</label><input v-model="siswaForm.pekerjaan_ibu" class="form-control" /></div>
            <div class="form-group" style="grid-column:span 2;"><label class="form-label">Alamat Orang Tua</label><input v-model="siswaForm.alamat_ortu" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Nama Wali (Opsional)</label><input v-model="siswaForm.nama_wali" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Pekerjaan Wali</label><input v-model="siswaForm.pekerjaan_wali" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Alamat Wali</label><input v-model="siswaForm.alamat_wali" class="form-control" /></div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="siswaModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan Data Siswa</button></div>
        </form>
      </div>
    </div>

    <!-- MODAL IMPORT BULK EXCEL STRICT -->
    <div v-if="importModal.open" class="modal-backdrop" @click.self="importModal.open = false">
      <div class="modal-box modal-lg">
        <div class="modal-header">
          <h3 class="card-title">{{ importModal.mode === 'siswa' ? 'Import Bulk Siswa Excel (Filter Validasi Ketat)' : 'Import Bulk Guru Excel (Filter Validasi Ketat)' }}</h3>
          <button class="btn btn-outline btn-sm" @click="importModal.open = false">Tutup</button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info">
            <strong>Filter Ketat Aktif (All-or-Nothing):</strong>
            Sistem akan memverifikasi ekstensi file (<code>.xlsx/.xls</code>), kecocokan 100% header template MadraPTS,
            format NISN 10 digit, duplikat NIS/NISN, jenis kelamin (<code>L/P</code>), format tanggal (<code>dd-mm-yyyy</code>), dan tingkat {{ jMeta.kode }} (<code>{{ tingkatKodeStr }}</code>).
            Jika ada <strong>1 saja kesalahan</strong>, seluruh import <strong>ditolak otomatis</strong> agar database tetap bersih.
          </div>

          <div v-if="importModal.mode === 'siswa'" class="form-group">
            <label class="form-label">Langsung Masukkan ke Kelas (Opsional)</label>
            <select v-model="importModal.kelasId" class="form-control">
              <option value="">-- Jangan masukkan ke kelas dulu --</option>
              <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Pilih File Excel (.xlsx / .xls) *</label>
            <input type="file" accept=".xlsx,.xls" class="form-control" @change="e => importModal.file = e.target.files?.[0] || null" />
          </div>

          <div v-if="importModal.errors.length" class="alert alert-danger" style="margin-top:12px;">
            <strong>Import DITOLAK! Ditemukan {{ importModal.errors.length }} kesalahan format/data:</strong>
            <div class="table-wrap" style="max-height:240px;overflow-y:auto;margin-top:8px;background:var(--surface);border-radius:8px;border:1px solid var(--border);">
              <table class="data-table">
                <thead><tr><th>Baris</th><th>Kolom</th><th>Field</th><th>Keterangan Error</th></tr></thead>
                <tbody>
                  <tr v-for="(err, i) in importModal.errors" :key="i">
                    <td><strong>Baris {{ err.row }}</strong></td>
                    <td><code>{{ err.column }}</code></td>
                    <td>{{ err.field }}</td>
                    <td style="color:var(--danger-text);">{{ err.message }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <div class="modal-footer" style="padding:12px 0 0;">
            <a :href="apiUrl(importModal.mode === 'siswa' ? '/api/siswa/template' : '/api/master/guru/template')" class="btn btn-outline">Download Template Resmi</a>
            <button type="button" class="btn btn-primary" :disabled="!importModal.file || importModal.uploading" @click="doImport">
              {{ importModal.uploading ? 'Memvalidasi & Mengimpor...' : 'Validasi & Import Sekarang' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL RIWAYAT KELAS SISWA -->
    <div v-if="riwayatModal.open" class="modal-backdrop" @click.self="riwayatModal.open = false">
      <div class="modal-box">
        <div class="modal-header">
          <h3 class="card-title">Riwayat Kelas — {{ riwayatModal.nama }}</h3>
          <button class="btn btn-outline btn-sm" @click="riwayatModal.open = false">Tutup</button>
        </div>
        <div class="modal-body table-wrap">
          <table class="data-table">
            <thead><tr><th>Tahun Ajaran</th><th>Semester</th><th>Kelas</th><th>Jurusan</th></tr></thead>
            <tbody>
              <tr v-for="r in riwayatModal.rows" :key="r.id">
                <td>{{ r.tahun_ajaran_nama }}</td>
                <td>{{ r.semester_nama }}</td>
                <td><strong>{{ r.kelas_nama }}</strong></td>
                <td>{{ r.jurusan }}</td>
              </tr>
              <tr v-if="!riwayatModal.rows.length"><td colspan="4" style="text-align:center;color:var(--muted);">Belum ada riwayat penempatan kelas.</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MODAL GURU -->
    <div v-if="guruModal" class="modal-backdrop" @click.self="guruModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">{{ guruForm.id ? 'Edit Data Guru' : 'Tambah Guru Baru' }}</h3><button class="btn btn-outline btn-sm" @click="guruModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveGuru">
          <div class="grid grid-2">
            <div class="form-group" style="grid-column:span 2;"><label class="form-label">Nama Lengkap &amp; Gelar *</label><input v-model="guruForm.nama" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Username Login *</label><input v-model="guruForm.username" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Password {{ guruForm.id ? '(kosong = tetap)' : '(kosong = 123456)' }}</label><input v-model="guruForm.password" type="password" class="form-control" /></div>
            <div class="form-group"><label class="form-label">NUPTK</label><input v-model="guruForm.nuptk" class="form-control" /></div>
            <div class="form-group"><label class="form-label">NIP</label><input v-model="guruForm.nip" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Jenis Kelamin</label><select v-model="guruForm.jk" class="form-control"><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
            <div class="form-group"><label class="form-label">Pendidikan Terakhir</label><input v-model="guruForm.pendidikan" class="form-control" placeholder="Sarjana (S1)" /></div>
            <div class="form-group"><label class="form-label">Tempat Lahir</label><input v-model="guruForm.tempat_lahir" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Tanggal Lahir</label><input v-model="guruForm.tgl_lahir" type="date" class="form-control" /></div>
            <div class="form-group"><label class="form-label">No HP</label><input v-model="guruForm.hp" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Email</label><input v-model="guruForm.email" class="form-control" /></div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="guruModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan Guru</button></div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, activeJenjang, apiGet, apiPost, apiUpload, apiUrl, hydrateMe, notify } from '../../api';
import SearchInput from '../../components/SearchInput.vue';

const jMeta = computed(() => activeJenjang());
const tingkatKodeStr = computed(() => (jMeta.value.tingkat_list || []).map((t) => t.value).join('/'));

const props = defineProps({ initialTab: { type: String, default: 'siswa' } });
const tab = ref(props.initialTab);
watch(() => props.initialTab, (v) => { tab.value = v; applyIncomingSearch(); loadTab(); });

const kelases = ref([]);
const siswas = ref([]);
const alumnis = ref([]);
const gurus = ref([]);
const filterTingkat = ref('');
const filterKelas = ref('');
const searchQ = ref('');
const alumniSearch = ref('');
const guruSearch = ref('');

const siswaPage = ref(1);
const siswaPerPage = ref(25);
const guruPage = ref(1);
const guruPerPage = ref(25);

const filteredKelases = computed(() =>
  filterTingkat.value ? kelases.value.filter((k) => String(k.tingkat) === String(filterTingkat.value)) : kelases.value
);

const filteredSiswas = computed(() => {
  const q = searchQ.value.trim().toLowerCase();
  return siswas.value.filter((s) => {
    if (filterTingkat.value && !filterKelas.value && String(s.tingkat || '') !== String(filterTingkat.value)) return false;
    if (!q) return true;
    const hay = `${s.nama || ''} ${s.nis_lokal || ''} ${s.nisn || ''} ${s.tempat_lahir || ''} ${s.tgl_lahir || ''} ${s.kelas_nama || ''}`.toLowerCase();
    return hay.includes(q);
  });
});
const siswaTotalPages = computed(() => Math.max(1, Math.ceil(filteredSiswas.value.length / siswaPerPage.value)));
const pagedSiswas = computed(() => {
  const start = (siswaPage.value - 1) * siswaPerPage.value;
  return filteredSiswas.value.slice(start, start + siswaPerPage.value);
});
const siswaRangeStart = computed(() => (filteredSiswas.value.length ? (siswaPage.value - 1) * siswaPerPage.value + 1 : 0));
const siswaRangeEnd = computed(() => Math.min(filteredSiswas.value.length, siswaPage.value * siswaPerPage.value));

const filteredAlumnis = computed(() => {
  const q = alumniSearch.value.trim().toLowerCase();
  if (!q) return alumnis.value;
  return alumnis.value.filter((s) =>
    `${s.nama || ''} ${s.nis_lokal || ''} ${s.nisn || ''} ${s.status || ''} ${s.alasan_mutasi || ''}`.toLowerCase().includes(q)
  );
});

const filteredGurus = computed(() => {
  const q = guruSearch.value.trim().toLowerCase();
  if (!q) return gurus.value;
  return gurus.value.filter((g) =>
    `${g.nama || ''} ${g.username || ''} ${g.nuptk || ''} ${g.nip || ''} ${g.pendidikan || ''} ${g.hp || ''}`.toLowerCase().includes(q)
  );
});
const guruTotalPages = computed(() => Math.max(1, Math.ceil(filteredGurus.value.length / guruPerPage.value)));
const pagedGurus = computed(() => {
  const start = (guruPage.value - 1) * guruPerPage.value;
  return filteredGurus.value.slice(start, start + guruPerPage.value);
});
const guruRangeStart = computed(() => (filteredGurus.value.length ? (guruPage.value - 1) * guruPerPage.value + 1 : 0));
const guruRangeEnd = computed(() => Math.min(filteredGurus.value.length, guruPage.value * guruPerPage.value));

watch([searchQ, filterTingkat, filterKelas], () => { siswaPage.value = 1; });
watch(guruSearch, () => { guruPage.value = 1; });

function onTingkatFilterChange() {
  if (filterKelas.value && filterKelas.value !== 'none') {
    const stillValid = filteredKelases.value.some((k) => String(k.id) === String(filterKelas.value));
    if (!stillValid) filterKelas.value = '';
  }
  loadSiswa();
}

function applyIncomingSearch() {
  const s = appState.pageParams?.search;
  if (!s) return;
  if (tab.value === 'siswa') searchQ.value = s;
  else if (tab.value === 'alumni') alumniSearch.value = s;
  else if (tab.value === 'guru') guruSearch.value = s;
}

const siswaModal = ref(false);
const siswaForm = reactive({});
const guruModal = ref(false);
const guruForm = reactive({});
const riwayatModal = reactive({ open: false, nama: '', rows: [] });
const importModal = reactive({ open: false, mode: 'siswa', kelasId: '', file: null, uploading: false, errors: [] });

async function loadKelas() {
  const k = await apiGet('/api/master/kelas');
  kelases.value = k.data || [];
}
async function loadSiswa() {
  const qs = new URLSearchParams({ status: 'aktif' });
  if (filterKelas.value) qs.set('kelas_id', filterKelas.value);
  const res = await apiGet('/api/siswa?' + qs.toString());
  siswas.value = res.data || [];
}
async function loadAlumni() {
  const res = await apiGet('/api/siswa?status=alumni');
  alumnis.value = res.data || [];
}
async function loadGuru() {
  const res = await apiGet('/api/master/guru');
  gurus.value = res.data || [];
}
async function loadTab() {
  await loadKelas();
  if (tab.value === 'siswa') await loadSiswa();
  else if (tab.value === 'alumni') await loadAlumni();
  else await loadGuru();
}

function openSiswaModal(s = null) {
  Object.assign(siswaForm, s ? { ...s, kelas_id: s.kelas_id || '' } : {
    id: 0, nis_lokal: '', nisn: '', nama: '', jk: 'L', kelas_id: filterKelas.value !== 'none' ? filterKelas.value : '',
    tempat_lahir: '', tgl_lahir: '', alamat: '', agama: 'Islam', status_keluarga: 'Anak Kandung', anak_ke: '',
    no_hp: '', sekolah_asal: '', tgl_terima: '', tingkat_awal: String(jMeta.value.tingkat_default),
    nama_ayah: '', nama_ibu: '', pekerjaan_ayah: '', pekerjaan_ibu: '', alamat_ortu: '', nama_wali: '', pekerjaan_wali: '', alamat_wali: '',
  });
  siswaModal.value = true;
}
async function saveSiswa() {
  await apiPost('/api/siswa', siswaForm);
  siswaModal.value = false;
  notify('Data siswa berhasil disimpan.');
  await loadSiswa();
}
async function mutasiSiswa(s) {
  const alasan = prompt(`Masukkan alasan mutasi/keluar untuk ${s.nama}:`, 'Pindah Sekolah');
  if (alasan === null) return;
  await apiPost('/api/siswa/mutasi', { id: s.id, status: 'mutasi', alasan });
  notify('Siswa dipindahkan ke data mutasi/alumni.');
  await loadSiswa();
}
async function batalMutasi(id) {
  await apiPost('/api/siswa/batal-mutasi', { id });
  notify('Siswa diaktifkan kembali.');
  await loadAlumni();
}
async function delSiswa(id) {
  if (!confirm('Hapus permanen siswa ini?')) return;
  await apiPost('/api/siswa/delete', { id });
  notify('Data siswa dihapus.');
  await loadTab();
}
async function openRiwayat(s) {
  riwayatModal.nama = s.nama;
  riwayatModal.rows = [];
  riwayatModal.open = true;
  const res = await apiGet(`/api/siswa/riwayat?siswa_id=${s.id}`);
  riwayatModal.rows = res.data || [];
}

function openImportSiswa() {
  Object.assign(importModal, { open: true, mode: 'siswa', kelasId: filterKelas.value !== 'none' ? filterKelas.value : '', file: null, uploading: false, errors: [] });
}
function openImportGuru() {
  Object.assign(importModal, { open: true, mode: 'guru', kelasId: '', file: null, uploading: false, errors: [] });
}
async function doImport() {
  if (!importModal.file) return;
  importModal.uploading = true;
  importModal.errors = [];
  const fd = new FormData();
  fd.append('file', importModal.file);
  if (importModal.mode === 'siswa' && importModal.kelasId) fd.append('kelas_id', importModal.kelasId);
  try {
    const url = importModal.mode === 'siswa' ? '/api/siswa/import' : '/api/master/guru/import';
    const res = await apiUpload(url, fd);
    notify(res.message);
    importModal.open = false;
    await loadTab();
  } catch (e) {
    importModal.errors = e.errors || [{ row: 0, column: '-', field: 'File', message: e.message }];
  } finally {
    importModal.uploading = false;
  }
}

function openGuruModal(g = null) {
  Object.assign(guruForm, g ? { ...g, password: '' } : { id: 0, nama: '', username: '', password: '', nuptk: '', nip: '', jk: 'L', tempat_lahir: '', tgl_lahir: '', pendidikan: '', hp: '', email: '' });
  guruModal.value = true;
}
async function saveGuru() {
  await apiPost('/api/master/guru', guruForm);
  guruModal.value = false;
  notify('Data guru disimpan.');
  await loadGuru();
}
async function toggleGuru(id) {
  await apiPost('/api/master/guru/toggle', { id });
  await loadGuru();
}
async function delGuru(id) {
  if (!confirm('Hapus data guru ini?')) return;
  await apiPost('/api/master/guru/delete', { id });
  notify('Data guru dihapus.');
  await loadGuru();
}
async function masukSebagai(g) {
  const res = await apiPost('/api/auth/impersonate', { guru_id: g.id });
  hydrateMe(res.data);
  appState.activePage = 'dashboard';
  notify(`Sekarang Anda masuk sebagai Guru: ${g.nama}`);
}

onMounted(() => {
  applyIncomingSearch();
  loadTab();
});
watch(() => appState.pageParams?.search, applyIncomingSearch);
watch(() => appState.semesterAktif?.id, loadTab);
</script>
