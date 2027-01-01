<template>
  <div v-if="ajar">
    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">{{ ajar.mapel_nama }} — Kelas {{ ajar.kelas_nama }}</h3>
          <div style="font-size:12.5px;color:var(--muted);">
            {{ isK13 ? 'Kurikulum 2013 (K13)' : 'Kurikulum Merdeka' }} •
            KKM/KKTP: <strong>{{ ajar.kkm }}</strong> •
            Bobot {{ isK13 ? 'Harian:PTS' : 'Sumatif:STS' }} = <strong>{{ ajar.bobot_harian }}% : {{ ajar.bobot_pts }}%</strong>
          </div>
        </div>
        <div class="btn-row">
          <span v-if="Number(ajar.lock_nilai)" class="badge badge-red">Terkunci oleh Admin</span>
          <button
            v-if="!Number(ajar.kirim_pengetahuan)"
            class="btn btn-primary btn-sm"
            :disabled="Number(ajar.lock_nilai) === 1"
            @click="toggleKirim('pengetahuan', 1)"
          >
            Kirim Nilai {{ isK13 ? 'Pengetahuan / PTS' : 'PTS / STS' }}
          </button>
          <button
            v-else
            class="btn btn-warning btn-sm"
            :disabled="Number(ajar.lock_nilai) === 1"
            @click="toggleKirim('pengetahuan', 0)"
          >
            Batal Kirim Nilai
          </button>
        </div>
      </div>

      <div class="card-body">
        <div class="tabs">
          <button :class="['tab-btn', tab === 'pts' ? 'active' : '']" @click="tab = 'pts'">Nilai {{ isK13 ? 'PTS' : 'STS' }} &amp; Rekap Akhir</button>
          <button :class="['tab-btn', tab === 'harian' ? 'active' : '']" @click="tab = 'harian'">{{ isK13 ? 'Nilai Harian' : 'Nilai Sumatif' }} ({{ pDetails.length }})</button>
          <button v-if="isK13" :class="['tab-btn', tab === 'keterampilan' ? 'active' : '']" @click="tab = 'keterampilan'">Keterampilan K13 ({{ kDetails.length }})</button>
          <button v-if="isK13 && Number(ajar.jenis_nilai) === 1" :class="['tab-btn', tab === 'sikap' ? 'active' : '']" @click="tab = 'sikap'">Sikap Mapel</button>
          <button :class="['tab-btn', tab === 'bobot' ? 'active' : '']" @click="tab = 'bobot'">Bobot &amp; JTM</button>
        </div>

        <!-- TAB PTS / STS & REKAP NILAI AKHIR -->
        <div v-if="tab === 'pts'">
          <div class="btn-row" style="justify-content:space-between;margin-bottom:12px;">
            <div class="btn-row">
              <SearchInput v-model="siswaSearch" placeholder="Cari siswa di kelas ini..." width="220px" />
              <a :href="apiUrl(`/api/guru/template-nilai?ajar_id=${ajar.id}&mode=pts`)" class="btn btn-outline btn-sm">Template Excel {{ isK13 ? 'PTS' : 'STS' }}</a>
              <button class="btn btn-accent btn-sm" :disabled="isPengetahuanLocked" @click="openImport('pts')">Import Excel {{ isK13 ? 'PTS' : 'STS' }}</button>
            </div>
            <button class="btn btn-primary btn-sm" :disabled="isPengetahuanLocked" @click="savePts">Simpan Nilai {{ isK13 ? 'PTS' : 'STS' }} &amp; Deskripsi</button>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th style="width:40px;">No</th>
                  <th>NIS</th>
                  <th>Nama Siswa</th>
                  <th style="width:90px;">Rata {{ isK13 ? 'Harian' : 'Sumatif' }}</th>
                  <th style="width:100px;">Nilai {{ isK13 ? 'PTS' : 'STS' }}</th>
                  <th style="width:85px;">Nilai Akhir</th>
                  <th style="width:65px;">Predikat</th>
                  <th>Deskripsi Capaian (Dapat Diedit)</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(s, idx) in filteredSiswas" :key="s.id">
                  <td>{{ idx + 1 }}</td>
                  <td>{{ s.nis_lokal }}</td>
                  <td><strong>{{ s.nama }}</strong></td>
                  <td style="text-align:center;">{{ ptsForm[s.id]?.nilai_harian_avg ?? 0 }}</td>
                  <td>
                    <input
                      v-model.number="ptsForm[s.id].nilai_pts"
                      type="number"
                      min="0"
                      max="100"
                      step="0.5"
                      class="form-control form-control-sm"
                      :disabled="isPengetahuanLocked"
                    />
                  </td>
                  <td style="text-align:center;"><strong>{{ previewNilaiAkhir(s.id) }}</strong></td>
                  <td style="text-align:center;"><span class="badge badge-blue">{{ previewPredikat(s.id) }}</span></td>
                  <td>
                    <textarea
                      v-model="ptsForm[s.id].deskripsi"
                      rows="1"
                      class="form-control form-control-sm"
                      :disabled="isPengetahuanLocked"
                      placeholder="Kosongkan untuk deskripsi otomatis..."
                    ></textarea>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- TAB HARIAN / SUMATIF -->
        <div v-if="tab === 'harian'">
          <div class="btn-row" style="justify-content:space-between;margin-bottom:12px;">
            <div class="btn-row">
              <button class="btn btn-primary btn-sm" :disabled="isPengetahuanLocked" @click="openDetailModal('pengetahuan')">
                + Tambah {{ isK13 ? 'Nilai Harian' : 'Sumatif Lingkup Materi' }}
              </button>
              <a :href="apiUrl(`/api/guru/template-nilai?ajar_id=${ajar.id}&mode=harian`)" class="btn btn-outline btn-sm">Template Excel</a>
              <button class="btn btn-accent btn-sm" :disabled="isPengetahuanLocked" @click="openImport('harian')">Import Excel Baru</button>
            </div>
          </div>

          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>Kode</th><th>Nama Penilaian</th><th>Materi / Tujuan Pembelajaran</th><th>Aksi</th></tr></thead>
              <tbody>
                <tr v-for="d in pDetails" :key="d.id">
                  <td><strong>{{ d.kode }}</strong></td>
                  <td>{{ d.nama }}</td>
                  <td>{{ d.materi || '-' }}</td>
                  <td class="btn-row">
                    <button class="btn btn-outline btn-sm" @click="openDetailModal('pengetahuan', d)">Input / Edit Nilai</button>
                    <button class="btn btn-danger btn-sm" :disabled="isPengetahuanLocked" @click="delDetail('pengetahuan', d.id)">Hapus</button>
                  </td>
                </tr>
                <tr v-if="!pDetails.length">
                  <td colspan="4" style="text-align:center;color:var(--muted);padding:20px;">Belum ada daftar {{ isK13 ? 'penilaian harian' : 'sumatif' }}.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- TAB KETERAMPILAN K13 -->
        <div v-if="tab === 'keterampilan' && isK13">
          <div class="btn-row" style="justify-content:space-between;margin-bottom:12px;">
            <div class="btn-row">
              <button class="btn btn-primary btn-sm" :disabled="isKeterampilanLocked" @click="openDetailModal('keterampilan')">+ Tambah Penilaian Keterampilan</button>
              <a :href="apiUrl(`/api/guru/template-nilai?ajar_id=${ajar.id}&mode=keterampilan`)" class="btn btn-outline btn-sm">Template Excel Keterampilan</a>
              <button class="btn btn-accent btn-sm" :disabled="isKeterampilanLocked" @click="openImport('keterampilan')">Import Excel</button>
            </div>
            <button
              v-if="!Number(ajar.kirim_keterampilan)"
              class="btn btn-primary btn-sm"
              :disabled="Number(ajar.lock_nilai) === 1"
              @click="toggleKirim('keterampilan', 1)"
            >Kirim Nilai Keterampilan</button>
            <button
              v-else
              class="btn btn-warning btn-sm"
              :disabled="Number(ajar.lock_nilai) === 1"
              @click="toggleKirim('keterampilan', 0)"
            >Batal Kirim Keterampilan</button>
          </div>

          <div class="table-wrap" style="margin-bottom:16px;">
            <table class="data-table">
              <thead><tr><th>Kode</th><th>Jenis</th><th>Nama Penilaian</th><th>Materi</th><th>Aksi</th></tr></thead>
              <tbody>
                <tr v-for="d in kDetails" :key="d.id">
                  <td><strong>{{ d.kode }}</strong></td>
                  <td><span class="badge badge-blue">{{ d.jenis }}</span></td>
                  <td>{{ d.nama }}</td>
                  <td>{{ d.materi || '-' }}</td>
                  <td class="btn-row">
                    <button class="btn btn-outline btn-sm" @click="openDetailModal('keterampilan', d)">Input / Edit Nilai</button>
                    <button class="btn btn-danger btn-sm" :disabled="isKeterampilanLocked" @click="delDetail('keterampilan', d.id)">Hapus</button>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <h4 style="margin:12px 0 8px;">Rekap Nilai Akhir Keterampilan</h4>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>No</th><th>Nama Siswa</th><th>Nilai Akhir</th><th>Predikat</th><th>Deskripsi</th></tr></thead>
              <tbody>
                <tr v-for="(s, idx) in siswas" :key="s.id">
                  <td>{{ idx + 1 }}</td>
                  <td>{{ s.nama }}</td>
                  <td><strong>{{ kRekap[s.id]?.nilai_akhir ?? 0 }}</strong></td>
                  <td><span class="badge badge-green">{{ kRekap[s.id]?.predikat || '-' }}</span></td>
                  <td>{{ kRekap[s.id]?.deskripsi || '-' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- TAB SIKAP MAPEL K13 -->
        <div v-if="tab === 'sikap' && isK13">
          <div class="btn-row" style="justify-content:space-between;margin-bottom:12px;">
            <select v-model="sikapJenis" class="form-control form-control-sm" style="width:200px;">
              <option value="spiritual">Sikap Spiritual (KI-1)</option>
              <option value="sosial">Sikap Sosial (KI-2)</option>
            </select>
            <button class="btn btn-primary btn-sm" @click="saveSikap">Simpan Sikap Mapel</button>
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>No</th><th>Nama Siswa</th><th style="width:140px;">Predikat</th><th>Deskripsi Sikap</th></tr></thead>
              <tbody>
                <tr v-for="(s, idx) in siswas" :key="s.id">
                  <td>{{ idx + 1 }}</td>
                  <td>{{ s.nama }}</td>
                  <td>
                    <select v-model="sikapForm[sikapJenis][s.id].predikat" class="form-control form-control-sm">
                      <option value="SB">Sangat Baik (SB)</option>
                      <option value="B">Baik (B)</option>
                      <option value="C">Cukup (C)</option>
                      <option value="K">Kurang (K)</option>
                    </select>
                  </td>
                  <td><input v-model="sikapForm[sikapJenis][s.id].deskripsi" class="form-control form-control-sm" placeholder="Deskripsi sikap..." /></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- TAB BOBOT & JTM -->
        <div v-if="tab === 'bobot'" style="max-width:520px;">
          <div class="alert alert-info">
            Jika madrasah tidak melaksanakan ujian {{ isK13 ? 'PTS' : 'STS' }} tertulis untuk mapel ini, isi bobot {{ isK13 ? 'PTS' : 'STS' }} dengan <strong>0</strong>.
          </div>
          <div class="grid grid-2">
            <div class="form-group"><label class="form-label">Jumlah Jam/Minggu (JTM)</label><input v-model.number="bobotForm.jtm" type="number" min="1" max="40" class="form-control" /></div>
            <div class="form-group"><label class="form-label">KKM / KKTP Mapel</label><input v-model.number="bobotForm.kkm" type="number" min="1" max="100" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Bobot {{ isK13 ? 'Nilai Harian' : 'Sumatif' }} (%)</label><input v-model.number="bobotForm.bobot_harian" type="number" min="0" max="100" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Bobot {{ isK13 ? 'PTS' : 'STS' }} (%)</label><input v-model.number="bobotForm.bobot_pts" type="number" min="0" max="100" class="form-control" /></div>
          </div>
          <button class="btn btn-primary" :disabled="isPengetahuanLocked" @click="saveBobot">Simpan Bobot &amp; Hitung Ulang</button>
        </div>
      </div>
    </div>

    <!-- MODAL INPUT NILAI DETAIL (HARIAN / SUMATIF / KETERAMPILAN) -->
    <div v-if="detailModal.open" class="modal-backdrop" @click.self="detailModal.open = false">
      <div class="modal-box modal-lg">
        <div class="modal-header">
          <h3 class="card-title">{{ detailModal.detail_id ? 'Edit Penilaian' : 'Tambah Penilaian Baru' }}</h3>
          <button class="btn btn-outline btn-sm" @click="detailModal.open = false">Tutup</button>
        </div>
        <div class="modal-body">
          <div class="grid grid-3">
            <div class="form-group"><label class="form-label">Kode *</label><input v-model="detailModal.kode" class="form-control" placeholder="PH1 / LM1" /></div>
            <div class="form-group"><label class="form-label">Nama Penilaian *</label><input v-model="detailModal.nama" class="form-control" placeholder="Ulangan Bab 1" /></div>
            <div v-if="detailModal.scope === 'keterampilan'" class="form-group">
              <label class="form-label">Jenis Keterampilan</label>
              <select v-model="detailModal.jenis" class="form-control">
                <option value="praktek">Praktek / Unjuk Kerja</option>
                <option value="proyek">Proyek</option>
                <option value="portofolio">Portofolio</option>
              </select>
            </div>
          </div>
          <div class="form-group"><label class="form-label">Materi / Kompetensi (Dipakai untuk Deskripsi Otomatis)</label><input v-model="detailModal.materi" class="form-control" /></div>
          <div class="table-wrap" style="max-height:340px;overflow-y:auto;">
            <table class="data-table">
              <thead><tr><th>No</th><th>NIS</th><th>Nama Siswa</th><th style="width:120px;">Nilai (0-100)</th></tr></thead>
              <tbody>
                <tr v-for="(s, idx) in siswas" :key="s.id">
                  <td>{{ idx + 1 }}</td>
                  <td>{{ s.nis_lokal }}</td>
                  <td>{{ s.nama }}</td>
                  <td><input v-model="detailModal.scores[s.id]" type="number" min="0" max="100" step="0.5" class="form-control form-control-sm" /></td>
                </tr>
              </tbody>
            </table>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;">
            <button class="btn btn-outline" @click="detailModal.open = false">Batal</button>
            <button class="btn btn-primary" @click="saveDetail">Simpan Nilai</button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL IMPORT EXCEL NILAI STRICT -->
    <div v-if="importModal.open" class="modal-backdrop" @click.self="importModal.open = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">Import Nilai Excel (Validasi Ketat)</h3><button class="btn btn-outline btn-sm" @click="importModal.open = false">Tutup</button></div>
        <div class="modal-body">
          <div v-if="importModal.mode === 'harian'" class="grid grid-2">
            <div class="form-group"><label class="form-label">Nama Penilaian</label><input v-model="importModal.nama" class="form-control" placeholder="PH / Sumatif 1" /></div>
            <div class="form-group"><label class="form-label">Materi</label><input v-model="importModal.materi" class="form-control" /></div>
          </div>
          <div class="form-group">
            <label class="form-label">File Excel (.xlsx / .xls) sesuai Template MadraPTS *</label>
            <input type="file" accept=".xlsx,.xls" class="form-control" @change="e => importModal.file = e.target.files?.[0] || null" />
          </div>
          <div v-if="importModal.errors.length" class="alert alert-danger">
            <strong>Import DITOLAK ({{ importModal.errors.length }} kesalahan):</strong>
            <ul style="margin:6px 0 0 18px;padding:0;font-size:12px;">
              <li v-for="(err, i) in importModal.errors" :key="i">Baris {{ err.row }} [{{ err.column }}]: {{ err.message }}</li>
            </ul>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;">
            <button class="btn btn-outline" @click="importModal.open = false">Batal</button>
            <button class="btn btn-primary" :disabled="!importModal.file" @click="doImport">Validasi &amp; Import</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, apiGet, apiPost, apiUpload, apiUrl, notify, refreshMe } from '../../api';
import SearchInput from '../../components/SearchInput.vue';

const props = defineProps({ ajarId: { type: [Number, String], required: true } });

const tab = ref('pts');
const siswaSearch = ref('');
const ajar = ref(null);
const siswas = ref([]);
const filteredSiswas = computed(() => {
  const q = siswaSearch.value.trim().toLowerCase();
  if (!q) return siswas.value;
  return siswas.value.filter((s) => `${s.nama || ''} ${s.nis_lokal || ''} ${s.nisn || ''}`.toLowerCase().includes(q));
});
const pDetails = ref([]);
const pScores = ref({});
const kDetails = ref([]);
const kScores = ref({});
const kRekap = ref({});
const ptsForm = reactive({});
const bobotForm = reactive({ jtm: 2, kkm: 75, bobot_harian: 60, bobot_pts: 40 });
const sikapJenis = ref('spiritual');
const sikapForm = reactive({ spiritual: {}, sosial: {} });

const detailModal = reactive({ open: false, scope: 'pengetahuan', detail_id: 0, kode: '', nama: '', materi: '', jenis: 'harian', scores: {} });
const importModal = reactive({ open: false, mode: 'pts', nama: '', materi: '', file: null, errors: [] });

const isK13 = computed(() => Number(ajar.value?.kurikulum_id) === 1);
const isPengetahuanLocked = computed(() => Number(ajar.value?.lock_nilai) === 1 || Number(ajar.value?.kirim_pengetahuan) === 1);
const isKeterampilanLocked = computed(() => Number(ajar.value?.lock_nilai) === 1 || Number(ajar.value?.kirim_keterampilan) === 1);

function previewNilaiAkhir(sid) {
  const row = ptsForm[sid];
  if (!row || !ajar.value) return 0;
  const bh = Number(ajar.value.bobot_harian || 0);
  const bp = Number(ajar.value.bobot_pts || 0);
  const tot = bh + bp;
  const h = Number(row.nilai_harian_avg || 0);
  const p = Number(row.nilai_pts || 0);
  if (tot <= 0) return Math.round((p > 0 ? p : h) * 100) / 100;
  if (bp === 0) return Math.round(h * 100) / 100;
  if (bh === 0) return Math.round(p * 100) / 100;
  return Math.round(((h * bh + p * bp) / tot) * 100) / 100;
}

function previewPredikat(sid) {
  const n = Math.round(previewNilaiAkhir(sid));
  if (n <= 0) return ptsForm[sid]?.predikat || '-';
  const kkm = Math.max(1, Math.min(99, Number(ajar.value?.kkm || 75)));
  const interval = (100 - kkm) / 3;
  if (n >= Math.round(100 - interval)) return 'A';
  if (n >= Math.round(kkm + interval)) return 'B';
  if (n >= kkm) return 'C';
  return 'D';
}

async function load() {
  if (!props.ajarId) return;
  const res = await apiGet(`/api/guru/kelas?ajar_id=${props.ajarId}`);
  const d = res.data;
  ajar.value = d.ajar;
  siswas.value = d.siswas || [];
  pDetails.value = d.pengetahuan_details || [];
  pScores.value = d.pengetahuan_scores || {};
  kDetails.value = d.keterampilan_details || [];
  kScores.value = d.keterampilan_scores || {};
  kRekap.value = d.keterampilan_rekap || {};

  Object.assign(bobotForm, {
    jtm: Number(d.ajar.jtm),
    kkm: Number(d.ajar.kkm),
    bobot_harian: Number(d.ajar.bobot_harian),
    bobot_pts: Number(d.ajar.bobot_pts),
  });

  for (const s of siswas.value) {
    const r = d.pts_rekap?.[s.id] || {};
    ptsForm[s.id] = {
      siswa_id: s.id,
      nilai_harian_avg: Number(r.nilai_harian_avg || 0),
      nilai_pts: Number(r.nilai_pts || 0),
      nilai_akhir: Number(r.nilai_akhir || 0),
      predikat: r.predikat || '',
      deskripsi: r.deskripsi || '',
    };
    for (const j of ['spiritual', 'sosial']) {
      const sk = d.sikap_mapel?.[s.id]?.[j] || {};
      sikapForm[j][s.id] = { siswa_id: s.id, jenis: j, predikat: sk.predikat || 'B', deskripsi: sk.deskripsi || '' };
    }
  }
}

async function savePts() {
  const items = siswas.value.map((s) => ptsForm[s.id]);
  await apiPost('/api/guru/pts', { ajar_id: ajar.value.id, items });
  notify('Nilai PTS/STS berhasil disimpan & dihitung ulang.');
  await load();
}

async function saveBobot() {
  await apiPost('/api/guru/bobot', { ajar_id: ajar.value.id, ...bobotForm });
  notify('Bobot, JTM, dan KKM berhasil disimpan.');
  await load();
}

function openDetailModal(scope, existing = null) {
  const scores = {};
  for (const s of siswas.value) {
    if (existing) {
      const map = scope === 'pengetahuan' ? pScores.value[existing.id] : kScores.value[existing.id];
      scores[s.id] = map?.[s.id] ?? '';
    } else {
      scores[s.id] = '';
    }
  }
  Object.assign(detailModal, {
    open: true,
    scope,
    detail_id: existing?.id || 0,
    kode: existing?.kode || (scope === 'pengetahuan' ? (isK13.value ? `PH${pDetails.value.length + 1}` : `LM${pDetails.value.length + 1}`) : `KT${kDetails.value.length + 1}`),
    nama: existing?.nama || '',
    materi: existing?.materi || '',
    jenis: existing?.jenis || (scope === 'pengetahuan' ? (isK13.value ? 'harian' : 'sumatif') : 'praktek'),
    scores,
  });
}

async function saveDetail() {
  const url = detailModal.scope === 'pengetahuan' ? '/api/guru/pengetahuan' : '/api/guru/keterampilan';
  await apiPost(url, {
    ajar_id: ajar.value.id,
    detail_id: detailModal.detail_id,
    kode: detailModal.kode,
    nama: detailModal.nama,
    materi: detailModal.materi,
    jenis: detailModal.jenis,
    scores: detailModal.scores,
  });
  detailModal.open = false;
  notify('Nilai berhasil disimpan.');
  await load();
}

async function delDetail(scope, detailId) {
  if (!confirm('Hapus penilaian ini?')) return;
  const url = scope === 'pengetahuan' ? '/api/guru/pengetahuan/delete' : '/api/guru/keterampilan/delete';
  await apiPost(url, { ajar_id: ajar.value.id, detail_id: detailId });
  notify('Penilaian dihapus.');
  await load();
}

async function saveSikap() {
  const items = siswas.value.map((s) => sikapForm[sikapJenis.value][s.id]);
  await apiPost('/api/guru/sikap', { ajar_id: ajar.value.id, items });
  notify('Nilai sikap mapel disimpan.');
}

async function toggleKirim(bidang, kirim) {
  await apiPost('/api/guru/kirim', { ajar_id: ajar.value.id, bidang, kirim });
  notify(kirim ? 'Nilai berhasil dikirim ke rapor!' : 'Pengiriman nilai dibatalkan.');
  await load();
  await refreshMe();
}

function openImport(mode) {
  Object.assign(importModal, { open: true, mode, nama: 'Import ' + mode.toUpperCase(), materi: '', file: null, errors: [] });
}

async function doImport() {
  const fd = new FormData();
  fd.append('ajar_id', ajar.value.id);
  fd.append('mode', importModal.mode);
  fd.append('nama', importModal.nama);
  fd.append('materi', importModal.materi);
  fd.append('file', importModal.file);
  try {
    const res = await apiUpload('/api/guru/import-nilai', fd);
    notify(res.message);
    importModal.open = false;
    await load();
  } catch (e) {
    importModal.errors = e.errors || [{ row: 0, column: '-', message: e.message }];
  }
}

onMounted(load);
watch(() => props.ajarId, () => { tab.value = 'pts'; siswaSearch.value = ''; load(); });
watch(() => appState.semesterAktif?.id, load);
</script>
