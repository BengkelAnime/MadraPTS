<template>
  <div>
    <div class="tabs">
      <button :class="['tab-btn', tab === 'mapel' ? 'active' : '']" @click="tab = 'mapel'">Mata Pelajaran {{ jMeta.kode }}</button>
      <button :class="['tab-btn', tab === 'kelas' ? 'active' : '']" @click="tab = 'kelas'">Kelas / Rombel</button>
      <button :class="['tab-btn', tab === 'ajar' ? 'active' : '']" @click="tab = 'ajar'">Pembagian Mengajar</button>
      <button :class="['tab-btn', tab === 'siklus' ? 'active' : '']" @click="tab = 'siklus'">Pindah Kelas / Semester / Naik Kelas</button>
    </div>

    <!-- TAB MAPEL -->
    <div v-if="tab === 'mapel'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Master Mata Pelajaran {{ jMeta.nama_lengkap }} (K13 &amp; Kurikulum Merdeka)</h3>
          <div style="font-size:12px;color:var(--muted);">Semua mapel dapat diedit, ditambah, dihapus, atau diatur urutannya di rapor secara mandiri.</div>
        </div>
        <div class="btn-row">
          <SearchInput v-model="mapelSearch" placeholder="Cari mapel / kode / kelompok..." width="240px" />
          <button class="btn btn-primary btn-sm" @click="openMapelModal()">+ Tambah Mapel</button>
        </div>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Urut</th><th>Kode</th><th>Nama Mapel</th><th>Kelompok</th><th>Kurikulum</th><th>KKM</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <tr v-for="(m, idx) in filteredMapels" :key="m.id">
              <td>
                <div class="btn-row">
                  <button class="btn btn-outline btn-sm" :disabled="Boolean(mapelSearch.trim()) || idx === 0" @click="moveMapel(m.id, 'up')">&uarr;</button>
                  <button class="btn btn-outline btn-sm" :disabled="Boolean(mapelSearch.trim()) || idx === filteredMapels.length - 1" @click="moveMapel(m.id, 'down')">&darr;</button>
                </div>
              </td>
              <td><strong>{{ m.kode }}</strong></td>
              <td>{{ m.nama }} <span style="color:var(--muted);font-size:11.5px;">({{ m.nama_singkat }})</span></td>
              <td><span class="badge badge-gray">{{ m.kelompok }}</span> {{ m.sub_kelompok }}</td>
              <td>
                <span v-if="Number(m.kurikulum_id) === 0" class="badge badge-green">K13 &amp; Kurmer</span>
                <span v-else-if="Number(m.kurikulum_id) === 1" class="badge badge-blue">Khusus K13</span>
                <span v-else class="badge badge-amber">Khusus Kurmer</span>
              </td>
              <td>{{ m.kkm_default }}</td>
              <td class="btn-row">
                <button class="btn btn-outline btn-sm" @click="openMapelModal(m)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="delMapel(m.id)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB KELAS -->
    <div v-if="tab === 'kelas'" class="card">
      <div class="card-header">
        <h3 class="card-title">Daftar Kelas / Rombel {{ jMeta.kode }} ({{ tingkatRangeLabel }})</h3>
        <div class="btn-row">
          <SearchInput v-model="kelasSearch" placeholder="Cari kelas / wali kelas..." width="220px" />
          <button class="btn btn-outline btn-sm" @click="openBatchModal">+ Buat Banyak Kelas</button>
          <button class="btn btn-primary btn-sm" @click="openKelasModal()">+ Tambah Kelas</button>
        </div>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Nama Kelas</th><th>Tingkat</th><th v-if="jMeta.has_jurusan">Jurusan</th><th>Fase</th><th>Kurikulum</th><th>Wali Kelas</th><th>Siswa</th><th>Mapel</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <tr v-for="k in filteredKelases" :key="k.id">
              <td><strong>{{ k.nama }}</strong></td>
              <td>Kelas {{ k.tingkat }}</td>
              <td v-if="jMeta.has_jurusan">{{ k.jurusan || 'Umum' }}</td>
              <td><span class="badge badge-gray">Fase {{ faseFor(k.tingkat) }}</span></td>
              <td>
                <span :class="['badge', Number(k.kurikulum_id) === 1 ? 'badge-blue' : 'badge-green']">
                  {{ Number(k.kurikulum_id) === 1 ? 'Kurikulum 2013' : 'Kurikulum Merdeka' }}
                </span>
              </td>
              <td>{{ k.walas_nama || '-' }}</td>
              <td>{{ k.jumlah_siswa }}</td>
              <td>{{ k.jumlah_mapel }}</td>
              <td class="btn-row">
                <button class="btn btn-outline btn-sm" @click="openKelasModal(k)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="delKelas(k.id)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB MENGAJAR (AJAR) -->
    <div v-if="tab === 'ajar'" class="card">
      <div class="card-header">
        <div class="btn-row">
          <h3 class="card-title">Pembagian Mengajar Guru</h3>
          <select v-model="filterKelasAjar" class="form-control form-control-sm" style="width:190px;" @change="loadAjar">
            <option value="">-- Semua Kelas --</option>
            <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }} ({{ Number(k.kurikulum_id) === 1 ? 'K13' : 'Kurmer' }})</option>
          </select>
          <SearchInput v-model="ajarSearch" placeholder="Cari mapel / guru / kelas..." width="230px" />
        </div>
        <button class="btn btn-primary btn-sm" @click="openAjarModal()">+ Tugaskan Guru Mapel</button>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Kelas</th><th>Mata Pelajaran</th><th>Guru Pengampu</th><th>JTM</th><th>KKM</th><th>Bobot (Harian:PTS)</th><th>Status</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <tr v-for="a in filteredAjars" :key="a.id">
              <td><strong>{{ a.kelas_nama }}</strong></td>
              <td>{{ a.mapel_nama }}</td>
              <td>{{ a.guru_nama }}</td>
              <td>{{ a.jtm }} JP</td>
              <td>{{ a.kkm }}</td>
              <td>{{ a.bobot_harian }}% : {{ a.bobot_pts }}%</td>
              <td>
                <span :class="['badge', Number(a.kirim_pengetahuan) ? 'badge-green' : 'badge-amber']">
                  {{ Number(a.kirim_pengetahuan) ? 'Terkirim' : 'Draft' }}
                </span>
                <span v-if="Number(a.lock_nilai)" class="badge badge-red" style="margin-left:4px;">Terkunci</span>
              </td>
              <td class="btn-row">
                <button class="btn btn-outline btn-sm" @click="openAjarModal(a)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="delAjar(a.id)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- TAB SIKLUS AKADEMIK -->
    <div v-if="tab === 'siklus'" class="grid grid-2">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Pindah Kelas / Naik Kelas / Luluskan Kelas {{ jMeta.tingkat_lulus }}</h3></div>
        <div class="card-body">
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Dari Kelas (Asal)</label>
              <select v-model="siklus.asal" class="form-control" @change="loadSiswaSiklus">
                <option value="">-- Pilih Kelas Asal --</option>
                <option value="none">Belum Masuk Kelas</option>
                <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Aksi &amp; Kelas Tujuan</label>
              <select v-model="siklus.tujuan" class="form-control">
                <option value="">-- Pilih Kelas Tujuan --</option>
                <option value="LULUS">Luluskan ke Data Alumni (Khusus Tingkat Akhir Kelas {{ jMeta.tingkat_lulus }})</option>
                <option v-for="k in kelases" :key="k.id" :value="k.id">Pindah / Naik ke: {{ k.nama }}</option>
              </select>
            </div>
          </div>

          <div v-if="siklusSiswa.length" style="max-height:280px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:8px;margin-bottom:12px;">
            <label style="display:flex;gap:8px;font-weight:700;padding-bottom:6px;border-bottom:1px solid var(--border);">
              <input type="checkbox" :checked="selectedSiklus.length === siklusSiswa.length" @change="toggleAllSiklus" />
              Pilih Semua ({{ siklusSiswa.length }} siswa)
            </label>
            <label v-for="s in siklusSiswa" :key="s.id" style="display:flex;gap:8px;padding:4px 0;">
              <input type="checkbox" :value="s.id" v-model="selectedSiklus" />
              <span>{{ s.nama }} <small style="color:var(--muted);">({{ s.nis_lokal }})</small></span>
            </label>
          </div>
          <button class="btn btn-primary" :disabled="!selectedSiklus.length || !siklus.tujuan" @click="prosesSiklus">
            Proses {{ selectedSiklus.length }} Siswa Terpilih
          </button>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title">Salin Semester (Pindah Semester)</h3></div>
        <div class="card-body">
          <div class="alert alert-info">
            Salin seluruh kelas, penempatan siswa, dan jadwal mengajar dari semester sebelumnya ke semester aktif sekarang
            (<strong>{{ appState.semesterAktif?.nama }} {{ appState.semesterAktif?.tahun_ajaran_nama }}</strong>).
          </div>
          <div class="form-group">
            <label class="form-label">Pilih Semester Sumber</label>
            <select v-model="sourceSemId" class="form-control">
              <option value="">-- Pilih Semester Sumber --</option>
              <option v-for="s in appState.semesters.filter(x => x.id !== appState.semesterAktif?.id)" :key="s.id" :value="s.id">
                Semester {{ s.nama }} {{ s.tahun_ajaran_nama }}
              </option>
            </select>
          </div>
          <button class="btn btn-primary" :disabled="!sourceSemId" @click="prosesPindahSemester">Salin ke Semester Aktif</button>
        </div>
      </div>
    </div>

    <!-- MODAL MAPEL -->
    <div v-if="mapelModal" class="modal-backdrop" @click.self="mapelModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">{{ mapelForm.id ? 'Edit Mapel' : `Tambah Mata Pelajaran ${jMeta.kode}` }}</h3><button class="btn btn-outline btn-sm" @click="mapelModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveMapel">
          <div class="grid grid-2">
            <div class="form-group"><label class="form-label">Kode Mapel *</label><input v-model="mapelForm.kode" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Nama Singkat (Legger)</label><input v-model="mapelForm.nama_singkat" class="form-control" /></div>
            <div class="form-group" style="grid-column:span 2;"><label class="form-label">Nama Mata Pelajaran *</label><input v-model="mapelForm.nama" class="form-control" required /></div>
            <div class="form-group">
              <label class="form-label">Kelompok Mapel</label>
              <select v-model="mapelForm.kelompok" class="form-control">
                <option value="A">Kelompok A (PAI &amp; Umum)</option>
                <option value="B">Kelompok B (Umum)</option>
                <option v-if="jMeta.has_jurusan" value="C">Kelompok C (Peminatan / Pilihan MA)</option>
                <option value="MULOK">Muatan Lokal</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Sub Kelompok</label><input v-model="mapelForm.sub_kelompok" class="form-control" :placeholder="jMeta.has_jurusan ? 'contoh: Peminatan MIPA' : 'contoh: Umum / Muatan Lokal'" /></div>
            <div class="form-group">
              <label class="form-label">Berlaku di Kurikulum</label>
              <select v-model.number="mapelForm.kurikulum_id" class="form-control">
                <option :value="0">K13 &amp; Kurikulum Merdeka</option>
                <option :value="1">Khusus Kurikulum 2013</option>
                <option :value="2">Khusus Kurikulum Merdeka</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">KKM / KKTP Default</label><input v-model.number="mapelForm.kkm_default" type="number" min="1" max="100" class="form-control" /></div>
          </div>
          <div class="form-group">
            <label><input type="checkbox" :true-value="1" :false-value="0" v-model="mapelForm.jenis_nilai" /> Mapel memiliki penilaian Sikap khusus (PAI / PPKn K13)</label>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="mapelModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
      </div>
    </div>

    <!-- MODAL KELAS -->
    <div v-if="kelasModal" class="modal-backdrop" @click.self="kelasModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">{{ kelasForm.id ? 'Edit Kelas' : `Tambah Kelas ${jMeta.kode}` }}</h3><button class="btn btn-outline btn-sm" @click="kelasModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveKelas">
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Tingkat {{ jMeta.kode }} *</label>
              <select v-model.number="kelasForm.tingkat" class="form-control">
                <option v-for="t in jMeta.tingkat_list" :key="t.value" :value="t.value">{{ t.label }}</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Nama Rombel *</label><input v-model="kelasForm.nama" class="form-control" :placeholder="kelasPlaceholder" required /></div>
            <div v-if="jMeta.has_jurusan" class="form-group"><label class="form-label">Jurusan / Peminatan</label><input v-model="kelasForm.jurusan" class="form-control" placeholder="Umum / IPA / IPS / Keagamaan" /></div>
            <div class="form-group">
              <label class="form-label">Kurikulum *</label>
              <select v-model.number="kelasForm.kurikulum_id" class="form-control">
                <option :value="2">Kurikulum Merdeka</option>
                <option :value="1">Kurikulum 2013 (K13)</option>
              </select>
            </div>
            <div class="form-group" style="grid-column:span 2;">
              <label class="form-label">Wali Kelas</label>
              <select v-model="kelasForm.wali_kelas_id" class="form-control">
                <option value="">-- Belum Ditentukan --</option>
                <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
              </select>
            </div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="kelasModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
      </div>
    </div>

    <!-- MODAL BATCH KELAS -->
    <div v-if="batchModal" class="modal-backdrop" @click.self="batchModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">Buat Banyak Kelas {{ jMeta.kode }} Sekaligus</h3><button class="btn btn-outline btn-sm" @click="batchModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveBatch">
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Tingkat</label>
              <select v-model.number="batchForm.tingkat" class="form-control" @change="syncBatchPrefix">
                <option v-for="t in jMeta.tingkat_list" :key="t.value" :value="t.value">{{ t.value }} ({{ t.roman }})</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Prefix Nama</label><input v-model="batchForm.prefix" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Jumlah Rombel</label><input v-model.number="batchForm.jumlah" type="number" min="1" max="20" class="form-control" /></div>
            <div class="form-group">
              <label class="form-label">Kurikulum</label>
              <select v-model.number="batchForm.kurikulum_id" class="form-control"><option :value="2">Kurikulum Merdeka</option><option :value="1">Kurikulum 2013</option></select>
            </div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="batchModal = false">Batal</button><button type="submit" class="btn btn-primary">Buat Kelas</button></div>
        </form>
      </div>
    </div>

    <!-- MODAL AJAR -->
    <div v-if="ajarModal" class="modal-backdrop" @click.self="ajarModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">{{ ajarForm.id ? 'Edit Penugasan Mengajar' : 'Tambah Penugasan Mengajar' }}</h3><button class="btn btn-outline btn-sm" @click="ajarModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveAjar">
          <div class="grid grid-2">
            <div class="form-group">
              <label class="form-label">Kelas *</label>
              <select v-model="ajarForm.kelas_id" class="form-control" required>
                <option value="">-- Pilih Kelas --</option>
                <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Mata Pelajaran *</label>
              <select v-model="ajarForm.mapel_id" class="form-control" required>
                <option value="">-- Pilih Mapel --</option>
                <option v-for="m in mapels" :key="m.id" :value="m.id">{{ m.kode }} — {{ m.nama }}</option>
              </select>
            </div>
            <div class="form-group" style="grid-column:span 2;">
              <label class="form-label">Guru Pengampu *</label>
              <select v-model="ajarForm.guru_id" class="form-control" required>
                <option value="">-- Pilih Guru --</option>
                <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">JTM / Minggu</label><input v-model.number="ajarForm.jtm" type="number" min="1" max="40" class="form-control" /></div>
            <div class="form-group"><label class="form-label">KKM / KKTP</label><input v-model.number="ajarForm.kkm" type="number" min="1" max="100" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Bobot Harian / Sumatif (%)</label><input v-model.number="ajarForm.bobot_harian" type="number" min="0" max="100" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Bobot PTS / STS (%)</label><input v-model.number="ajarForm.bobot_pts" type="number" min="0" max="100" class="form-control" /></div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="ajarModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, activeJenjang, apiGet, apiPost, notify } from '../../api';
