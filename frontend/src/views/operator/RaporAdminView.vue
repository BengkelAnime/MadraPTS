<template>
  <div @click="openMenuId = null">
    <div class="tabs">
      <button :class="['tab-btn', tab === 'cetak' ? 'active' : '']" @click="tab = 'cetak'">Cetak Rapor Siswa</button>
      <button :class="['tab-btn', tab === 'status' ? 'active' : '']" @click="tab = 'status'; loadStatus()">Status &amp; Progres Nilai</button>
      <button :class="['tab-btn', tab === 'kkm' ? 'active' : '']" @click="tab = 'kkm'; loadKkm()">KKM Tingkat / KKTP</button>
      <button :class="['tab-btn', tab === 'ekskul' ? 'active' : '']" @click="tab = 'ekskul'; loadEkskul()">Data Ekstrakurikuler</button>
    </div>

    <!-- ==================== TAB CETAK RAPOR SISWA (PERSIS IMAGES 8 & 9) ==================== -->
    <div v-if="tab === 'cetak'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Cetak Rapor Siswa — Penilaian Tengah Semester</h3>
          <div class="card-sub">Pilih tingkat &amp; kelas, lalu cetak satuan, batch 1 kelas, dengan/tanpa sampul, identitas, atau legger</div>
        </div>
        <div v-if="selectedKelasId" class="btn-row">
          <button class="btn btn-indigo btn-sm" @click="openPrint(0, 'rapor')">🖨️ Semua Rapor</button>
          <button class="btn btn-sky btn-sm" @click="openPrint(0, 'nilai')">🖨️ Semua Nilai</button>
          <button class="btn btn-warning btn-sm" @click="openPrint(0, 'sampul')">🖨️ Sampul</button>
          <button class="btn btn-dark btn-sm" @click="openPrint(0, 'identitas')">🖨️ Identitas</button>
          <button class="btn btn-danger btn-sm" @click="openPrint(0, 'legger')">📄 Legger PDF</button>
          <a :href="apiUrl('/api/cetak/legger-excel?kelas_id=' + selectedKelasId)" class="btn btn-primary btn-sm">📊 Legger Excel</a>
        </div>
      </div>

      <div class="card-body">
        <div class="grid grid-3" style="margin-bottom:14px;">
          <div class="form-group" style="margin:0;">
            <label class="form-label">Tingkat ({{ jMeta.kode }})</label>
            <select v-model="filterTingkat" class="form-control" @change="onTingkatChange">
              <option value="">-- Semua Tingkat --</option>
              <option v-for="t in jMeta.tingkat_list" :key="t.value" :value="String(t.value)">{{ t.roman }} (Kelas {{ t.value }})</option>
            </select>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Kelas</label>
            <select v-model="selectedKelasId" class="form-control" @change="loadKelasCetak">
              <option value="">-- Pilih Kelas --</option>
              <option v-for="k in filteredKelases" :key="k.id" :value="k.id">{{ k.nama }} ({{ Number(k.kurikulum_id) === 1 ? 'K13' : 'Kurmer' }})</option>
            </select>
          </div>
          <div class="form-group" style="margin:0;">
            <label class="form-label">Cari Siswa &amp; Opsi Sampul</label>
            <div class="btn-row">
              <SearchInput v-model="searchSiswa" placeholder="Cari nama / NISN..." width="180px" style="flex:1;" />
              <label style="font-size:12px;display:flex;align-items:center;gap:4px;white-space:nowrap;cursor:pointer;">
                <input type="checkbox" v-model="includeSampul" /> +Sampul
              </label>
            </div>
          </div>
        </div>

        <div v-if="!selectedKelasId" class="alert alert-info">Pilih kelas terlebih dahulu untuk menampilkan daftar siswa &amp; tombol cetak rapor.</div>
        <div v-else class="table-wrap" style="overflow:visible;">
          <table class="data-table">
            <thead>
              <tr>
                <th style="width:45px;">#</th>
                <th>NISN</th>
                <th>Nama</th>
                <th style="width:55px;">L/P</th>
                <th>Rata-Rata</th>
                <th style="width:65px;">Rank</th>
                <th style="width:270px;">Aksi Cetak</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(r, idx) in filteredRows" :key="r.id">
                <td>{{ idx + 1 }}</td>
                <td>{{ r.nisn || r.nis_lokal }}</td>
                <td><strong>{{ r.nama }}</strong></td>
                <td>{{ r.jk }}</td>
                <td><strong>{{ r.rata_rata }}</strong></td>
                <td><span class="badge badge-blue">#{{ r.peringkat }}</span></td>
                <td>
                  <div class="btn-row" style="flex-wrap:nowrap;">
                    <button class="btn btn-danger btn-sm" @click="openPrint(r.id, 'nilai')">Nilai</button>
                    <button class="btn btn-sky btn-sm" @click="openPrint(r.id, 'rapor')">Rapor</button>
                    <button class="btn btn-indigo btn-sm" @click="openPrint(r.id, 'rekap')">Rekap</button>
                    <div class="action-dropdown" @click.stop>
                      <button class="btn btn-warning btn-sm" @click="openMenuId = openMenuId === r.id ? null : r.id">☰ ▾</button>
                      <div v-if="openMenuId === r.id" class="action-dropdown-menu">
                        <button class="action-dropdown-item" @click="openMenuId = null; openPrint(r.id, 'sampul')">🖨️ Sampul</button>
                        <button class="action-dropdown-item" @click="openMenuId = null; openPrint(r.id, 'identitas')">🖨️ Identitas</button>
                        <button class="action-dropdown-item" @click="openMenuId = null; openPrint(r.id, 'lampiran')">🖨️ Lampiran</button>
                      </div>
                    </div>
                  </div>
                </td>
              </tr>
              <tr v-if="!filteredRows.length">
                <td colspan="7" style="text-align:center;color:var(--muted);padding:20px;">Tidak ada siswa ditemukan di kelas ini.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ==================== TAB STATUS & PROGRES NILAI ==================== -->
    <div v-if="tab === 'status'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Monitoring Progres Pengerjaan &amp; Pengumpulan Nilai</h3>
          <div class="card-sub">Pantau progres setiap mata pelajaran dan guru pengampu, serta kunci/buka nilai</div>
        </div>
        <div class="btn-row">
          <select v-model="statusKelasFilter" class="form-control form-control-sm" style="width:170px;" @change="loadStatus">
            <option value="">-- Semua Kelas --</option>
            <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
          </select>
          <SearchInput v-model="statusGuruSearch" placeholder="Filter guru / mapel / kelas..." width="220px" />
        </div>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Kelas</th><th>Mata Pelajaran</th><th>Guru Pengampu</th><th>Progres Siswa</th><th>Kirim PTS</th><th>Keterampilan</th><th>Kunci</th></tr></thead>
          <tbody>
            <tr v-for="s in filteredStatusRows" :key="s.ajar_id">
              <td><strong>{{ s.kelas_nama }}</strong></td>
              <td>{{ s.mapel_nama }}</td>
              <td>{{ s.guru_nama }}</td>
              <td style="min-width:140px;">
                <div style="display:flex;justify-content:space-between;font-size:11.5px;margin-bottom:3px;">
                  <span>{{ s.siswa_dinilai }} / {{ s.total_siswa }}</span>
                  <strong>{{ pct(s.siswa_dinilai, s.total_siswa) }}%</strong>
                </div>
                <div class="progress-track">
                  <div class="progress-fill" :style="{ width: pct(s.siswa_dinilai, s.total_siswa) + '%' }"></div>
                </div>
              </td>
              <td><span :class="['badge', Number(s.kirim_pengetahuan) ? 'badge-green' : 'badge-amber']">{{ Number(s.kirim_pengetahuan) ? 'Terkirim' : 'Draft' }}</span></td>
              <td>
                <span v-if="Number(s.kurikulum_id) === 1" :class="['badge', Number(s.kirim_keterampilan) ? 'badge-green' : 'badge-amber']">{{ Number(s.kirim_keterampilan) ? 'Terkirim' : 'Draft' }}</span>
                <span v-else class="badge badge-gray">Kurmer</span>
              </td>
              <td>
                <button :class="['btn btn-sm', Number(s.lock_nilai) ? 'btn-danger' : 'btn-outline']" @click="toggleLock(s.ajar_id)">
                  {{ Number(s.lock_nilai) ? 'Terkunci' : 'Terbuka' }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ==================== TAB KKM TINGKAT / KKTP ==================== -->
    <div v-if="tab === 'kkm'" class="card">
      <div class="card-header">
        <div class="btn-row">
          <h3 class="card-title">Pengaturan KKM / KKTP &amp; Batas Predikat</h3>
          <select v-model.number="kkmTingkat" class="form-control form-control-sm" style="width:170px;" @change="loadKkm">
            <option v-for="t in jMeta.tingkat_list" :key="t.value" :value="t.value">Tingkat {{ t.value }} ({{ t.roman }})</option>
          </select>
        </div>
        <button class="btn btn-indigo btn-sm" @click="saveKkm">Simpan KKM Tingkat {{ kkmTingkat }}</button>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Kode</th><th>Mata Pelajaran</th><th>Kelompok</th><th style="width:100px;">KKM/KKTP</th><th style="width:110px;">Min A</th><th style="width:110px;">Min B</th><th style="width:110px;">Min C</th></tr></thead>
          <tbody>
            <tr v-for="row in kkmRows" :key="row.mapel_id">
              <td><strong>{{ row.kode }}</strong></td>
              <td>{{ row.mapel_nama }}</td>
              <td>{{ row.kelompok }}</td>
              <td><input v-model.number="row.kkm" type="number" min="1" max="100" class="form-control form-control-sm" /></td>
              <td><input v-model.number="row.predikat_a" type="number" min="1" max="100" class="form-control form-control-sm" /></td>
              <td><input v-model.number="row.predikat_b" type="number" min="1" max="100" class="form-control form-control-sm" /></td>
              <td><input v-model.number="row.predikat_c" type="number" min="1" max="100" class="form-control form-control-sm" /></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ==================== TAB DATA EKSTRAKURIKULER (PERSIS IMAGE 7 + EXCEL IMPORT) ==================== -->
    <div v-if="tab === 'ekskul'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Data Ekstrakurikuler</h3>
          <div class="card-sub">Kelola ekstrakurikuler, pilih pembina langsung di tabel, atau import massal dari Template Excel</div>
        </div>
        <div class="btn-row">
          <SearchInput v-model="ekskulSearch" placeholder="Cari ekskul / pembina..." width="210px" />
          <a :href="apiUrl('/api/master/ekskul/template')" class="btn btn-outline btn-sm">Template Excel</a>
          <button class="btn btn-accent btn-sm" @click="ekskulImport.open = true; ekskulImport.errors = []">Import Excel Ekskul</button>
          <button class="btn btn-indigo btn-sm" @click="openEkskulModal()">+ Tambah</button>
        </div>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th style="width:55px;">No</th><th>Nama Ekstra</th><th>Pembina (Ubah Langsung)</th><th>Peserta</th><th style="width:150px;">Aksi</th></tr></thead>
          <tbody>
            <tr v-for="(e, idx) in filteredEkskuls" :key="e.id">
              <td>{{ idx + 1 }}</td>
              <td><strong>{{ e.nama }}</strong></td>
              <td>
                <select
                  :value="e.pembina_guru_id || ''"
                  class="form-control form-control-sm"
                  style="max-width:280px;"
                  @change="ev => quickChangePembina(e, ev.target.value)"
                >
                  <option value="">-- Pilih Guru Pembina --</option>
                  <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
                </select>
              </td>
              <td>{{ e.jumlah_peserta }} siswa</td>
              <td class="btn-row">
                <button class="btn btn-indigo btn-sm" @click="openEkskulModal(e)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="delEkskul(e.id)">Del</button>
              </td>
            </tr>
            <tr v-if="!ekskuls.length">
              <td colspan="5" style="text-align:center;color:var(--muted);padding:20px;">Belum ada data ekstrakurikuler.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL TAMBAH / EDIT EKSTRAKURIKULER -->
    <div v-if="ekskulModal" class="modal-backdrop" @click.self="ekskulModal = false">
      <div class="modal-box" style="max-width:480px;">
        <div class="modal-header"><h3 class="card-title">{{ ekskulForm.id ? 'Edit Ekstrakurikuler' : 'Tambah Ekstrakurikuler' }}</h3><button class="btn btn-outline btn-sm" @click="ekskulModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveEkskul">
          <div class="form-group"><label class="form-label">Nama Ekstrakurikuler *</label><input v-model="ekskulForm.nama" class="form-control" required /></div>
          <div class="form-group">
            <label class="form-label">Guru Pembina</label>
            <select v-model="ekskulForm.pembina_guru_id" class="form-control">
              <option value="">-- Pilih Guru Pembina --</option>
              <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
            </select>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="ekskulModal = false">Batal</button><button type="submit" class="btn btn-indigo">Simpan</button></div>
        </form>
      </div>
    </div>

    <!-- MODAL IMPORT EXCEL MASTER EKSTRAKURIKULER -->
    <div v-if="ekskulImport.open" class="modal-backdrop" @click.self="ekskulImport.open = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">Import Data Ekstrakurikuler (Excel Strict)</h3><button class="btn btn-outline btn-sm" @click="ekskulImport.open = false">Tutup</button></div>
        <div class="modal-body">
          <div class="alert alert-info">Gunakan Template Excel resmi (kolom: <code>No</code>, <code>Nama Ekstrakurikuler</code>, <code>Username Pembina (Opsional)</code>). Format salah otomatis ditolak.</div>
          <div class="form-group"><input type="file" accept=".xlsx,.xls" class="form-control" @change="e => ekskulImport.file = e.target.files?.[0] || null" /></div>
          <div v-if="ekskulImport.errors.length" class="alert alert-danger">
            <strong>Import DITOLAK:</strong>
            <ul style="margin:6px 0 0 18px;padding:0;font-size:12px;">
              <li v-for="(er, i) in ekskulImport.errors" :key="i">Baris {{ er.row }} [{{ er.column }}]: {{ er.message }}</li>
            </ul>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;">
            <a :href="apiUrl('/api/master/ekskul/template')" class="btn btn-outline">Download Template</a>
            <button class="btn btn-indigo" :disabled="!ekskulImport.file" @click="doImportEkskul">Validasi &amp; Import</button>
          </div>
        </div>
      </div>
    </div>

    <RaporPrintModal
      v-if="printState.open"
      :kelas-id="printState.kelasId"
      :siswa-id="printState.siswaId"
      :mode="printState.mode"
      :include-sampul="includeSampul"
      @close="printState.open = false"
    />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, activeJenjang, apiGet, apiPost, apiUpload, apiUrl, notify } from '../../api';
