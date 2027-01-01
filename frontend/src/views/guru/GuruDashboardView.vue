<template>
  <div>
    <!-- HEADER LEVEL AKSES (BEDAKAN LEVEL 2 WALI KELAS VS LEVEL 3 GURU MAPEL/EKSKUL) -->
    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Selamat Datang, {{ appState.user?.nama }}</h3>
          <div class="card-sub">
            Semester {{ appState.semesterAktif?.nama }} {{ appState.semesterAktif?.tahun_ajaran_nama }} — {{ appState.lembaga?.nama }}
          </div>
        </div>
        <div class="btn-row">
          <span :class="['badge', dash.level_tier === 2 ? 'badge-green' : 'badge-blue']" style="font-size:12px;padding:4px 10px;">
            {{ dash.level_tier === 2 ? 'Level 2 — Wali Kelas & Guru' : 'Level 3 — Guru Mapel / Ekstrakurikuler' }}
          </span>
        </div>
      </div>
      <div class="card-body">
        <div class="grid grid-4">
          <div class="kpi-card" style="border-top-color:#2563eb;">
            <div class="kpi-label">Kelas Diampu (Mapel)</div>
            <div class="kpi-value">{{ dash.ajar_list.length }}</div>
            <div class="kpi-sub">Terkirim: {{ terkirimCount }} / {{ dash.ajar_list.length }} mapel</div>
          </div>
          <div class="kpi-card" style="border-top-color:#059669;">
            <div class="kpi-label">Progres Nilai Saya</div>
            <div class="kpi-value">{{ pct(totalDinilaiSaya, totalSlotSaya) }}%</div>
            <div class="progress-track" style="margin:6px 0 4px;">
              <div class="progress-fill" :style="{ width: pct(totalDinilaiSaya, totalSlotSaya) + '%' }"></div>
            </div>
            <div class="kpi-sub">{{ totalDinilaiSaya }} / {{ totalSlotSaya }} siswa dinilai</div>
          </div>
          <div class="kpi-card" style="border-top-color:#7c3aed;">
            <div class="kpi-label">Pembina Ekskul</div>
            <div class="kpi-value">{{ dash.ekskul_list.length }}</div>
            <div class="kpi-sub">Total {{ totalPesertaEkskul }} siswa binaan</div>
          </div>
          <div v-if="dash.walas_summary" class="kpi-card" style="border-top-color:#f59e0b;">
            <div class="kpi-label">Wali Kelas {{ dash.walas_summary.kelas.nama }}</div>
            <div class="kpi-value">{{ dash.walas_summary.total_siswa }} <small style="font-size:13px;font-weight:600;">siswa</small></div>
            <div class="kpi-sub">L: {{ dash.walas_summary.siswa_l }} • P: {{ dash.walas_summary.siswa_p }} • Mapel terkirim: {{ dash.walas_summary.mapel_kirim }}/{{ dash.walas_summary.mapel_total }}</div>
          </div>
          <div v-else class="kpi-card" style="border-top-color:#64748b;">
            <div class="kpi-label">Peran Tugas Tambahan</div>
            <div class="kpi-value" style="font-size:18px;">{{ roleTagsText }}</div>
            <div class="kpi-sub">Akses khusus guru pengampu</div>
          </div>
        </div>
      </div>
    </div>

    <!-- PANEL KHUSUS LEVEL 2: STATISTIK & PROGRES KELAS PERWALIAN (TIDAK TAMPIL UNTUK GURU MAPEL BIASA) -->
    <div v-if="dash.walas_summary" class="card" style="border-left:4px solid #059669;">
      <div class="card-header">
        <div>
          <h3 class="card-title">Dashboard Wali Kelas — {{ dash.walas_summary.kelas.nama }}</h3>
          <div class="card-sub">
            Progres pengumpulan nilai seluruh guru mapel di kelas perwalian Anda •
            Absensi terisi: <strong>{{ dash.walas_summary.absen_terisi }}/{{ dash.walas_summary.total_siswa }}</strong> •
            Catatan Walas: <strong>{{ dash.walas_summary.catatan_terisi }}/{{ dash.walas_summary.total_siswa }}</strong>
          </div>
        </div>
        <button class="btn btn-primary btn-sm" @click="navigate('walas')">Buka Panel Wali Kelas &amp; Cetak Rapor</button>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Mata Pelajaran</th><th>Guru Pengampu</th><th>Siswa Dinilai</th><th>Progres</th><th>Status Kirim</th></tr></thead>
          <tbody>
            <tr v-for="m in dash.walas_summary.progres_mapel" :key="m.ajar_id">
              <td><strong>{{ m.mapel_nama }}</strong></td>
              <td>{{ m.guru_nama }}</td>
              <td>{{ m.siswa_dinilai }} / {{ dash.walas_summary.total_siswa }}</td>
              <td style="min-width:130px;">
                <div class="progress-track">
                  <div class="progress-fill" :style="{ width: pct(m.siswa_dinilai, dash.walas_summary.total_siswa) + '%' }"></div>
                </div>
              </td>
              <td>
                <span :class="['badge', Number(m.kirim_pengetahuan) ? 'badge-green' : 'badge-amber']">
                  {{ Number(m.kirim_pengetahuan) ? 'Sudah Kirim' : 'Belum Kirim' }}
                </span>
              </td>
            </tr>
            <tr v-if="!dash.walas_summary.progres_mapel.length">
              <td colspan="5" style="text-align:center;color:var(--muted);padding:16px;">Belum ada jadwal mapel di kelas perwalian ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- PANEL LEVEL 2 & LEVEL 3: DAFTAR KELAS MENGAJAR PRIBADI -->
    <div class="grid grid-2" style="align-items:start;">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Daftar Kelas &amp; Mapel yang Anda Ampu</h3></div>
        <div class="card-body table-wrap">
          <table class="data-table">
            <thead><tr><th>Mapel</th><th>Kelas</th><th>Progres</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
              <tr v-for="a in dash.ajar_list" :key="a.ajar_id">
                <td><strong>{{ a.mapel_nama }}</strong></td>
                <td>{{ a.kelas_nama }} <span class="badge badge-gray">{{ Number(a.kurikulum_id) === 1 ? 'K13' : 'Kurmer' }}</span></td>
                <td>{{ a.siswa_dinilai }}/{{ a.total_siswa }} ({{ pct(a.siswa_dinilai, a.total_siswa) }}%)</td>
                <td><span :class="['badge', Number(a.kirim_pengetahuan) ? 'badge-green' : 'badge-amber']">{{ Number(a.kirim_pengetahuan) ? 'Terkirim' : 'Draft' }}</span></td>
                <td><button class="btn btn-indigo btn-sm" @click="navigate('guru-nilai', { ajarId: a.ajar_id })">Input Nilai</button></td>
              </tr>
              <tr v-if="!dash.ajar_list.length">
                <td colspan="5" style="text-align:center;color:var(--muted);padding:20px;">Tidak ada jadwal mapel yang diampu semester ini.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div>
        <!-- EKSTRAKURIKULER BINAAN -->
        <div v-if="dash.ekskul_list.length" class="card">
          <div class="card-header"><h3 class="card-title">Ekstrakurikuler Binaan Anda</h3></div>
          <div class="card-body table-wrap">
            <table class="data-table">
              <thead><tr><th>Ekstrakurikuler</th><th>Peserta Dinilai</th><th>Aksi</th></tr></thead>
              <tbody>
                <tr v-for="e in dash.ekskul_list" :key="e.id">
                  <td><strong>{{ e.nama }}</strong></td>
                  <td>{{ e.jumlah_peserta }} siswa</td>
                  <td><button class="btn btn-primary btn-sm" @click="navigate('guru-ekskul', { mode: 'ekskul', targetId: e.id })">Input Nilai A-D</button></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- AKTIVITAS LOGIN PRIBADI -->
        <div class="card">
          <div class="card-header"><h3 class="card-title">Aktivitas Login Terakhir Anda</h3></div>
          <div class="card-body table-wrap">
            <table class="data-table">
              <thead><tr><th>Waktu</th><th>Keterangan</th><th>IP</th></tr></thead>
              <tbody>
                <tr v-for="l in dash.recent_logins" :key="l.id">
                  <td style="white-space:nowrap;">{{ l.created_at }}</td>
                  <td>{{ l.keterangan }}</td>
                  <td><code>{{ l.ip_address || '-' }}</code></td>
                </tr>
                <tr v-if="!dash.recent_logins.length">
                  <td colspan="3" style="text-align:center;color:var(--muted);">Belum ada riwayat login.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, computed, onMounted, watch } from 'vue';