import SearchInput from '../../components/SearchInput.vue';

const props = defineProps({ initialTab: { type: String, default: 'mapel' } });
const tab = ref(props.initialTab);
watch(() => props.initialTab, (v) => { tab.value = v; applyIncomingSearch(); });

const jMeta = computed(() => activeJenjang());
const tingkatRangeLabel = computed(() => {
  const list = jMeta.value.tingkat_list || [];
  if (!list.length) return '';
  return 'Tingkat ' + list.map((t) => t.roman).join(', ');
});
const kelasPlaceholder = computed(() => {
  if (jMeta.value.kode === 'MI') return 'contoh: 1A / IV-B';
  if (jMeta.value.kode === 'MTs') return 'contoh: VII-A / VIII-1';
  return 'contoh: X-1 / XI IPA 1';
});
function faseFor(tingkat) {
  const found = (jMeta.value.tingkat_list || []).find((t) => Number(t.value) === Number(tingkat));
  return found?.fase || 'E';
}

const mapels = ref([]);
const kelases = ref([]);
const gurus = ref([]);
const ajars = ref([]);
const filterKelasAjar = ref('');
const mapelSearch = ref('');
const kelasSearch = ref('');
const ajarSearch = ref('');

const filteredMapels = computed(() => {
  const q = mapelSearch.value.trim().toLowerCase();
  if (!q) return mapels.value;
  return mapels.value.filter((m) =>
    `${m.kode || ''} ${m.nama || ''} ${m.nama_singkat || ''} ${m.kelompok || ''} ${m.sub_kelompok || ''}`.toLowerCase().includes(q)
  );
});
const filteredKelases = computed(() => {
  const q = kelasSearch.value.trim().toLowerCase();
  if (!q) return kelases.value;
  return kelases.value.filter((k) =>
    `${k.nama || ''} ${k.tingkat || ''} ${k.jurusan || ''} ${k.walas_nama || ''}`.toLowerCase().includes(q)
  );
});
const filteredAjars = computed(() => {
  const q = ajarSearch.value.trim().toLowerCase();
  if (!q) return ajars.value;
  return ajars.value.filter((a) =>
    `${a.kelas_nama || ''} ${a.mapel_nama || ''} ${a.guru_nama || ''}`.toLowerCase().includes(q)
  );
});