import RaporPrintModal from '../../components/RaporPrintModal.vue';
import SearchInput from '../../components/SearchInput.vue';

const props = defineProps({ initialTab: { type: String, default: 'cetak' } });
const tab = ref(props.initialTab);
watch(() => props.initialTab, (v) => { tab.value = v; applyIncomingSearch(); });

const jMeta = computed(() => activeJenjang());

const kelases = ref([]);
const gurus = ref([]);
const filterTingkat = ref('');
const selectedKelasId = ref('');
const searchSiswa = ref('');
const includeSampul = ref(false);
const openMenuId = ref(null);
const legger = reactive({ mapels: [], rows: [] });

const statusKelasFilter = ref('');
const statusGuruSearch = ref('');
const statusRows = ref([]);
const kkmTingkat = ref(activeJenjang().tingkat_default);
const kkmRows = ref([]);

const ekskuls = ref([]);
const ekskulSearch = ref('');
const ekskulModal = ref(false);
const ekskulForm = reactive({ id: 0, nama: '', pembina_guru_id: '' });
const ekskulImport = reactive({ open: false, file: null, errors: [] });

const filteredEkskuls = computed(() => {
  const q = ekskulSearch.value.trim().toLowerCase();
  if (!q) return ekskuls.value;
  return ekskuls.value.filter((e) =>
    `${e.nama || ''} ${e.pembina_nama || ''}`.toLowerCase().includes(q)
  );
});

