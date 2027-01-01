<template>
  <div class="modal-backdrop" style="align-items:flex-start;padding-top:10vh;" @click.self="$emit('close')">
    <div class="modal-box" style="max-width:600px;">
      <div style="padding:12px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input
          ref="inputRef"
          v-model="q"
          type="text"
          placeholder="Cari menu, nama siswa, NISN, guru, kelas, mapel, atau ekstrakurikuler..."
          style="flex:1;border:none;outline:none;background:transparent;color:var(--text-strong);font-size:14.5px;font-family:inherit;"
          @keydown.esc="$emit('close')"
        />
        <button v-if="q" type="button" class="btn btn-outline btn-sm" @click="q = ''">Hapus</button>
        <span class="kbd-hint">ESC</span>
      </div>

      <div class="modal-body" style="padding:10px 12px;max-height:64vh;">
        <div v-if="loading" style="padding:14px;text-align:center;color:var(--muted);font-size:13px;">Mencari data...</div>

        <!-- MENU CEPAT -->
        <div v-if="filteredMenus.length">
          <div class="cmd-section-title">Navigasi Cepat</div>
          <button v-for="m in filteredMenus" :key="m.page + m.label" class="cmd-item" @click="goMenu(m)">
            <span>{{ m.icon }} <strong>{{ m.label }}</strong></span>
            <span class="badge badge-gray">{{ m.group }}</span>
          </button>
        </div>

        <!-- HASIL SISWA -->
        <div v-if="results.siswa.length">
          <div class="cmd-section-title">Siswa ({{ results.siswa.length }})</div>
          <button v-for="s in results.siswa" :key="'s-' + s.id" class="cmd-item" @click="openSiswa(s)">
            <div>
              <strong>{{ s.nama }}</strong>
              <div style="font-size:11.5px;color:var(--muted);">NIS: {{ s.nis_lokal }} • NISN: {{ s.nisn || '-' }}</div>
            </div>
            <span class="badge badge-blue">{{ s.kelas_nama || (s.status !== 'aktif' ? s.status : 'Belum di kelas') }}</span>
          </button>
        </div>

        <!-- HASIL GURU -->
        <div v-if="results.guru.length">
          <div class="cmd-section-title">Guru ({{ results.guru.length }})</div>
          <button v-for="g in results.guru" :key="'g-' + g.id" class="cmd-item" @click="openGuru(g)">
            <div>
              <strong>{{ g.nama }}</strong>
              <div style="font-size:11.5px;color:var(--muted);">Username: {{ g.username }} • NUPTK: {{ g.nuptk || '-' }}</div>
            </div>
            <span :class="['badge', Number(g.aktif) ? 'badge-green' : 'badge-red']">{{ Number(g.aktif) ? 'Aktif' : 'Nonaktif' }}</span>
          </button>
        </div>

        <!-- HASIL KELAS / MENGAJAR -->
        <div v-if="results.kelas.length">
          <div class="cmd-section-title">{{ isOperator ? 'Kelas / Rombel' : 'Kelas Mengajar Anda' }} ({{ results.kelas.length }})</div>
          <button v-for="k in results.kelas" :key="'k-' + (k.ajar_id || k.id)" class="cmd-item" @click="openKelas(k)">
            <div>
              <strong>{{ k.ajar_id ? `${k.mapel_nama} — ${k.kelas_nama}` : k.nama }}</strong>
              <div v-if="k.walas_nama" style="font-size:11.5px;color:var(--muted);">Wali Kelas: {{ k.walas_nama }}</div>
            </div>
            <span class="badge badge-indigo">{{ k.ajar_id ? 'Input Nilai' : `Tingkat ${k.tingkat}` }}</span>
          </button>
        </div>

        <!-- HASIL MAPEL -->
        <div v-if="results.mapel.length">
          <div class="cmd-section-title">Mata Pelajaran ({{ results.mapel.length }})</div>
          <button v-for="mp in results.mapel" :key="'m-' + mp.id" class="cmd-item" @click="openMapel(mp)">
            <span><strong>{{ mp.nama }}</strong> <small style="color:var(--muted);">({{ mp.kode }})</small></span>
            <span class="badge badge-gray">{{ mp.kelompok }}</span>
          </button>
        </div>

        <!-- HASIL EKSKUL -->
        <div v-if="results.ekskul.length">
          <div class="cmd-section-title">Ekstrakurikuler ({{ results.ekskul.length }})</div>
          <button v-for="e in results.ekskul" :key="'e-' + e.id" class="cmd-item" @click="openEkskul(e)">
            <span><strong>{{ e.nama }}</strong></span>
            <span class="badge badge-green">{{ e.pembina_nama || 'Buka Ekskul' }}</span>
          </button>
        </div>

        <div
          v-if="!loading && q.trim().length >= 2 && !filteredMenus.length && !hasDataResults"
          style="padding:26px;text-align:center;color:var(--muted);"
        >
          Tidak ditemukan hasil untuk "<strong>{{ q }}</strong>".
        </div>
        <div v-if="!q.trim()" style="padding:8px 10px;font-size:12px;color:var(--muted);border-top:1px solid var(--border);margin-top:6px;">
          Ketik minimal 2 huruf untuk mencari Siswa, Guru, Kelas, Mapel, atau Ekstrakurikuler secara langsung.
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, apiGet, navigate } from '../api';