function applyIncomingSearch() {
  const s = appState.pageParams?.search;
  if (!s) return;
  if (tab.value === 'mapel') mapelSearch.value = s;
  else if (tab.value === 'kelas') kelasSearch.value = s;
  else if (tab.value === 'ajar') ajarSearch.value = s;
}

const mapelModal = ref(false);
const mapelForm = reactive({ id: 0, kode: '', nama: '', nama_singkat: '', kelompok: 'A', sub_kelompok: '', kurikulum_id: 0, jenis_nilai: 0, kkm_default: 75 });

const kelasModal = ref(false);
const kelasForm = reactive({ id: 0, tingkat: 10, jurusan: 'Umum', nama: '', kurikulum_id: 2, wali_kelas_id: '' });

const batchModal = ref(false);
const batchForm = reactive({ tingkat: 10, prefix: 'X-', jumlah: 3, jurusan: 'Umum', kurikulum_id: 2 });

function syncBatchPrefix() {
  const found = (jMeta.value.tingkat_list || []).find((t) => Number(t.value) === Number(batchForm.tingkat));
  if (found) batchForm.prefix = found.roman + '-';
}
function openBatchModal() {
  batchForm.tingkat = jMeta.value.tingkat_default;
  batchForm.jurusan = jMeta.value.has_jurusan ? 'Umum' : '';
  syncBatchPrefix();
  batchModal.value = true;
}