function applyIncomingSearch() {
  const s = appState.pageParams?.search;
  if (!s) return;
  if (tab.value === 'ekskul') ekskulSearch.value = s;
  else if (tab.value === 'cetak') searchSiswa.value = s;
  else if (tab.value === 'status') statusGuruSearch.value = s;
}

const printState = reactive({ open: false, kelasId: 0, siswaId: 0, mode: 'rapor' });

const pct = (a, b) => (Number(b) > 0 ? Math.min(100, Math.round((Number(a) / Number(b)) * 100)) : 0);

const filteredKelases = computed(() =>
  filterTingkat.value ? kelases.value.filter((k) => String(k.tingkat) === String(filterTingkat.value)) : kelases.value
);

const filteredRows = computed(() => {
  const q = searchSiswa.value.trim().toLowerCase();
  if (!q) return legger.rows;
  return legger.rows.filter((r) => (r.nama || '').toLowerCase().includes(q) || (r.nisn || '').includes(q) || (r.nis_lokal || '').includes(q));
});

const filteredStatusRows = computed(() => {
  const q = statusGuruSearch.value.trim().toLowerCase();
  if (!q) return statusRows.value;
  return statusRows.value.filter((s) =>
    `${s.guru_nama || ''} ${s.mapel_nama || ''} ${s.kelas_nama || ''}`.toLowerCase().includes(q)
  );
});

