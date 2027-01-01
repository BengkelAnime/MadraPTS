<template>
  <div>
    <!-- LEVEL 1 OPERATOR KPI STATS -->
    <div class="grid grid-5" style="margin-bottom:18px;">
      <div class="kpi-card" style="border-top-color:#059669;">
        <div class="kpi-label">Siswa Aktif ({{ jMeta.kode }})</div>
        <div class="kpi-value">{{ data.counts.siswa_aktif }}</div>
        <div class="kpi-sub">L: {{ data.counts.siswa_l }} • P: {{ data.counts.siswa_p }} • Alumni: {{ data.counts.siswa_alumni }}</div>
      </div>
      <div class="kpi-card" style="border-top-color:#321fdb;">
        <div class="kpi-label">Guru &amp; Pengampu</div>
        <div class="kpi-value">{{ data.counts.guru_aktif }}</div>
        <div class="kpi-sub">Total terdaftar: {{ data.counts.guru_total }} guru</div>
      </div>
      <div class="kpi-card" style="border-top-color:#0284c7;">
        <div class="kpi-label">Kelas / Rombel</div>
        <div class="kpi-value">{{ data.counts.kelas }}</div>
        <div class="kpi-sub">Mapel aktif: {{ data.counts.mapel }}</div>
      </div>
      <div class="kpi-card" style="border-top-color:#7c3aed;">
        <div class="kpi-label">Ekstrakurikuler</div>
        <div class="kpi-value">{{ data.counts.ekskul }}</div>
        <div class="kpi-sub">{{ data.counts.ekskul_peserta }} nilai peserta terisi</div>
      </div>
      <div class="kpi-card" style="border-top-color:#f59e0b;">
        <div class="kpi-label">Progres Nilai PTS</div>
        <div class="kpi-value">{{ persenGlobal }}%</div>
        <div class="progress-track" style="margin:6px 0 4px;">
          <div class="progress-fill" :style="{ width: persenGlobal + '%', background: persenGlobal === 100 ? '#059669' : '#f59e0b' }"></div>
        </div>
        <div class="kpi-sub">{{ data.counts.ajar_kirim }} / {{ data.counts.ajar_total }} mapel terkirim</div>
      </div>
    </div>

    <div class="grid grid-2" style="align-items:start;">
      <!-- RINGKASAN PROGRES PER KELAS -->
      <div class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Progres Pengumpulan Nilai Per Kelas</h3>
            <div class="card-sub">Semester {{ appState.semesterAktif?.nama }} {{ appState.semesterAktif?.tahun_ajaran_nama }}</div>
          </div>
          <div class="btn-row">
            <button class="btn btn-outline btn-sm" @click="navigate('status')">Detail Mapel</button>
            <button class="btn btn-indigo btn-sm" @click="navigate('cetak')">Cetak Rapor</button>
          </div>
        </div>
        <div class="card-body table-wrap">
          <table class="data-table">
            <thead><tr><th>Kelas</th><th>Kurikulum</th><th>Wali Kelas</th><th>Siswa</th><th>Progres Kirim</th></tr></thead>
            <tbody>
              <tr v-for="k in data.kelas_ringkasan" :key="k.id">
                <td><strong>{{ k.nama }}</strong></td>
                <td><span :class="['badge', Number(k.kurikulum_id) === 1 ? 'badge-blue' : 'badge-green']">{{ Number(k.kurikulum_id) === 1 ? 'K13' : 'Kurmer' }}</span></td>
                <td>{{ k.walas_nama || '-' }}</td>
                <td>{{ k.jumlah_siswa }}</td>
                <td style="min-width:130px;">
                  <div style="display:flex;justify-content:space-between;font-size:11.5px;margin-bottom:3px;">
                    <span>{{ k.mapel_kirim }}/{{ k.jumlah_mapel }} mapel</span>
                    <strong>{{ pct(k.mapel_kirim, k.jumlah_mapel) }}%</strong>
                  </div>
                  <div class="progress-track">
                    <div class="progress-fill" :style="{ width: pct(k.mapel_kirim, k.jumlah_mapel) + '%' }"></div>
                  </div>
                </td>
              </tr>
              <tr v-if="!data.kelas_ringkasan.length">
                <td colspan="5" style="text-align:center;color:var(--muted);padding:20px;">Belum ada kelas pada semester ini.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- PROGRES PENGERJAAN PER GURU PENGAMPU -->
      <div class="card">
        <div class="card-header">
          <div>
            <h3 class="card-title">Progres Pengerjaan Nilai Per Guru</h3>
            <div class="card-sub">Monitoring pengisian nilai dan pengiriman oleh tiap guru mapel</div>
          </div>
          <button class="btn btn-outline btn-sm" @click="navigate('guru')">Kelola Guru</button>
        </div>
        <div class="card-body table-wrap" style="max-height:360px;overflow-y:auto;">
          <table class="data-table">
            <thead><tr><th>Nama Guru</th><th>Mapel-Kelas</th><th>Siswa Dinilai</th><th>Terkirim</th></tr></thead>
            <tbody>
              <tr v-for="g in data.guru_progres" :key="g.guru_id">
                <td><strong>{{ g.guru_nama }}</strong></td>
                <td>{{ g.total_mapel_kelas }}</td>
                <td style="min-width:120px;">
                  <div style="font-size:11.5px;margin-bottom:3px;">{{ g.siswa_dinilai }} / {{ g.total_slot_siswa }} ({{ pct(g.siswa_dinilai, g.total_slot_siswa) }}%)</div>
                  <div class="progress-track">
                    <div class="progress-fill" :style="{ width: pct(g.siswa_dinilai, g.total_slot_siswa) + '%', background: '#2563eb' }"></div>
                  </div>
                </td>
                <td>
                  <span :class="['badge', Number(g.terkirim) === Number(g.total_mapel_kelas) && g.total_mapel_kelas > 0 ? 'badge-green' : 'badge-amber']">
                    {{ g.terkirim }} / {{ g.total_mapel_kelas }}
                  </span>
                </td>
              </tr>
              <tr v-if="!data.guru_progres.length">
                <td colspan="4" style="text-align:center;color:var(--muted);padding:20px;">Belum ada jadwal mengajar pada semester ini.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- AKTIVITAS LOGIN TERAKHIR (KHUSUS OPERATOR LEVEL 1) -->
    <div class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Aktivitas Login Terakhir</h3>
          <div class="card-sub">Log aktivitas login Operator, Wali Kelas, dan Guru pada aplikasi</div>
        </div>
        <span class="badge badge-indigo">Level 1 — Akses Penuh Operator</span>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Waktu</th><th>Pengguna</th><th>Username</th><th>Level</th><th>Keterangan</th><th>IP</th></tr></thead>
          <tbody>
            <tr v-for="l in data.recent_logins" :key="l.id">
              <td style="white-space:nowrap;">{{ l.created_at }}</td>
              <td><strong>{{ l.user_nama }}</strong></td>
              <td><code>{{ l.username }}</code></td>
              <td><span :class="['badge', l.user_role === 'guru' ? 'badge-blue' : 'badge-indigo']">{{ l.user_role }}</span></td>
              <td>{{ l.keterangan }}</td>
              <td><code>{{ l.ip_address || '-' }}</code></td>
            </tr>
            <tr v-if="!data.recent_logins.length">
              <td colspan="6" style="text-align:center;color:var(--muted);padding:16px;">Belum ada log aktivitas login.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, computed, onMounted, watch } from 'vue';
import { appState, activeJenjang, apiGet, navigate } from '../../api';

const jMeta = computed(() => activeJenjang());

const data = reactive({
  counts: { siswa_aktif: 0, siswa_l: 0, siswa_p: 0, siswa_alumni: 0, guru_aktif: 0, guru_total: 0, kelas: 0, mapel: 0, ajar_total: 0, ajar_kirim: 0, ekskul: 0, ekskul_peserta: 0 },
  kelas_ringkasan: [],
  guru_progres: [],
  recent_logins: [],
});

const pct = (a, b) => (Number(b) > 0 ? Math.min(100, Math.round((Number(a) / Number(b)) * 100)) : 0);
const persenGlobal = computed(() => pct(data.counts.ajar_kirim, data.counts.ajar_total));

async function load() {
  const res = await apiGet('/api/operator/dashboard');
  Object.assign(data.counts, res.data.counts || {});
  data.kelas_ringkasan = res.data.kelas_ringkasan || [];
  data.guru_progres = res.data.guru_progres || [];
  data.recent_logins = res.data.recent_logins || [];
}

onMounted(load);
watch(() => appState.semesterAktif?.id, load);
</script>