const ajarModal = ref(false);
const ajarForm = reactive({ id: 0, kelas_id: '', mapel_id: '', guru_id: '', jtm: 2, kkm: 75, bobot_harian: 60, bobot_pts: 40 });

const siklus = reactive({ asal: '', tujuan: '' });
const siklusSiswa = ref([]);
const selectedSiklus = ref([]);
const sourceSemId = ref('');

async function loadBase() {
  const [m, k, g] = await Promise.all([
    apiGet('/api/master/mapel'),
    apiGet('/api/master/kelas'),
    apiGet('/api/master/guru'),
  ]);
  mapels.value = m.data || [];
  kelases.value = k.data || [];
  gurus.value = g.data || [];
  await loadAjar();
}

async function loadAjar() {
  const q = filterKelasAjar.value ? `?kelas_id=${filterKelasAjar.value}` : '';
  const res = await apiGet('/api/master/ajar' + q);
  ajars.value = res.data || [];
}

function openMapelModal(m = null) {
  Object.assign(mapelForm, m || { id: 0, kode: '', nama: '', nama_singkat: '', kelompok: 'A', sub_kelompok: '', kurikulum_id: 0, jenis_nilai: 0, kkm_default: 75 });
  mapelModal.value = true;
}
async function saveMapel() {
  await apiPost('/api/master/mapel', mapelForm);
  mapelModal.value = false;
  notify('Mata pelajaran disimpan.');
  await loadBase();
}
async function moveMapel(id, direction) {
  const res = await apiPost('/api/master/mapel/move', { id, direction });
  mapels.value = res.data || [];
}
async function delMapel(id) {
  if (!confirm('Hapus mata pelajaran ini?')) return;
  await apiPost('/api/master/mapel/delete', { id });
  notify('Mata pelajaran dihapus.');
  await loadBase();
}

