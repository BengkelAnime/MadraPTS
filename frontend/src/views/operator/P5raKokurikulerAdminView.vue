<template>
  <div>
    <div class="tabs">
      <button :class="['tab-btn', tab === 'target' ? 'active' : '']" @click="tab = 'target'">Master Target P5RA (Custom)</button>
      <button :class="['tab-btn', tab === 'pembina' ? 'active' : '']" @click="tab = 'pembina'">Koordinator / Pembina P5RA</button>
      <button :class="['tab-btn', tab === 'kokurikuler' ? 'active' : '']" @click="tab = 'kokurikuler'">Koordinator Kokurikuler</button>
    </div>

    <!-- MASTER TARGET P5RA -->
    <div v-if="tab === 'target'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Master Dimensi &amp; Target P5RA (100% Custom Mandiri)</h3>
          <div style="font-size:12px;color:var(--muted);">Tambah, edit, atau hapus target P5RA untuk Fase {{ jMeta.fase_list.join(' / ') }} ({{ jMeta.nama_lengkap }}) tanpa perlu sinkronisasi pusat.</div>
        </div>
        <div class="btn-row">
          <SearchInput v-model="targetSearch" placeholder="Cari dimensi / elemen / fase..." width="240px" />
          <button class="btn btn-primary btn-sm" @click="openTargetModal()">+ Tambah Target P5RA</button>
        </div>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Dimensi</th><th>Elemen / Subelemen</th><th>Nilai Rahmatan lil Alamin</th><th>Fase</th><th>Target Capaian</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-for="t in filteredTargets" :key="t.id">
              <td><strong>{{ t.dimensi }}</strong></td>
              <td>{{ t.elemen }}<br /><small style="color:var(--muted);">{{ t.subelemen }}</small></td>
              <td>{{ t.nilai_ra || '-' }}</td>
              <td><span class="badge badge-blue">{{ t.fase }}</span></td>
              <td style="max-width:340px;">{{ t.target_detail }}</td>
              <td class="btn-row">
                <button class="btn btn-outline btn-sm" @click="openTargetModal(t)">Edit</button>
                <button class="btn btn-danger btn-sm" @click="delTarget(t.id)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- PEMBINA P5RA -->
    <div v-if="tab === 'pembina'" class="card">
      <div class="card-header">
        <h3 class="card-title">Penugasan Koordinator / Pembina P5RA Per Kelas</h3>
        <div class="btn-row">
          <select v-model="pembinaForm.kelas_id" class="form-control form-control-sm" style="width:170px;">
            <option value="">-- Pilih Kelas --</option>
            <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
          </select>
          <select v-model="pembinaForm.guru_id" class="form-control form-control-sm" style="width:200px;">
            <option value="">-- Pilih Guru Pembina --</option>
            <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
          </select>
          <button class="btn btn-primary btn-sm" @click="addPembina">+ Tetapkan</button>
        </div>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Kelas</th><th>Guru Pembina P5RA</th><th>Jumlah Proyek</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-for="p in pembinas" :key="p.id">
              <td><strong>{{ p.kelas_nama }}</strong></td>
              <td>{{ p.guru_nama }}</td>
              <td>{{ p.jumlah_proyek }} proyek</td>
              <td><span :class="['badge', Number(p.kirim) ? 'badge-green' : 'badge-amber']">{{ Number(p.kirim) ? 'Terkirim' : 'Draft' }}</span></td>
              <td><button class="btn btn-danger btn-sm" @click="delPembina(p.id)">Hapus</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- KOORDINATOR KOKURIKULER -->
    <div v-if="tab === 'kokurikuler'" class="card">
      <div class="card-header">
        <h3 class="card-title">Penugasan Koordinator Kokurikuler Per Kelas</h3>
        <div class="btn-row">
          <select v-model="koorForm.kelas_id" class="form-control form-control-sm" style="width:170px;">
            <option value="">-- Pilih Kelas --</option>
            <option v-for="k in kelases" :key="k.id" :value="k.id">{{ k.nama }}</option>
          </select>
          <select v-model="koorForm.guru_id" class="form-control form-control-sm" style="width:200px;">
            <option value="">-- Pilih Guru Koordinator --</option>
            <option v-for="g in gurus" :key="g.id" :value="g.id">{{ g.nama }}</option>
          </select>
          <button class="btn btn-primary btn-sm" @click="addKoor">+ Tetapkan</button>
        </div>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Kelas</th><th>Koordinator Kokurikuler</th><th>Jumlah Kegiatan</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-for="c in koordinators" :key="c.id">
              <td><strong>{{ c.kelas_nama }}</strong></td>
              <td>{{ c.guru_nama }}</td>
              <td>{{ c.jumlah_kegiatan }} kegiatan</td>
              <td><span :class="['badge', Number(c.kirim) ? 'badge-green' : 'badge-amber']">{{ Number(c.kirim) ? 'Terkirim' : 'Draft' }}</span></td>
              <td><button class="btn btn-danger btn-sm" @click="delKoor(c.id)">Hapus</button></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL TARGET P5RA -->
    <div v-if="targetModal" class="modal-backdrop" @click.self="targetModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">{{ targetForm.id ? 'Edit Target P5RA' : 'Tambah Target P5RA' }}</h3><button class="btn btn-outline btn-sm" @click="targetModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveTarget">
          <div class="form-group"><label class="form-label">Dimensi *</label><input v-model="targetForm.dimensi" class="form-control" required /></div>
          <div class="grid grid-2">
            <div class="form-group"><label class="form-label">Elemen</label><input v-model="targetForm.elemen" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Subelemen</label><input v-model="targetForm.subelemen" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Nilai Rahmatan lil Alamin</label><input v-model="targetForm.nilai_ra" class="form-control" placeholder="contoh: Tasamuh / Qudwah" /></div>
            <div class="form-group"><label class="form-label">Fase</label><input v-model="targetForm.fase" class="form-control" :placeholder="jMeta.fase_list.join(' / ')" /></div>
          </div>
          <div class="form-group"><label class="form-label">Uraian Target Capaian *</label><textarea v-model="targetForm.target_detail" rows="3" class="form-control" required></textarea></div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="targetModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, activeJenjang, apiGet, apiPost, notify } from '../../api';
