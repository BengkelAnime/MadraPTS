<template>
  <div v-if="ws.kelas">
    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Panel Wali Kelas — {{ ws.kelas.nama }}</h3>
          <div style="font-size:12.5px;color:var(--muted);">
            {{ Number(ws.kelas.kurikulum_id) === 1 ? 'Kurikulum 2013' : 'Kurikulum Merdeka' }} • {{ ws.siswas.length }} Siswa Aktif
          </div>
        </div>
        <div class="btn-row">
          <button class="btn btn-indigo btn-sm" @click="openPrint(0, 'rapor')">🖨️ Semua Rapor</button>
          <button class="btn btn-sky btn-sm" @click="openPrint(0, 'nilai')">🖨️ Semua Nilai</button>
          <button class="btn btn-warning btn-sm" @click="openPrint(0, 'sampul')">🖨️ Sampul</button>
          <button class="btn btn-dark btn-sm" @click="openPrint(0, 'identitas')">🖨️ Identitas</button>
          <button class="btn btn-danger btn-sm" @click="openPrint(0, 'legger')">📄 Legger PDF</button>
          <a :href="apiUrl('/api/cetak/legger-excel?kelas_id=' + ws.kelas.id)" class="btn btn-primary btn-sm">📊 Legger Excel</a>
        </div>
      </div>

      <div class="card-body">
        <div class="tabs">
          <button :class="['tab-btn', tab === 'siswa' ? 'active' : '']" @click="tab = 'siswa'">Data Siswa &amp; Rapor</button>
          <button :class="['tab-btn', tab === 'absen' ? 'active' : '']" @click="tab = 'absen'">Absensi</button>
          <button :class="['tab-btn', tab === 'catatan' ? 'active' : '']" @click="tab = 'catatan'">Catatan Wali Kelas</button>
          <button :class="['tab-btn', tab === 'prestasi' ? 'active' : '']" @click="tab = 'prestasi'">Prestasi</button>
          <button v-if="Number(ws.kelas.kurikulum_id) === 1" :class="['tab-btn', tab === 'sikap' ? 'active' : '']" @click="tab = 'sikap'">Sikap Spiritual &amp; Sosial (K13)</button>
          <button :class="['tab-btn', tab === 'status' ? 'active' : '']" @click="tab = 'status'">Status Nilai Mapel</button>
        </div>

        <!-- SISWA & CETAK RAPOR -->
        <div v-if="tab === 'siswa'">
          <div class="table-toolbar">
            <span style="font-size:12.5px;color:var(--muted);">Menampilkan <strong>{{ filteredWalasSiswas.length }}</strong> dari {{ ws.siswas.length }} siswa</span>
            <SearchInput v-model="siswaSearch" placeholder="Cari nama / NIS / NISN siswa..." width="260px" />
          </div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>No</th><th>NIS</th><th>NISN</th><th>Nama Siswa</th><th>L/P</th><th>Cetak Rapor PTS</th></tr></thead>
              <tbody>
                <tr v-for="(s, idx) in filteredWalasSiswas" :key="s.id">
                <td>{{ idx + 1 }}</td>
                <td>{{ s.nis_lokal }}</td>
                <td>{{ s.nisn || '-' }}</td>
                <td><strong>{{ s.nama }}</strong></td>
                <td>{{ s.jk }}</td>
                <td class="btn-row">
                  <button class="btn btn-outline btn-sm" @click="openEditSiswa(s)">Biodata</button>
                  <button class="btn btn-danger btn-sm" @click="openPrint(s.id, 'nilai')">Nilai</button>
                  <button class="btn btn-sky btn-sm" @click="openPrint(s.id, 'rapor')">Rapor</button>
                  <button class="btn btn-indigo btn-sm" @click="openPrint(s.id, 'rekap')">Rekap</button>
                  <button class="btn btn-warning btn-sm" @click="openPrint(s.id, 'sampul')">Sampul</button>
                  <button class="btn btn-dark btn-sm" @click="openPrint(s.id, 'identitas')">Identitas</button>
                </td>
              </tr>
            </tbody>
          </table>
          </div>
        </div>

        <!-- ABSENSI -->
        <div v-if="tab === 'absen'">
          <div style="text-align:right;margin-bottom:10px;"><button class="btn btn-primary btn-sm" @click="saveAbsen">Simpan Absensi</button></div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>No</th><th>Nama Siswa</th><th style="width:110px;">Sakit</th><th style="width:110px;">Izin</th><th style="width:110px;">Alpha</th></tr></thead>
              <tbody>
                <tr v-for="(s, idx) in ws.siswas" :key="s.id">
                  <td>{{ idx + 1 }}</td>
                  <td>{{ s.nama }}</td>
                  <td><input v-model.number="absenForm[s.id].sakit" type="number" min="0" class="form-control form-control-sm" /></td>
                  <td><input v-model.number="absenForm[s.id].izin" type="number" min="0" class="form-control form-control-sm" /></td>
                  <td><input v-model.number="absenForm[s.id].alpha" type="number" min="0" class="form-control form-control-sm" /></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- CATATAN -->
        <div v-if="tab === 'catatan'">
          <div style="text-align:right;margin-bottom:10px;"><button class="btn btn-primary btn-sm" @click="saveCatatan">Simpan Semua Catatan</button></div>
          <div class="table-wrap">
            <table class="data-table">
              <thead><tr><th>No</th><th style="width:240px;">Nama Siswa</th><th>Catatan Wali Kelas untuk Rapor PTS</th></tr></thead>
              <tbody>
                <tr v-for="(s, idx) in ws.siswas" :key="s.id">
                  <td>{{ idx + 1 }}</td>
                  <td><strong>{{ s.nama }}</strong></td>
                  <td><textarea v-model="catatanForm[s.id]" rows="2" class="form-control form-control-sm" placeholder="Contoh: Tingkatkan kedisiplinan dan pertahankan semangat belajar..."></textarea></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- PRESTASI -->
        <div v-if="tab === 'prestasi'">
          <div class="grid grid-3" style="margin-bottom:14px;">
            <select v-model="prestasiForm.siswa_id" class="form-control">
              <option value="">-- Pilih Siswa --</option>
              <option v-for="s in ws.siswas" :key="s.id" :value="s.id">{{ s.nama }}</option>
            </select>
            <input v-model="prestasiForm.jenis" class="form-control" placeholder="Jenis Prestasi (Akademik / Non-Akademik)" />
            <div class="btn-row">
              <input v-model="prestasiForm.keterangan" class="form-control" placeholder="Keterangan (Juara 1 ...)" />
              <button class="btn btn-primary btn-sm" @click="addPrestasi">+ Tambah</button>
            </div>
          </div>
          <table class="data-table">
            <thead><tr><th>Siswa</th><th>Jenis</th><th>Keterangan</th><th>Aksi</th></tr></thead>
            <tbody>
              <tr v-for="p in ws.prestasi" :key="p.id">
                <td>{{ siswaName(p.siswa_id) }}</td>
                <td><strong>{{ p.jenis }}</strong></td>
                <td>{{ p.keterangan }}</td>
                <td><button class="btn btn-danger btn-sm" @click="delPrestasi(p.id)">Hapus</button></td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- SIKAP K13 -->
        <div v-if="tab === 'sikap'">
          <div class="btn-row" style="justify-content:space-between;margin-bottom:10px;">
            <select v-model="sikapJenis" class="form-control form-control-sm" style="width:220px;">
              <option value="spiritual">Sikap Spiritual (KI-1)</option>
              <option value="sosial">Sikap Sosial (KI-2)</option>
            </select>
            <button class="btn btn-primary btn-sm" @click="saveSikap">Simpan Sikap {{ sikapJenis }}</button>
          </div>
          <table class="data-table">
            <thead><tr><th>No</th><th>Nama Siswa</th><th style="width:140px;">Predikat</th><th>Deskripsi Sikap</th></tr></thead>
            <tbody>
              <tr v-for="(s, idx) in ws.siswas" :key="s.id">
                <td>{{ idx + 1 }}</td>
                <td>{{ s.nama }}</td>
                <td>
                  <select v-model="sikapForm[sikapJenis][s.id].predikat" class="form-control form-control-sm">
                    <option value="Sangat Baik">Sangat Baik</option>
                    <option value="Baik">Baik</option>
                    <option value="Cukup">Cukup</option>
                    <option value="Kurang">Kurang</option>
                  </select>
                </td>
                <td><textarea v-model="sikapForm[sikapJenis][s.id].deskripsi" rows="1" class="form-control form-control-sm"></textarea></td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- STATUS NILAI MAPEL -->
        <div v-if="tab === 'status'" class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Mapel</th><th>Guru Pengampu</th><th>Terisi</th><th>Status Kirim</th><th>Kunci</th></tr></thead>
            <tbody>
              <tr v-for="st in ws.status_nilai" :key="st.ajar_id">
                <td><strong>{{ st.mapel_nama }}</strong></td>
                <td>{{ st.guru_nama }}</td>
                <td>{{ st.terisi }} / {{ ws.siswas.length }} siswa</td>
                <td><span :class="['badge', Number(st.kirim_pengetahuan) ? 'badge-green' : 'badge-amber']">{{ Number(st.kirim_pengetahuan) ? 'Terkirim' : 'Draft' }}</span></td>
                <td>
                  <button :class="['btn btn-sm', Number(st.lock_nilai) ? 'btn-danger' : 'btn-outline']" @click="toggleLock(st.ajar_id)">
                    {{ Number(st.lock_nilai) ? 'Terkunci' : 'Terbuka' }}
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MODAL EDIT BIODATA SISWA OLEH WALI KELAS -->
    <div v-if="editSiswaModal" class="modal-backdrop" @click.self="editSiswaModal = false">
      <div class="modal-box modal-lg">
        <div class="modal-header"><h3 class="card-title">Edit Biodata Siswa — {{ editSiswaForm.nama }}</h3><button class="btn btn-outline btn-sm" @click="editSiswaModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveBiodataSiswa">
          <div class="grid grid-3">
            <div class="form-group"><label class="form-label">NIS Lokal *</label><input v-model="editSiswaForm.nis_lokal" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">NISN (10 digit)</label><input v-model="editSiswaForm.nisn" class="form-control" maxlength="10" /></div>
            <div class="form-group"><label class="form-label">Jenis Kelamin</label><select v-model="editSiswaForm.jk" class="form-control"><option value="L">L</option><option value="P">P</option></select></div>
            <div class="form-group" style="grid-column:span 2;"><label class="form-label">Nama Lengkap *</label><input v-model="editSiswaForm.nama" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Agama</label><input v-model="editSiswaForm.agama" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Tempat Lahir</label><input v-model="editSiswaForm.tempat_lahir" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Tanggal Lahir</label><input v-model="editSiswaForm.tgl_lahir" type="date" class="form-control" /></div>
            <div class="form-group"><label class="form-label">No HP</label><input v-model="editSiswaForm.no_hp" class="form-control" /></div>
            <div class="form-group" style="grid-column:span 3;"><label class="form-label">Alamat Siswa</label><input v-model="editSiswaForm.alamat" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Nama Ayah</label><input v-model="editSiswaForm.nama_ayah" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Nama Ibu</label><input v-model="editSiswaForm.nama_ibu" class="form-control" /></div>
            <div class="form-group"><label class="form-label">Alamat Orang Tua</label><input v-model="editSiswaForm.alamat_ortu" class="form-control" /></div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="editSiswaModal = false">Batal</button><button type="submit" class="btn btn-primary">Simpan Biodata</button></div>
        </form>
      </div>
    </div>

    <RaporPrintModal v-if="printState.open" :kelas-id="ws.kelas.id" :siswa-id="printState.siswaId" :mode="printState.mode" @close="printState.open = false" />
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, apiGet, apiPost, apiUrl, notify } from '../../api';
import RaporPrintModal from '../../components/RaporPrintModal.vue';
import SearchInput from '../../components/SearchInput.vue';