function openKelasModal(k = null) {
  Object.assign(
    kelasForm,
    k
      ? { ...k, wali_kelas_id: k.wali_kelas_id || '' }
      : { id: 0, tingkat: jMeta.value.tingkat_default, jurusan: jMeta.value.has_jurusan ? 'Umum' : '', nama: '', kurikulum_id: 2, wali_kelas_id: '' }
  );
  kelasModal.value = true;
}
async function saveKelas() {
  await apiPost('/api/master/kelas', kelasForm);
  kelasModal.value = false;
  notify('Data kelas disimpan.');
  await loadBase();
}
async function saveBatch() {
  await apiPost('/api/master/kelas/batch', batchForm);
  batchModal.value = false;
  notify('Kelas batch berhasil dibuat.');
  await loadBase();
}
async function delKelas(id) {
  if (!confirm('Hapus kelas ini beserta penugasan mengajarnya?')) return;
  await apiPost('/api/master/kelas/delete', { id });
  notify('Kelas dihapus.');
  await loadBase();
}

function openAjarModal(a = null) {
  Object.assign(ajarForm, a || { id: 0, kelas_id: filterKelasAjar.value || '', mapel_id: '', guru_id: '', jtm: 2, kkm: 75, bobot_harian: 60, bobot_pts: 40 });
  ajarModal.value = true;
}
async function saveAjar() {
  await apiPost('/api/master/ajar', ajarForm);
  ajarModal.value = false;
  notify('Penugasan mengajar disimpan.');
  await loadAjar();
}
async function delAjar(id) {
  if (!confirm('Hapus penugasan mengajar ini?')) return;
  await apiPost('/api/master/ajar/delete', { id });
  notify('Penugasan dihapus.');
  await loadAjar();
}