function onTingkatChange() {
  if (filteredKelases.value.length) {
    selectedKelasId.value = filteredKelases.value[0].id;
    loadKelasCetak();
  } else {
    selectedKelasId.value = '';
    legger.rows = [];
  }
}

async function loadBase() {
  const [k, g] = await Promise.all([apiGet('/api/master/kelas'), apiGet('/api/master/guru')]);
  kelases.value = k.data || [];
  gurus.value = g.data || [];
  if (!selectedKelasId.value && kelases.value.length) {
    selectedKelasId.value = kelases.value[0].id;
    await loadKelasCetak();
  }
  await Promise.all([loadStatus(), loadKkm(), loadEkskul()]);
}

async function loadKelasCetak() {
  if (!selectedKelasId.value) return;
  const res = await apiGet(`/api/cetak/legger?kelas_id=${selectedKelasId.value}`);
  legger.mapels = res.data.mapels || [];
  legger.rows = res.data.rows || [];
}

async function loadStatus() {
  const q = statusKelasFilter.value ? `?kelas_id=${statusKelasFilter.value}` : '';
  const res = await apiGet('/api/cetak/status-nilai' + q);
  statusRows.value = res.data || [];
}

async function toggleLock(ajarId) {
  await apiPost('/api/master/ajar/lock', { ajar_id: ajarId });
  notify('Status kunci nilai diperbarui.');
  await loadStatus();
}