const props = defineProps({ initialTab: { type: String, default: 'siswa' } });
const tab = ref(props.initialTab);
watch(() => props.initialTab, (v) => { tab.value = v; });
const ws = reactive({ kelas: null, siswas: [], prestasi: [], status_nilai: [] });
const siswaSearch = ref('');
const filteredWalasSiswas = computed(() => {
  const q = siswaSearch.value.trim().toLowerCase();
  if (!q) return ws.siswas;
  return ws.siswas.filter((s) => `${s.nama || ''} ${s.nis_lokal || ''} ${s.nisn || ''}`.toLowerCase().includes(q));
});
const absenForm = reactive({});
const catatanForm = reactive({});
const prestasiForm = reactive({ siswa_id: '', jenis: '', keterangan: '' });
const sikapJenis = ref('spiritual');
const sikapForm = reactive({ spiritual: {}, sosial: {} });
const printState = reactive({ open: false, siswaId: 0, mode: 'rapor' });
const editSiswaModal = ref(false);
const editSiswaForm = reactive({});

async function load() {
  const res = await apiGet('/api/walas/workspace');
  const d = res.data;
  ws.kelas = d.kelas;
  ws.siswas = d.siswas || [];
  ws.prestasi = d.prestasi || [];
  ws.status_nilai = d.status_nilai || [];

  for (const s of ws.siswas) {
    const ab = d.absen?.[s.id] || {};
    absenForm[s.id] = { siswa_id: s.id, sakit: Number(ab.sakit || 0), izin: Number(ab.izin || 0), alpha: Number(ab.alpha || 0) };
    catatanForm[s.id] = d.catatan?.[s.id] || '';
    for (const j of ['spiritual', 'sosial']) {
      const sk = d.sikap?.[j]?.[s.id] || {};
      sikapForm[j][s.id] = { siswa_id: s.id, predikat: sk.predikat || 'Baik', deskripsi: sk.deskripsi || '' };
    }
  }
}