const emit = defineEmits(['close']);
const inputRef = ref(null);
const q = ref('');
const loading = ref(false);
const results = reactive({ siswa: [], guru: [], kelas: [], mapel: [], ekskul: [] });
let timer = null;

const isOperator = computed(() => ['proktor', 'staf'].includes(appState.user?.role));

const allMenus = computed(() => {
  if (isOperator.value) {
    const list = [
      { icon: '📊', label: 'Dashboard Operator', group: 'Utama', page: 'dashboard' },
      { icon: '🏫', label: 'Profil Madrasah & Logo Kop', group: 'Utama', page: 'profil' },
      { icon: '⚙️', label: 'Pengaturan Login, Tema & PTS', group: 'Lembaga', page: 'pengaturan' },
      { icon: '📘', label: 'Master Mata Pelajaran', group: 'Lembaga', page: 'mapel' },
      { icon: '🏛️', label: 'Kelas / Rombel', group: 'Lembaga', page: 'kelas' },
      { icon: '👨‍🏫', label: 'Data Guru & Akses 2 Arah', group: 'Guru', page: 'guru' },
      { icon: '📅', label: 'Pembagian Mengajar', group: 'Guru', page: 'ajar' },
      { icon: '🎓', label: 'Data Siswa & Import Excel', group: 'Siswa', page: 'siswa' },
      { icon: '🔄', label: 'Pindah / Naik Kelas / Luluskan', group: 'Siswa', page: 'siklus' },
      { icon: '🧾', label: 'Data Alumni / Mutasi', group: 'Siswa', page: 'alumni' },
      { icon: '🌱', label: 'Target & Pembina P5RA', group: 'Kokurikuler', page: 'p5ra-target' },
      { icon: '⚽', label: 'Data Ekstrakurikuler', group: 'Rapor PTS', page: 'ekskul' },
      { icon: '🎯', label: 'Nilai KKM / KKTP', group: 'Rapor PTS', page: 'kkm' },
      { icon: '🎨', label: 'Pengaturan Penataan Cetak Rapor', group: 'Rapor PTS', page: 'atur-cetak' },
      { icon: '📈', label: 'Status & Progres Nilai Guru', group: 'Rapor PTS', page: 'status' },
      { icon: '🖨️', label: 'Cetak Rapor PTS & Legger', group: 'Rapor PTS', page: 'cetak' },
    ];
    if (appState.user?.role === 'proktor') {
      list.push(
        { icon: '👥', label: 'Admin Aplikasi', group: 'Administrasi', page: 'admin' },
        { icon: '💾', label: 'Backup & Restore ZIP', group: 'Administrasi', page: 'backup' }
      );
    }
    return list;
  }
  const gList = [{ icon: '📊', label: 'Dashboard Guru', group: 'Utama', page: 'dashboard' }];
  if (appState.guruContext?.walas) {
    gList.push({ icon: '🏅', label: `Panel Wali Kelas (${appState.guruContext.walas.nama})`, group: 'Wali Kelas', page: 'walas' });
  }
  for (const mp of appState.guruContext?.dataajar || []) {
    for (const k of mp.kelas || []) {
      gList.push({ icon: '📘', label: `Nilai ${mp.nama_mapel} — ${k.nama_kelas}`, group: 'Mapel', page: 'guru-nilai', params: { ajarId: k.ajar_id } });
    }
  }
  return gList;
});

const filteredMenus = computed(() => {
  const s = q.value.trim().toLowerCase();
  if (!s) return allMenus.value.slice(0, 6);
  return allMenus.value.filter((m) => m.label.toLowerCase().includes(s) || m.group.toLowerCase().includes(s)).slice(0, 6);
});

const hasDataResults = computed(() =>
  results.siswa.length || results.guru.length || results.kelas.length || results.mapel.length || results.ekskul.length
);

watch(q, (val) => {
  clearTimeout(timer);
  const s = val.trim();
  if (s.length < 2) {
    Object.assign(results, { siswa: [], guru: [], kelas: [], mapel: [], ekskul: [] });
    loading.value = false;
    return;
  }
  loading.value = true;
  timer = setTimeout(async () => {
    try {
      const res = await apiGet(`/api/search?q=${encodeURIComponent(s)}`, { silent: true });
      Object.assign(results, res.data || { siswa: [], guru: [], kelas: [], mapel: [], ekskul: [] });
    } catch {
      Object.assign(results, { siswa: [], guru: [], kelas: [], mapel: [], ekskul: [] });
    } finally {
      loading.value = false;
    }
  }, 180);
});

function goMenu(m) {
  navigate(m.page, m.params || {});
  emit('close');
}
function openSiswa(s) {
  if (isOperator.value) {
    navigate(s.status === 'aktif' ? 'siswa' : 'alumni', { search: s.nama });
  } else {
    navigate('walas', { search: s.nama });
  }
  emit('close');
}
function openGuru(g) {
  navigate('guru', { search: g.nama });
  emit('close');
}
function openKelas(k) {
  if (k.ajar_id) {
    navigate('guru-nilai', { ajarId: k.ajar_id });
  } else {
    navigate('kelas', { search: k.nama });
  }
  emit('close');
}
function openMapel(mp) {
  navigate('mapel', { search: mp.nama });
  emit('close');
}
function openEkskul(e) {
  if (isOperator.value) navigate('ekskul', { search: e.nama });
  else navigate('guru-ekskul', { mode: 'ekskul', targetId: e.id });
  emit('close');
}

onMounted(() => {
  inputRef.value?.focus();
});
</script>
