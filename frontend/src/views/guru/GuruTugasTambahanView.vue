<template>
  <div>
    <!-- ==================== EKSTRAKURIKULER (PREDIKAT A-D + TEMPLATE EXCEL + PILIH MASSAL SISWA) ==================== -->
    <div v-if="mode === 'ekskul' && eks.ekskul" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Penilaian Ekstrakurikuler: {{ eks.ekskul.nama }}</h3>
          <div class="card-sub">
            Input cukup kode nilai <strong>A</strong> (Sangat Baik), <strong>B</strong> (Baik), <strong>C</strong> (Cukup), atau <strong>D</strong> (Kurang) — deskripsi terisi otomatis sesuai template.
          </div>
        </div>
        <div class="btn-row">
          <button class="btn btn-outline btn-sm" @click="pickerModal = true">+ Pilih Siswa Binaan</button>
          <a :href="apiUrl('/api/ekskul/template-nilai?ekskul_id=' + eks.ekskul.id)" class="btn btn-outline btn-sm">Template Excel</a>
          <button class="btn btn-accent btn-sm" @click="eksImport.open = true; eksImport.errors = []">Import Excel (A–D)</button>
          <button class="btn btn-primary btn-sm" @click="saveEkskul">Simpan Semua Nilai</button>
        </div>
      </div>

      <div class="card-body table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:45px;">No</th>
              <th>Kelas</th>
              <th>Nama Siswa</th>
              <th style="width:155px;">Kode Nilai (A–D)</th>
              <th style="width:120px;">Predikat</th>
              <th>Keterangan Rapor (Otomatis / Edit)</th>
              <th style="width:75px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(p, idx) in eks.peserta" :key="p.siswa_id">
              <td>{{ idx + 1 }}</td>
              <td><span class="badge badge-blue">{{ p.kelas_nama || '-' }}</span></td>
              <td><strong>{{ p.nama }}</strong></td>
              <td>
                <select v-model="p.kode_nilai" class="form-control form-control-sm" @change="applyKodeTemplate(p)">
                  <option value="A">A — Sangat Baik</option>
                  <option value="B">B — Baik</option>
                  <option value="C">C — Cukup</option>
                  <option value="D">D — Kurang</option>
                </select>
              </td>
              <td>
                <span :class="['badge', p.kode_nilai === 'A' ? 'badge-green' : p.kode_nilai === 'B' ? 'badge-blue' : p.kode_nilai === 'C' ? 'badge-amber' : 'badge-red']">
                  {{ kodeToPredikat(p.kode_nilai) }}
                </span>
              </td>
              <td><input v-model="p.keterangan" class="form-control form-control-sm" /></td>
              <td><button v-if="p.id" class="btn btn-danger btn-sm" @click="delPeserta(p.id)">Hapus</button></td>
            </tr>
            <tr v-if="!eks.peserta.length">
              <td colspan="7" style="text-align:center;color:var(--muted);padding:24px;">
                Belum ada siswa binaan. Klik <strong>+ Pilih Siswa Binaan</strong> untuk mengambil nama siswa dari data Operator, atau gunakan <strong>Import Excel (A–D)</strong>.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL PILIH SISWA MASSAL DARI DATA OPERATOR -->
    <div v-if="pickerModal" class="modal-backdrop" @click.self="pickerModal = false">
      <div class="modal-box modal-lg">
        <div class="modal-header">
          <h3 class="card-title">Pilih Siswa Binaan — {{ eks.ekskul?.nama }}</h3>
          <button class="btn btn-outline btn-sm" @click="pickerModal = false">Tutup</button>
        </div>
        <div class="modal-body">
          <div class="btn-row" style="margin-bottom:12px;">
            <select v-model="pickerKelas" class="form-control form-control-sm" style="width:180px;">
              <option value="">-- Semua Kelas --</option>
              <option v-for="k in eks.kelas_list" :key="k.id" :value="k.id">{{ k.nama }}</option>
            </select>
            <SearchInput v-model="pickerSearch" placeholder="Cari nama / NIS siswa..." width="240px" style="flex:1;" />
          </div>
          <div style="max-height:320px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:8px;">
            <label v-for="s in filteredAllSiswa" :key="s.id" style="display:flex;align-items:center;gap:8px;padding:5px 6px;border-bottom:1px solid var(--border);cursor:pointer;">
              <input type="checkbox" :value="s.id" v-model="pickerSelected" />
              <span class="badge badge-blue">{{ s.kelas_nama || '-' }}</span>
              <strong>{{ s.nama }}</strong>
              <small style="color:var(--muted);">({{ s.nis_lokal }})</small>
            </label>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;">
            <button class="btn btn-outline" @click="pickerModal = false">Batal</button>
            <button class="btn btn-primary" :disabled="!pickerSelected.length" @click="addSelectedSiswa">Tambahkan {{ pickerSelected.length }} Siswa</button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL IMPORT EXCEL NILAI EKSKUL STRICT (A-D) -->
    <div v-if="eksImport.open" class="modal-backdrop" @click.self="eksImport.open = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">Import Nilai Ekstrakurikuler (Kode A–D)</h3><button class="btn btn-outline btn-sm" @click="eksImport.open = false">Tutup</button></div>
        <div class="modal-body">
          <div class="alert alert-info">Isi kolom <strong>Kode Nilai</strong> hanya dengan huruf <code>A</code>, <code>B</code>, <code>C</code>, atau <code>D</code>. Format di luar ketentuan otomatis ditolak.</div>
          <div class="form-group"><input type="file" accept=".xlsx,.xls" class="form-control" @change="e => eksImport.file = e.target.files?.[0] || null" /></div>
          <div v-if="eksImport.errors.length" class="alert alert-danger">
            <strong>Import DITOLAK ({{ eksImport.errors.length }} kesalahan):</strong>
            <ul style="margin:6px 0 0 18px;padding:0;font-size:12px;">
              <li v-for="(er, i) in eksImport.errors" :key="i">Baris {{ er.row }} [{{ er.column }}]: {{ er.message }}</li>
            </ul>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;">
            <a :href="apiUrl('/api/ekskul/template-nilai?ekskul_id=' + eks.ekskul?.id)" class="btn btn-outline">Download Template</a>
            <button class="btn btn-primary" :disabled="!eksImport.file" @click="doImportEksNilai">Validasi &amp; Import</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ==================== P5RA ==================== -->
    <div v-if="mode === 'p5ra' && p5.pembina" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Penilaian P5RA — Kelas {{ p5.pembina.kelas_nama }}</h3>
          <div class="card-sub">Skala: BB (Belum Berkembang), MB (Mulai Berkembang), BSH (Berkembang Sesuai Harapan), SB (Sangat Berkembang)</div>
        </div>
        <div class="btn-row">
          <button class="btn btn-outline btn-sm" @click="openProyekModal()">+ Tambah Proyek P5RA</button>
          <button class="btn btn-primary btn-sm" @click="toggleKirimP5(Number(p5.pembina.kirim) ? 0 : 1)">
            {{ Number(p5.pembina.kirim) ? 'Batal Kirim P5RA' : 'Kirim Nilai P5RA' }}
          </button>
        </div>
      </div>
      <div class="card-body">
        <div v-for="pr in p5.proyeks" :key="pr.id" class="card" style="background:var(--surface-alt);">
          <div class="card-header">
            <div>
              <strong>{{ pr.judul }}</strong> <span class="badge badge-blue">{{ pr.tema }}</span>
              <div class="card-sub">{{ pr.deskripsi }}</div>
            </div>
            <div class="btn-row">
              <button class="btn btn-primary btn-sm" @click="saveNilaiP5(pr)">Simpan Nilai Proyek</button>
              <button class="btn btn-danger btn-sm" @click="delProyek(pr.id)">Hapus</button>
            </div>
          </div>
          <div class="card-body table-wrap">
            <table class="data-table" style="background:var(--surface);">
              <thead>
                <tr>
                  <th>Nama Siswa</th>
                  <th v-for="t in pr.targets" :key="t.id" :title="t.target_detail">{{ t.subelemen || t.dimensi }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="s in p5.siswas" :key="s.id">
                  <td><strong>{{ s.nama }}</strong></td>
                  <td v-for="t in pr.targets" :key="t.id">
                    <select v-model="p5Grid[pr.id][s.id][t.id]" class="form-control form-control-sm">
                      <option value="BB">BB</option><option value="MB">MB</option><option value="BSH">BSH</option><option value="SB">SB</option>
                    </select>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ==================== KOKURIKULER ==================== -->
    <div v-if="mode === 'kokurikuler' && ko.koordinator" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Penilaian Kokurikuler — Kelas {{ ko.koordinator.kelas_nama }}</h3>
          <div class="card-sub">Skala: 1=Perlu Bimbingan, 2=Cukup, 3=Baik, 4=Sangat Baik (tampil sebagai narasi di Rapor)</div>
        </div>
        <div class="btn-row">
          <button class="btn btn-outline btn-sm" @click="kegModal = true">+ Tambah Kegiatan</button>
          <button class="btn btn-primary btn-sm" @click="toggleKirimKo(Number(ko.koordinator.kirim) ? 0 : 1)">
            {{ Number(ko.koordinator.kirim) ? 'Batal Kirim' : 'Kirim Kokurikuler' }}
          </button>
        </div>
      </div>
      <div class="card-body">
        <div v-for="kg in ko.kegiatan" :key="kg.id" class="card" style="background:var(--surface-alt);">
          <div class="card-header">
            <div>
              <strong>{{ kg.nama_kegiatan }}</strong> <span class="badge badge-green">{{ kg.dimensi }}</span>
              <div class="card-sub">{{ kg.deskripsi }}</div>
            </div>
            <div class="btn-row">
              <button class="btn btn-primary btn-sm" @click="saveNilaiKo(kg)">Simpan Nilai</button>
              <button class="btn btn-danger btn-sm" @click="delKeg(kg.id)">Hapus</button>
            </div>
          </div>
          <div class="card-body table-wrap">
            <table class="data-table" style="background:var(--surface);">
              <thead><tr><th>Nama Siswa</th><th style="width:180px;">Capaian</th><th>Catatan Narasi</th></tr></thead>
              <tbody>
                <tr v-for="s in ko.siswas" :key="s.id">
                  <td><strong>{{ s.nama }}</strong></td>
                  <td>
                    <select v-model.number="koGrid[kg.id][s.id].nilai" class="form-control form-control-sm">
                      <option :value="1">1 — Perlu Bimbingan</option>
                      <option :value="2">2 — Cukup</option>
                      <option :value="3">3 — Baik</option>
                      <option :value="4">4 — Sangat Baik</option>
                    </select>
                  </td>
                  <td><input v-model="koGrid[kg.id][s.id].catatan" class="form-control form-control-sm" /></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL PROYEK P5RA -->
    <div v-if="proyekModal" class="modal-backdrop" @click.self="proyekModal = false">
      <div class="modal-box modal-lg">
        <div class="modal-header"><h3 class="card-title">Tambah Proyek P5RA</h3><button class="btn btn-outline btn-sm" @click="proyekModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveProyek">
          <div class="grid grid-2">
            <div class="form-group"><label class="form-label">Tema Proyek *</label><input v-model="proyekForm.tema" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Judul Proyek *</label><input v-model="proyekForm.judul" class="form-control" required /></div>
          </div>
          <div class="form-group"><label class="form-label">Deskripsi Proyek</label><textarea v-model="proyekForm.deskripsi" rows="2" class="form-control"></textarea></div>
          <div class="form-group">
            <label class="form-label">Pilih Target Dimensi P5RA</label>
            <div style="max-height:200px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:8px;">
              <label v-for="t in p5.all_targets" :key="t.id" style="display:flex;gap:8px;padding:4px 0;font-size:12.5px;">
                <input type="checkbox" :value="t.id" v-model="proyekForm.target_ids" />
                <span><strong>{{ t.dimensi }}</strong> — {{ t.subelemen }} ({{ t.nilai_ra }})</span>
              </label>
            </div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="proyekModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan Proyek</button></div>
        </form>
      </div>
    </div>

    <!-- MODAL KEGIATAN KOKURIKULER -->
    <div v-if="kegModal" class="modal-backdrop" @click.self="kegModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">Tambah Kegiatan Kokurikuler</h3><button class="btn btn-outline btn-sm" @click="kegModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveKeg">
          <div class="form-group"><label class="form-label">Dimensi Profil Lulusan</label><input v-model="kegForm.dimensi" class="form-control" placeholder="Keimanan / Penalaran Kritis / Kolaborasi" /></div>
          <div class="form-group"><label class="form-label">Nama Kegiatan *</label><input v-model="kegForm.nama_kegiatan" class="form-control" required /></div>
          <div class="form-group"><label class="form-label">Deskripsi</label><textarea v-model="kegForm.deskripsi" rows="2" class="form-control"></textarea></div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="kegModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, apiGet, apiPost, apiUpload, apiUrl, notify, refreshMe } from '../../api';
import SearchInput from '../../components/SearchInput.vue';

const props = defineProps({
  mode: { type: String, required: true },
  targetId: { type: [Number, String], required: true },
});

const eks = reactive({ ekskul: null, peserta: [], all_siswa: [], kelas_list: [] });
const pickerModal = ref(false);
const pickerKelas = ref('');
const pickerSearch = ref('');
const pickerSelected = ref([]);
const eksImport = reactive({ open: false, file: null, errors: [] });

const p5 = reactive({ pembina: null, proyeks: [], siswas: [], all_targets: [] });
const p5Grid = reactive({});
const proyekModal = ref(false);
const proyekForm = reactive({ tema: '', judul: '', deskripsi: '', target_ids: [] });

const ko = reactive({ koordinator: null, kegiatan: [], siswas: [] });
const koGrid = reactive({});
const kegModal = ref(false);
const kegForm = reactive({ dimensi: '', nama_kegiatan: '', deskripsi: '' });

const kodeToPredikat = (k) => ({ A: 'Sangat Baik', B: 'Baik', C: 'Cukup', D: 'Kurang' }[k] || 'Baik');
function defaultKet(kode) {
  const n = eks.ekskul?.nama || 'Ekstrakurikuler';
  return {
    A: `Sangat aktif dan menunjukkan prestasi sangat baik dalam kegiatan ${n}.`,
    B: `Aktif dan menunjukkan perkembangan yang baik dalam kegiatan ${n}.`,
    C: `Cukup aktif dalam mengikuti kegiatan ${n}.`,
    D: `Perlu bimbingan dan peningkatan keaktifan dalam kegiatan ${n}.`,
  }[kode] || '';
}
function applyKodeTemplate(p) {
  p.predikat = kodeToPredikat(p.kode_nilai);
  p.keterangan = defaultKet(p.kode_nilai);
}

const filteredAllSiswa = computed(() => {
  const existing = new Set(eks.peserta.map((p) => Number(p.siswa_id)));
  const q = pickerSearch.value.trim().toLowerCase();
  return eks.all_siswa.filter((s) => {
    if (existing.has(Number(s.id))) return false;
    if (pickerKelas.value && String(s.kelas_id) !== String(pickerKelas.value)) return false;
    if (q && !(s.nama || '').toLowerCase().includes(q) && !(s.nis_lokal || '').includes(q)) return false;
    return true;
  });
});

async function load() {
  if (!props.targetId) return;
  if (props.mode === 'ekskul') {
    const res = await apiGet(`/api/ekskul/workspace?ekskul_id=${props.targetId}`);
    eks.ekskul = res.data.ekskul;
    eks.peserta = (res.data.peserta || []).map((p) => ({
      ...p,
      kode_nilai: p.kode_nilai || (p.predikat === 'Sangat Baik' ? 'A' : p.predikat === 'Cukup' ? 'C' : p.predikat === 'Kurang' ? 'D' : 'B'),
    }));
    eks.all_siswa = res.data.all_siswa || [];
    eks.kelas_list = res.data.kelas_list || [];
  } else if (props.mode === 'p5ra') {
    const res = await apiGet(`/api/p5ra/workspace?pembina_id=${props.targetId}`);
    Object.assign(p5, res.data);
    for (const pr of p5.proyeks) {
      p5Grid[pr.id] = {};
      const scMap = {};
      for (const sc of pr.scores || []) scMap[`${sc.siswa_id}_${sc.target_id}`] = sc.nilai;
      for (const s of p5.siswas) {
        p5Grid[pr.id][s.id] = {};
        for (const t of pr.targets || []) p5Grid[pr.id][s.id][t.id] = scMap[`${s.id}_${t.id}`] || 'BSH';
      }
    }
  } else if (props.mode === 'kokurikuler') {
    const res = await apiGet(`/api/kokurikuler/workspace?koordinator_id=${props.targetId}`);
    Object.assign(ko, res.data);
    for (const kg of ko.kegiatan) {
      koGrid[kg.id] = {};
      const scMap = {};
      for (const sc of kg.scores || []) scMap[sc.siswa_id] = sc;
      for (const s of ko.siswas) {
        koGrid[kg.id][s.id] = { siswa_id: s.id, nilai: Number(scMap[s.id]?.nilai || 3), catatan: scMap[s.id]?.catatan || '' };
      }
    }
  }
}

function addSelectedSiswa() {
  for (const sid of pickerSelected.value) {
    const s = eks.all_siswa.find((x) => Number(x.id) === Number(sid));
    if (s && !eks.peserta.some((p) => Number(p.siswa_id) === Number(sid))) {
      eks.peserta.push({
        siswa_id: s.id, nama: s.nama, kelas_nama: s.kelas_nama,
        kode_nilai: 'B', predikat: 'Baik', keterangan: defaultKet('B'),
      });
    }
  }
  pickerSelected.value = [];
  pickerModal.value = false;
}

async function saveEkskul() {
  await apiPost('/api/ekskul/nilai', { ekskul_id: eks.ekskul.id, items: eks.peserta });
  notify('Nilai ekstrakurikuler (predikat A–D) berhasil disimpan.');
  await load();
}
async function delPeserta(id) {
  await apiPost('/api/ekskul/peserta/delete', { id });
  await load();
}
async function doImportEksNilai() {
  const fd = new FormData();
  fd.append('ekskul_id', eks.ekskul.id);
  fd.append('file', eksImport.file);
  try {
    const res = await apiUpload('/api/ekskul/import-nilai', fd);
    notify(res.message);
    eksImport.open = false;
    await load();
  } catch (e) {
    eksImport.errors = e.errors || [{ row: 0, column: '-', message: e.message }];
  }
}

function openProyekModal() {
  Object.assign(proyekForm, { tema: '', judul: '', deskripsi: '', target_ids: [] });
  proyekModal.value = true;
}
async function saveProyek() {
  await apiPost('/api/p5ra/proyek', { pembina_id: p5.pembina.id, ...proyekForm });
  proyekModal.value = false;
  notify('Proyek P5RA disimpan.');
  await load();
}
async function delProyek(id) {
  if (!confirm('Hapus proyek P5RA ini?')) return;
  await apiPost('/api/p5ra/proyek/delete', { id });
  await load();
}
async function saveNilaiP5(pr) {
  const items = [];
  for (const s of p5.siswas) for (const t of pr.targets || []) items.push({ siswa_id: s.id, target_id: t.id, nilai: p5Grid[pr.id][s.id][t.id] });
  await apiPost('/api/p5ra/nilai', { proyek_id: pr.id, items });
  notify('Nilai proyek P5RA disimpan.');
}
async function toggleKirimP5(kirim) {
  await apiPost('/api/p5ra/kirim', { pembina_id: p5.pembina.id, kirim });
  await load();
  await refreshMe();
}

async function saveKeg() {
  await apiPost('/api/kokurikuler/kegiatan', { koordinator_id: ko.koordinator.id, ...kegForm });
  Object.assign(kegForm, { dimensi: '', nama_kegiatan: '', deskripsi: '' });
  kegModal.value = false;
  notify('Kegiatan kokurikuler disimpan.');
  await load();
}
async function delKeg(id) {
  if (!confirm('Hapus kegiatan kokurikuler ini?')) return;
  await apiPost('/api/kokurikuler/kegiatan/delete', { id });
  await load();
}
async function saveNilaiKo(kg) {
  await apiPost('/api/kokurikuler/nilai', { kegiatan_id: kg.id, items: ko.siswas.map((s) => koGrid[kg.id][s.id]) });
  notify('Nilai kokurikuler disimpan.');
}
async function toggleKirimKo(kirim) {
  await apiPost('/api/kokurikuler/kirim', { koordinator_id: ko.koordinator.id, kirim });
  await load();
  await refreshMe();
}

onMounted(load);
watch(() => [props.mode, props.targetId, appState.semesterAktif?.id], load);
</script>