function siswaName(id) {
  return ws.siswas.find((x) => Number(x.id) === Number(id))?.nama || '-';
}

async function saveAbsen() {
  await apiPost('/api/walas/absen', { items: ws.siswas.map((s) => absenForm[s.id]) });
  notify('Absensi siswa disimpan.');
}

async function saveCatatan() {
  await apiPost('/api/walas/catatan', { items: ws.siswas.map((s) => ({ siswa_id: s.id, catatan: catatanForm[s.id] })) });
  notify('Catatan wali kelas disimpan.');
}

async function addPrestasi() {
  await apiPost('/api/walas/prestasi', prestasiForm);
  Object.assign(prestasiForm, { siswa_id: '', jenis: '', keterangan: '' });
  notify('Prestasi ditambahkan.');
  await load();
}

async function delPrestasi(id) {
  await apiPost('/api/walas/prestasi/delete', { id });
  await load();
}

async function saveSikap() {
  await apiPost('/api/walas/sikap', { jenis: sikapJenis.value, items: ws.siswas.map((s) => sikapForm[sikapJenis.value][s.id]) });
  notify('Sikap disimpan.');
}

async function toggleLock(ajarId) {
  await apiPost('/api/master/ajar/lock', { ajar_id: ajarId });
  await load();
}

function openPrint(siswaId, mode = 'rapor') {
  printState.siswaId = siswaId;
  printState.mode = mode;
  printState.open = true;
}

function openEditSiswa(s) {
  Object.assign(editSiswaForm, { ...s });
  editSiswaModal.value = true;
}

async function saveBiodataSiswa() {
  await apiPost('/api/siswa', editSiswaForm);
  editSiswaModal.value = false;
  notify('Biodata siswa berhasil diperbarui.');
  await load();
}

onMounted(() => {
  if (appState.pageParams?.search) siswaSearch.value = appState.pageParams.search;
  load();
});
watch(() => appState.pageParams?.search, (v) => { if (v) siswaSearch.value = v; });
watch(() => appState.semesterAktif?.id, load);
</script>