import { appState, apiGet, navigate } from '../../api';

const dash = reactive({
  level_tier: 3,
  ajar_list: [],
  ekskul_list: [],
  walas_summary: null,
  recent_logins: [],
});

const pct = (a, b) => (Number(b) > 0 ? Math.min(100, Math.round((Number(a) / Number(b)) * 100)) : 0);
const terkirimCount = computed(() => dash.ajar_list.filter((a) => Number(a.kirim_pengetahuan) === 1).length);
const totalDinilaiSaya = computed(() => dash.ajar_list.reduce((s, a) => s + Number(a.siswa_dinilai || 0), 0));
const totalSlotSaya = computed(() => dash.ajar_list.reduce((s, a) => s + Number(a.total_siswa || 0), 0));
const totalPesertaEkskul = computed(() => dash.ekskul_list.reduce((s, e) => s + Number(e.jumlah_peserta || 0), 0));
const roleTagsText = computed(() => (appState.roleTags || []).join(' • ') || 'Guru');

async function load() {
  const res = await apiGet('/api/guru/dashboard');
  dash.level_tier = res.data.level_tier || 3;
  dash.ajar_list = res.data.ajar_list || [];
  dash.ekskul_list = res.data.ekskul_list || [];
  dash.walas_summary = res.data.walas_summary || null;
  dash.recent_logins = res.data.recent_logins || [];
}

onMounted(load);
watch(() => appState.semesterAktif?.id, load);
</script>
