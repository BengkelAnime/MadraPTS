<template>
  <div class="auth-bg" style="flex-direction:column;">
    <button
      type="button"
      class="theme-toggle-btn"
      style="position:fixed;top:16px;right:16px;z-index:20;"
      @click="toggleTheme"
      :title="appState.theme === 'dark' ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Malam'"
    >
      {{ appState.theme === 'dark' ? '☀️ Terang' : '🌙 Malam' }}
    </button>

    <div class="card" style="width:100%;max-width:440px;margin:0;border-radius:18px;overflow:hidden;box-shadow:var(--shadow-lg);animation:modalPop 0.3s var(--ease);">
      <div style="padding:28px 28px 14px;background:var(--surface);border-bottom:1px solid var(--border);">
        <div style="display:flex;align-items:center;gap:13px;">
          <img
            v-if="logoSrc"
            :src="logoSrc"
            alt="Logo"
            style="width:50px;height:50px;object-fit:contain;border-radius:12px;border:1px solid var(--border);padding:4px;background:#ffffff;"
          />
          <div v-else class="brand-monogram brand-monogram-lg">{{ appMonogram }}</div>
          <div style="min-width:0;">
            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
              <span style="font-size:12.5px;font-weight:700;color:var(--primary);letter-spacing:0.01em;">{{ appTitle }}</span>
              <span class="badge badge-green" style="font-size:10px;">{{ jMeta.kode }}</span>
            </div>
            <div style="font-size:19px;font-weight:800;color:var(--text-strong);line-height:1.2;margin-top:2px;">
              {{ branding?.nama || jMeta.nama_lengkap }}
            </div>
          </div>
        </div>
        <div style="font-size:12.5px;color:var(--muted);margin-top:10px;">
          Masuk ke portal <strong>Penilaian Tengah Semester (PTS / STS)</strong> menggunakan akun Operator atau Guru.
        </div>
      </div>

      <form class="card-body" style="padding:20px 28px 26px;" @submit.prevent="submit">
        <div class="form-group">
          <label class="form-label">Username / NUPTK / NIP</label>
          <input v-model="username" class="form-control" required autofocus placeholder="Masukkan username akun Anda" />
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="password-field-wrap">
            <input v-model="password" :type="showPass ? 'text' : 'password'" class="form-control" required placeholder="Masukkan password" />
            <button
              type="button"
              class="password-toggle-btn"
              @click="showPass = !showPass"
              :title="showPass ? 'Sembunyikan password' : 'Tampilkan password'"
            >
              {{ showPass ? '🙈' : '👁️' }}
            </button>
          </div>
        </div>

        <div class="grid grid-2" style="gap:10px;">
          <div class="form-group">
            <label class="form-label">Tahun Ajaran</label>
            <select v-model.number="tahunAjaranId" class="form-control" required>
              <option :value="0">- Pilih TA -</option>
              <option v-for="ta in appState.loginTahunAjaran" :key="ta.id" :value="Number(ta.id)">
                {{ ta.nama }}
              </option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Semester</label>
            <select v-model.number="semesterJenis" class="form-control" required>
              <option :value="0">- Pilih -</option>
              <option :value="1">Ganjil</option>
              <option :value="2">Genap</option>
            </select>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;padding:10.5px;font-size:14px;margin-top:6px;" :disabled="submitting">
          {{ submitting ? 'Memverifikasi...' : 'Masuk ke Aplikasi' }}
        </button>

        <div style="margin-top:16px;padding-top:12px;border-top:1px solid var(--border);font-size:11.5px;color:var(--muted);line-height:1.55;">
          <div><strong>{{ branding?.nama || jMeta.nama_lengkap }}</strong><span v-if="branding?.npsn"> • NPSN: {{ branding.npsn }}</span></div>
          <div>Sistem Mandiri Penilaian Tengah Semester • Operator, Wali Kelas &amp; Guru</div>
        </div>
      </form>
    </div>

    <footer class="auth-footer no-print">
      <span>&copy; 2027 BengkelAnime</span>
      <span class="footer-sep">|</span>
      <a href="https://github.com/BengkelAnime" target="_blank" rel="noopener noreferrer">GitHub</a>
      <span class="footer-sep">|</span>
      <a href="https://www.youtube.com/@bengkelnime" target="_blank" rel="noopener noreferrer">YouTube</a>
    </footer>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { appState, activeJenjang, apiPost, assetUrl, hydrateMe, notify, toggleTheme } from '../api';

const jMeta = computed(() => activeJenjang());

const username = ref('');
const password = ref('');
const showPass = ref(false);
const tahunAjaranId = ref(0);
const semesterJenis = ref(1);
const submitting = ref(false);

const branding = computed(() => appState.branding);
const appTitle = computed(() => (branding.value?.judul_aplikasi || 'Rapor Digital Tengah Semester Madrasah').trim());
const appMonogram = computed(() => {
  const words = appTitle.value.split(/\s+/).filter(Boolean);
  return (words.slice(0, 2).map((w) => w[0]).join('') || 'RD').toUpperCase();
});
const logoSrc = computed(() =>
  branding.value?.logo ? assetUrl(branding.value.logo)
    : (branding.value?.logo_kanan ? assetUrl(branding.value.logo_kanan) : '')
);

onMounted(() => {
  if (appState.defaultSemester) {
    tahunAjaranId.value = Number(appState.defaultSemester.tahun_ajaran_id);
    semesterJenis.value = Number(appState.defaultSemester.jenis);
  } else if (appState.loginTahunAjaran.length) {
    tahunAjaranId.value = Number(appState.loginTahunAjaran[0].id);
    semesterJenis.value = 1;
  }
});

async function submit() {
  if (!tahunAjaranId.value || !semesterJenis.value) {
    notify('Pilih Tahun Ajaran dan Semester terlebih dahulu.', 'error');
    return;
  }
  submitting.value = true;
  try {
    const res = await apiPost('/api/auth/login', {
      username: username.value,
      password: password.value,
      tahun_ajaran_id: tahunAjaranId.value,
      semester_jenis: semesterJenis.value,
    });
    hydrateMe(res.data);
    appState.activePage = 'dashboard';
    notify(`Selamat datang, ${res.data.user.nama}! (${res.data.semester_aktif.nama} ${res.data.semester_aktif.tahun_ajaran_nama})`);
  } catch {
    // toast shown by apiPost
  } finally {
    submitting.value = false;
  }
}
</script>