async function loadKkm() {
  const res = await apiGet(`/api/master/kkm?tingkat=${kkmTingkat.value}`);
  kkmRows.value = res.data || [];
}

async function saveKkm() {
  await apiPost('/api/master/kkm', { tingkat: kkmTingkat.value, items: kkmRows.value });
  notify(`KKM Tingkat ${kkmTingkat.value} disimpan.`);
}

async function loadEkskul() {
  const res = await apiGet('/api/master/ekskul');
  ekskuls.value = res.data || [];
}

function openEkskulModal(e = null) {
  Object.assign(ekskulForm, e ? { id: e.id, nama: e.nama, pembina_guru_id: e.pembina_guru_id || '' } : { id: 0, nama: '', pembina_guru_id: '' });
  ekskulModal.value = true;
}

async function saveEkskul() {
  await apiPost('/api/master/ekskul', ekskulForm);
  ekskulModal.value = false;
  notify('Ekstrakurikuler disimpan.');
  await loadEkskul();
}

async function quickChangePembina(e, guruId) {
  await apiPost('/api/master/ekskul', { id: e.id, nama: e.nama, pembina_guru_id: guruId || '' });
  notify(`Pembina ${e.nama} diperbarui.`);
  await loadEkskul();
}

async function delEkskul(id) {
  if (!confirm('Hapus ekstrakurikuler ini?')) return;
  await apiPost('/api/master/ekskul/delete', { id });
  await loadEkskul();
}

async function doImportEkskul() {
  const fd = new FormData();
  fd.append('file', ekskulImport.file);
  try {
    const res = await apiUpload('/api/master/ekskul/import', fd);
    notify(res.message);
    ekskulImport.open = false;
    await loadEkskul();
  } catch (e) {
    ekskulImport.errors = e.errors || [{ row: 0, column: '-', message: e.message }];
  }
}

function openPrint(siswaId, mode) {
  printState.kelasId = Number(selectedKelasId.value);
  printState.siswaId = Number(siswaId);
  printState.mode = mode;
  printState.open = true;
}

onMounted(() => {
  applyIncomingSearch();
  loadBase();
});
watch(() => appState.pageParams?.search, applyIncomingSearch);
watch(() => appState.semesterAktif?.id, loadBase);
</script>