import SearchInput from '../../components/SearchInput.vue';

const props = defineProps({ initialTab: { type: String, default: 'target' } });
const tab = ref(props.initialTab);
watch(() => props.initialTab, (v) => { tab.value = v; });
const jMeta = computed(() => activeJenjang());
const targets = ref([]);
const targetSearch = ref('');
const filteredTargets = computed(() => {
  const q = targetSearch.value.trim().toLowerCase();
  if (!q) return targets.value;
  return targets.value.filter((t) =>
    `${t.dimensi || ''} ${t.elemen || ''} ${t.subelemen || ''} ${t.nilai_ra || ''} ${t.fase || ''} ${t.target_detail || ''}`.toLowerCase().includes(q)
  );
});
const pembinas = ref([]);
const koordinators = ref([]);
const kelases = ref([]);
const gurus = ref([]);

const targetModal = ref(false);
const targetForm = reactive({ id: 0, dimensi: '', elemen: '', subelemen: '', fase: 'E/F', nilai_ra: '', target_detail: '' });
const pembinaForm = reactive({ kelas_id: '', guru_id: '' });
const koorForm = reactive({ kelas_id: '', guru_id: '' });

async function loadAll() {
  const [t, p, c, k, g] = await Promise.all([
    apiGet('/api/p5ra/targets'),
    apiGet('/api/p5ra/pembina'),
    apiGet('/api/kokurikuler/koordinator'),
    apiGet('/api/master/kelas'),
    apiGet('/api/master/guru'),
  ]);
  targets.value = t.data || [];
  pembinas.value = p.data || [];
  koordinators.value = c.data || [];
  kelases.value = k.data || [];
  gurus.value = g.data || [];
}

function openTargetModal(t = null) {
  Object.assign(targetForm, t || { id: 0, dimensi: '', elemen: '', subelemen: '', fase: jMeta.value.fase_list.join('/'), nilai_ra: '', target_detail: '' });
  targetModal.value = true;
}
async function saveTarget() {
  await apiPost('/api/p5ra/targets', targetForm);
  targetModal.value = false;
  notify('Target P5RA disimpan.');
  await loadAll();
}
async function delTarget(id) {
  if (!confirm('Hapus target P5RA ini?')) return;
  await apiPost('/api/p5ra/targets/delete', { id });
  await loadAll();
}
async function addPembina() {
  await apiPost('/api/p5ra/pembina', pembinaForm);
  notify('Pembina P5RA ditambahkan.');
  await loadAll();
}
async function delPembina(id) {
  if (!confirm('Hapus pembina P5RA ini?')) return;
  await apiPost('/api/p5ra/pembina/delete', { id });
  await loadAll();
}
async function addKoor() {
  await apiPost('/api/kokurikuler/koordinator', koorForm);
  notify('Koordinator kokurikuler ditambahkan.');
  await loadAll();
}
async function delKoor(id) {
  if (!confirm('Hapus koordinator kokurikuler ini?')) return;
  await apiPost('/api/kokurikuler/koordinator/delete', { id });
  await loadAll();
}

onMounted(loadAll);
watch(() => appState.semesterAktif?.id, loadAll);
</script>