async function loadSiswaSiklus() {
  selectedSiklus.value = [];
  if (!siklus.asal) { siklusSiswa.value = []; return; }
  const res = await apiGet(`/api/siswa?kelas_id=${siklus.asal}`);
  siklusSiswa.value = res.data || [];
}
function toggleAllSiklus(e) {
  selectedSiklus.value = e.target.checked ? siklusSiswa.value.map((s) => s.id) : [];
}
async function prosesSiklus() {
  if (siklus.tujuan === 'LULUS') {
    await apiPost('/api/master/naik-kelas', { siswa_ids: selectedSiklus.value, aksi: 'lulus' });
    notify('Siswa berhasil diluluskan ke Alumni.');
  } else {
    await apiPost('/api/master/pindah-kelas', { siswa_ids: selectedSiklus.value, kelas_tujuan_id: Number(siklus.tujuan) });
    notify('Siswa berhasil dipindahkan kelas.');
  }
  await loadSiswaSiklus();
  await loadBase();
}
async function prosesPindahSemester() {
  if (!confirm('Salin seluruh kelas, siswa, dan ajar dari semester sumber ke semester aktif?')) return;
  await apiPost('/api/master/pindah-semester', { source_semester_id: Number(sourceSemId.value) });
  notify('Data berhasil disalin ke semester aktif.');
  await loadBase();
}

onMounted(() => {
  applyIncomingSearch();
  loadBase();
});
watch(() => appState.pageParams?.search, applyIncomingSearch);
watch(() => appState.semesterAktif?.id, loadBase);
</script>
