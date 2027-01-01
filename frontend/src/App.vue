<template>
  <!-- TOAST NOTIFICATIONS -->
  <TransitionGroup name="toast" tag="div" class="toast-stack no-print">
    <div v-for="t in appState.toasts" :key="t.id" :class="['toast-item', 'toast-' + t.type]">{{ t.message }}</div>
  </TransitionGroup>

  <!-- LOADING INITIAL -->
  <div v-if="!appState.checked" class="auth-bg">
    <div style="color:var(--text-strong);font-size:15.5px;font-weight:700;">Memuat Rapor Digital Tengah Semester Madrasah...</div>
  </div>

  <!-- FIRST-RUN SETUP WIZARD -->
  <SetupWizard v-else-if="!appState.installed" />

  <!-- LOGIN PAGE (PILIH TAHUN AJARAN & SEMESTER) -->
  <LoginView v-else-if="!appState.user" />

  <!-- MAIN APPLICATION SHELL -->
  <div v-else class="app-shell">
    <!-- SIDEBAR MINIMALIS MADRAPTS -->
    <aside :class="['sidebar no-print', mobileMenu ? 'open' : '']">
      <div class="sidebar-brand">
        <img v-if="logoSrc" :src="logoSrc" alt="Logo" />
        <div v-else class="brand-monogram">{{ appMonogram }}</div>
        <div style="min-width:0;">
          <div class="sidebar-brand-title" :title="appTitle">
            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ appTitle }}</span>
            <span class="badge badge-green" style="font-size:10px;padding:1.5px 6px;flex-shrink:0;">{{ jMeta.kode }}</span>
          </div>
          <div class="sidebar-brand-sub" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ appState.lembaga?.nama || jMeta.nama_lengkap }}</div>
        </div>
      </div>

      <!-- KARTU PERIODE SEMESTER AKTIF -->
      <button class="period-card" @click="openSemModal" title="Klik untuk ganti Tahun Ajaran / Semester">
        <div style="display:flex;align-items:center;gap:9px;min-width:0;">
          <span class="period-dot"></span>
          <div style="min-width:0;">
            <div style="font-size:10.5px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:0.04em;">Periode Aktif</div>
            <div style="font-size:12.5px;font-weight:700;color:var(--text-strong);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
              {{ appState.semesterAktif?.nama }} • {{ appState.semesterAktif?.tahun_ajaran_nama }}
            </div>
          </div>
        </div>
        <span class="badge badge-gray" style="font-size:10px;">Ganti</span>
      </button>

      <!-- ================= MENU LEVEL 1: OPERATOR / PROKTOR ================= -->
      <template v-if="isOperator">
        <button :class="['nav-item', page === 'dashboard' ? 'active' : '']" @click="go('dashboard')">
          <span class="nav-item-left"><span class="nav-icon">📊</span> Dashboard</span>
        </button>
        <button :class="['nav-item', page === 'profil' ? 'active' : '']" @click="go('profil')">
          <span class="nav-item-left"><span class="nav-icon">🏫</span> Profil Madrasah</span>
        </button>

        <div class="nav-section">Pengaturan</div>

        <!-- Dropdown Lembaga -->
        <button :class="['nav-item nav-dropdown-toggle', openMenu.lembaga ? 'open' : '']" @click="toggleMenu('lembaga')">
          <span class="nav-item-left"><span class="nav-icon">⚙️</span> Lembaga</span>
          <span :class="['nav-chevron', openMenu.lembaga ? 'open' : '']">▸</span>
        </button>
        <Transition name="accordion">
          <div v-if="openMenu.lembaga" class="nav-dropdown-group">
            <button :class="['nav-item nav-sub', page === 'pengaturan' ? 'active' : '']" @click="go('pengaturan')">Pengaturan</button>
            <button :class="['nav-item nav-sub', page === 'mapel' ? 'active' : '']" @click="go('mapel')">Mata Pelajaran</button>
            <button :class="['nav-item nav-sub', page === 'kelas' ? 'active' : '']" @click="go('kelas')">Kelas</button>
          </div>
        </Transition>

        <!-- Dropdown Guru -->
        <button :class="['nav-item nav-dropdown-toggle', openMenu.guru ? 'open' : '']" @click="toggleMenu('guru')">
          <span class="nav-item-left"><span class="nav-icon">👨‍🏫</span> Guru</span>
          <span :class="['nav-chevron', openMenu.guru ? 'open' : '']">▸</span>
        </button>
        <Transition name="accordion">
          <div v-if="openMenu.guru" class="nav-dropdown-group">
            <button :class="['nav-item nav-sub', page === 'guru' ? 'active' : '']" @click="go('guru')">Data Guru</button>
            <button :class="['nav-item nav-sub', page === 'ajar' ? 'active' : '']" @click="go('ajar')">Mengajar</button>
          </div>
        </Transition>

        <!-- Dropdown Siswa -->
        <button :class="['nav-item nav-dropdown-toggle', openMenu.siswa ? 'open' : '']" @click="toggleMenu('siswa')">
          <span class="nav-item-left"><span class="nav-icon">🎓</span> Siswa</span>
          <span :class="['nav-chevron', openMenu.siswa ? 'open' : '']">▸</span>
        </button>
        <Transition name="accordion">
          <div v-if="openMenu.siswa" class="nav-dropdown-group">
            <button :class="['nav-item nav-sub', page === 'siswa' ? 'active' : '']" @click="go('siswa')">Data Siswa</button>
            <button :class="['nav-item nav-sub', page === 'siklus' ? 'active' : '']" @click="go('siklus')">Pindah / Naik Kelas</button>
            <button :class="['nav-item nav-sub', page === 'alumni' ? 'active' : '']" @click="go('alumni')">Data Alumni</button>
          </div>
        </Transition>

        <!-- Dropdown P5RA & Kokurikuler -->
        <button :class="['nav-item nav-dropdown-toggle', openMenu.koko ? 'open' : '']" @click="toggleMenu('koko')">
          <span class="nav-item-left"><span class="nav-icon">📋</span> P5RA &amp; Kokurikuler</span>
          <span :class="['nav-chevron', openMenu.koko ? 'open' : '']">▸</span>
        </button>
        <Transition name="accordion">
          <div v-if="openMenu.koko" class="nav-dropdown-group">
            <button :class="['nav-item nav-sub', page === 'p5ra-target' ? 'active' : '']" @click="go('p5ra-target')">Target P5RA</button>
            <button :class="['nav-item nav-sub', page === 'p5ra-pembina' ? 'active' : '']" @click="go('p5ra-pembina')">Pembina P5RA</button>
            <button :class="['nav-item nav-sub', page === 'kokurikuler-koor' ? 'active' : '']" @click="go('kokurikuler-koor')">Koordinator Kokurikuler</button>
          </div>
        </Transition>

        <!-- Dropdown Rapor -->
        <button :class="['nav-item nav-dropdown-toggle', openMenu.rapor ? 'open' : '']" @click="toggleMenu('rapor')">
          <span class="nav-item-left"><span class="nav-icon">📑</span> Rapor PTS</span>
          <span :class="['nav-chevron', openMenu.rapor ? 'open' : '']">▸</span>
        </button>
        <Transition name="accordion">
          <div v-if="openMenu.rapor" class="nav-dropdown-group">
            <button :class="['nav-item nav-sub', page === 'ekskul' ? 'active' : '']" @click="go('ekskul')">Ekstrakurikuler</button>
            <button :class="['nav-item nav-sub', page === 'kkm' ? 'active' : '']" @click="go('kkm')">Nilai KKM / KKTP</button>
            <button :class="['nav-item nav-sub', page === 'atur-cetak' ? 'active' : '']" @click="go('atur-cetak')">Pengaturan Cetak</button>
            <button :class="['nav-item nav-sub', page === 'status' ? 'active' : '']" @click="go('status')">Status &amp; Progres Nilai</button>
            <button :class="['nav-item nav-sub', page === 'cetak' ? 'active' : '']" @click="go('cetak')">Cetak Rapor &amp; Legger</button>
          </div>
        </Transition>

        <template v-if="appState.user.role === 'proktor'">
          <div class="nav-section">Administrasi</div>
          <button :class="['nav-item', page === 'admin' ? 'active' : '']" @click="go('admin')">
            <span class="nav-item-left"><span class="nav-icon">👥</span> Admin Aplikasi</span>
          </button>
          <button :class="['nav-item', page === 'backup' ? 'active' : '']" @click="go('backup')">
            <span class="nav-item-left"><span class="nav-icon">💾</span> Backup Restore</span>
          </button>
        </template>
      </template>

      <!-- ================= MENU LEVEL 2 (WALI KELAS) & LEVEL 3 (GURU MAPEL / EKSKUL) ================= -->
      <template v-else>
        <button :class="['nav-item', page === 'dashboard' ? 'active' : '']" @click="go('dashboard')">
          <span class="nav-item-left"><span class="nav-icon">📊</span> Dashboard</span>
        </button>

        <!-- Dropdown Penilaian Mapel per Mata Pelajaran -->
        <template v-if="appState.guruContext?.dataajar?.length">
          <div class="nav-section">Penilaian Mapel</div>
          <template v-for="mp in appState.guruContext.dataajar" :key="mp.mapel_id">
            <button :class="['nav-item nav-dropdown-toggle', openMapel[mp.mapel_id] ? 'open' : '']" @click="openMapel[mp.mapel_id] = !openMapel[mp.mapel_id]">
              <span class="nav-item-left"><span class="nav-icon">📘</span> <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ mp.nama_mapel }}</span></span>
              <span :class="['nav-chevron', openMapel[mp.mapel_id] ? 'open' : '']">▸</span>
            </button>
            <div v-if="openMapel[mp.mapel_id]" class="nav-dropdown-group">
              <button
                v-for="k in mp.kelas"
                :key="k.ajar_id"
                :class="['nav-item nav-sub', page === 'guru-nilai' && appState.pageParams.ajarId == k.ajar_id ? 'active' : '']"
                @click="go('guru-nilai', { ajarId: k.ajar_id })"
              >
                <span>{{ k.nama_kelas }}</span>
                <span :class="['badge', Number(k.kirim_pengetahuan) ? 'badge-green' : 'badge-amber']">
                  {{ Number(k.kirim_pengetahuan) ? '✓' : 'Draft' }}
                </span>
              </button>
            </div>
          </template>
        </template>

        <!-- Tugas Tambahan (Level 2 Wali Kelas + Ekskul + P5RA + Kokurikuler) -->
        <div class="nav-section">Tugas Tambahan</div>

        <template v-if="appState.guruContext?.walas">
          <button :class="['nav-item nav-dropdown-toggle', openMenu.walas ? 'open' : '']" @click="toggleMenu('walas')">
            <span class="nav-item-left"><span class="nav-icon">🏅</span> Wali Kelas ({{ appState.guruContext.walas.nama }})</span>
            <span :class="['nav-chevron', openMenu.walas ? 'open' : '']">▸</span>
          </button>
          <div v-if="openMenu.walas" class="nav-dropdown-group">
            <button :class="['nav-item nav-sub', page === 'walas' && walasTab === 'siswa' ? 'active' : '']" @click="goWalas('siswa')">Data Siswa &amp; Cetak Rapor</button>
            <button :class="['nav-item nav-sub', page === 'walas' && walasTab === 'status' ? 'active' : '']" @click="goWalas('status')">Progres Nilai Mapel</button>
            <button :class="['nav-item nav-sub', page === 'walas' && walasTab === 'absen' ? 'active' : '']" @click="goWalas('absen')">Absensi Siswa</button>
            <button :class="['nav-item nav-sub', page === 'walas' && walasTab === 'catatan' ? 'active' : '']" @click="goWalas('catatan')">Catatan Wali Kelas</button>
            <button :class="['nav-item nav-sub', page === 'walas' && walasTab === 'prestasi' ? 'active' : '']" @click="goWalas('prestasi')">Prestasi</button>
            <button v-if="Number(appState.guruContext.walas.kurikulum_id) === 1" :class="['nav-item nav-sub', page === 'walas' && walasTab === 'sikap' ? 'active' : '']" @click="goWalas('sikap')">Sikap (K13)</button>
          </div>
        </template>

        <template v-if="appState.guruContext?.ekstra?.length">
          <button :class="['nav-item nav-dropdown-toggle', openMenu.ekskulGuru ? 'open' : '']" @click="toggleMenu('ekskulGuru')">
            <span class="nav-item-left"><span class="nav-icon">⚽</span> Ekstrakurikuler</span>
            <span :class="['nav-chevron', openMenu.ekskulGuru ? 'open' : '']">▸</span>
          </button>
          <div v-if="openMenu.ekskulGuru" class="nav-dropdown-group">
            <button
              v-for="e in appState.guruContext.ekstra"
              :key="'eks-' + e.id"
              :class="['nav-item nav-sub', page === 'guru-ekskul' && appState.pageParams.targetId == e.id ? 'active' : '']"
              @click="go('guru-ekskul', { mode: 'ekskul', targetId: e.id })"
            >{{ e.nama }}</button>
          </div>
        </template>

        <button
          v-for="p in appState.guruContext?.p5ra || []"
          :key="'p5-' + p.pembina_id"
          :class="['nav-item', page === 'guru-p5ra' && appState.pageParams.targetId == p.pembina_id ? 'active' : '']"
          @click="go('guru-p5ra', { mode: 'p5ra', targetId: p.pembina_id })"
        ><span class="nav-item-left"><span class="nav-icon">🌱</span> P5RA: {{ p.nama_kelas }}</span></button>

        <button
          v-for="c in appState.guruContext?.kokurikuler || []"
          :key="'ko-' + c.koordinator_id"
          :class="['nav-item', page === 'guru-ko' && appState.pageParams.targetId == c.koordinator_id ? 'active' : '']"
          @click="go('guru-ko', { mode: 'kokurikuler', targetId: c.koordinator_id })"
        ><span class="nav-item-left"><span class="nav-icon">🧭</span> Kokurikuler: {{ c.nama_kelas }}</span></button>
      </template>

      <div class="nav-section">Akun</div>
      <button class="nav-item" @click="passModal = true"><span class="nav-item-left"><span class="nav-icon">🔐</span> Ganti Password</span></button>
      <button class="nav-item" style="color:#fca5a5;" @click="doLogout"><span class="nav-item-left"><span class="nav-icon">🚪</span> Logout</span></button>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="main-wrap">
      <!-- BANNER AKSES 2 ARAH (IMPERSONATE) -->
      <div v-if="appState.impersonator" class="impersonate-banner no-print">
        <span>Mode Akses 2 Arah: Operator <strong>{{ appState.impersonator.nama }}</strong> sedang membuka akun Guru <strong>{{ appState.user.nama }}</strong></span>
        <button class="btn btn-warning btn-sm" @click="stopImpersonate">Kembali ke Operator</button>
      </div>

      <header class="topbar no-print">
        <div class="btn-row">
          <button class="btn btn-outline btn-sm mobile-menu-btn" @click="mobileMenu = !mobileMenu">☰</button>
          <div>
            <strong style="font-size:15px;color:var(--text-strong);">{{ appTitle }}</strong>
          </div>
          <button type="button" class="quick-search-trigger" @click="globalSearchOpen = true" title="Pencarian Cepat (Ctrl+K)">
            <span style="display:inline-flex;align-items:center;gap:6px;">
              🔍 <span class="quick-search-label">Cari cepat...</span>
            </span>
            <span class="kbd-hint">Ctrl+K</span>
          </button>
        </div>
        <div class="btn-row">
          <button
            type="button"
            class="theme-toggle-btn"
            @click="toggleTheme"
            :title="appState.theme === 'dark' ? 'Beralih ke Mode Terang' : 'Beralih ke Mode Malam'"
          >
            {{ appState.theme === 'dark' ? '☀️ Terang' : '🌙 Malam' }}
          </button>
          <span
            v-for="tag in appState.roleTags"
            :key="tag"
            :class="['badge', appState.levelTier === 1 ? 'badge-indigo' : appState.levelTier === 2 ? 'badge-green' : 'badge-blue']"
          >{{ tag }}</span>
          <span style="font-weight:700;margin-left:4px;color:var(--text-strong);">{{ appState.user.nama }}</span>
        </div>
      </header>

      <main class="content">
        <Transition name="page-slide" mode="out-in">
          <div :key="pageViewKey">
            <!-- OPERATOR PAGES (LEVEL 1) -->
            <template v-if="isOperator">
              <DashboardView v-if="page === 'dashboard'" />
              <ProfilPengaturanView v-else-if="['profil','pengaturan','admin'].includes(page)" :mode="page" />
              <MasterAkademikView v-else-if="['mapel','kelas','ajar','siklus'].includes(page)" :initial-tab="page" />
              <GuruSiswaView v-else-if="['guru','siswa','alumni'].includes(page)" :initial-tab="page" />
              <P5raKokurikulerAdminView v-else-if="['p5ra-target','p5ra-pembina','kokurikuler-koor'].includes(page)" :initial-tab="p5TabMap[page]" />
              <AturCetakView v-else-if="page === 'atur-cetak'" />
              <RaporAdminView v-else-if="['cetak','status','kkm','ekskul'].includes(page)" :initial-tab="page" />
              <BackupRestoreView v-else-if="page === 'backup'" />
            </template>

            <!-- GURU & WALI KELAS PAGES (LEVEL 2 & LEVEL 3) -->
            <template v-else>
              <GuruDashboardView v-if="page === 'dashboard'" />
              <GuruNilaiView v-else-if="page === 'guru-nilai'" :ajar-id="appState.pageParams.ajarId" />
              <WalasView v-else-if="page === 'walas'" :initial-tab="walasTab" />
              <GuruTugasTambahanView
                v-else-if="['guru-ekskul','guru-p5ra','guru-ko'].includes(page)"
                :mode="appState.pageParams.mode"
                :target-id="appState.pageParams.targetId"
              />
            </template>
          </div>
        </Transition>
      </main>

      <footer class="app-footer no-print">
        <span>&copy; 2027 BengkelAnime</span>
        <span class="footer-sep">|</span>
        <a href="https://github.com/BengkelAnime" target="_blank" rel="noopener noreferrer">GitHub</a>
        <span class="footer-sep">|</span>
        <a href="https://www.youtube.com/@bengkelnime" target="_blank" rel="noopener noreferrer">YouTube</a>
      </footer>
    </div>

    <!-- GLOBAL QUICK SEARCH MODAL (CTRL+K) -->
    <GlobalSearchModal v-if="globalSearchOpen" @close="globalSearchOpen = false" />

    <!-- MODAL GANTI SEMESTER -->
    <div v-if="semesterModal" class="modal-backdrop no-print" @click.self="semesterModal = false">
      <div class="modal-box" style="max-width:440px;">
        <div class="modal-header"><h3 class="card-title">Pilih Tahun Ajaran &amp; Semester</h3><button class="btn btn-outline btn-sm" @click="semesterModal = false">Tutup</button></div>
        <div class="modal-body">
          <div class="alert alert-info" style="font-size:12.5px;">
            Saat berpindah ke semester yang belum memiliki data kelas/siswa (misal Ganjil &rarr; Genap), sistem akan <strong>otomatis membawa</strong> data kelas, siswa aktif, guru mengajar, dan ekstrakurikuler dari semester sebelumnya.
          </div>
          <div class="form-group">
            <label class="form-label">Tahun Ajaran &amp; Semester</label>
            <select v-model.number="selectedSemId" class="form-control">
              <option v-for="s in appState.semesters" :key="s.id" :value="Number(s.id)">
                Semester {{ s.nama }} — TA {{ s.tahun_ajaran_nama }}
              </option>
            </select>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;">
            <button class="btn btn-outline" @click="semesterModal = false">Batal</button>
            <button class="btn btn-indigo" @click="switchSem">Terapkan</button>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL GANTI PASSWORD -->
    <div v-if="passModal" class="modal-backdrop no-print" @click.self="passModal = false">
      <div class="modal-box" style="max-width:420px;">
        <div class="modal-header"><h3 class="card-title">Ubah Password</h3><button class="btn btn-outline btn-sm" @click="passModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="changePass">
          <div class="form-group"><label class="form-label">Password Lama *</label><input v-model="passForm.old_password" type="password" class="form-control" required /></div>
          <div class="form-group"><label class="form-label">Password Baru (min 6 karakter) *</label><input v-model="passForm.new_password" type="password" class="form-control" required /></div>
          <div class="modal-footer" style="padding:12px 0 0;">
            <button type="button" class="btn btn-outline" @click="passModal = false">Batal</button>
            <button type="submit" class="btn btn-indigo">Simpan Password</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onUnmounted } from 'vue';
import { appState, activeJenjang, apiGet, apiPost, assetUrl, hydrateMe, initTheme, navigate, notify, refreshMe, toggleTheme } from './api';

import SetupWizard from './components/SetupWizard.vue';
import LoginView from './components/LoginView.vue';
import GlobalSearchModal from './components/GlobalSearchModal.vue';
import DashboardView from './views/operator/DashboardView.vue';
import ProfilPengaturanView from './views/operator/ProfilPengaturanView.vue';
import MasterAkademikView from './views/operator/MasterAkademikView.vue';
import GuruSiswaView from './views/operator/GuruSiswaView.vue';
import P5raKokurikulerAdminView from './views/operator/P5raKokurikulerAdminView.vue';
import AturCetakView from './views/operator/AturCetakView.vue';
import RaporAdminView from './views/operator/RaporAdminView.vue';
import BackupRestoreView from './views/operator/BackupRestoreView.vue';
import GuruDashboardView from './views/guru/GuruDashboardView.vue';
import GuruNilaiView from './views/guru/GuruNilaiView.vue';
import WalasView from './views/guru/WalasView.vue';
import GuruTugasTambahanView from './views/guru/GuruTugasTambahanView.vue';

const mobileMenu = ref(false);
const globalSearchOpen = ref(false);
const semesterModal = ref(false);
const selectedSemId = ref(0);
const passModal = ref(false);
const passForm = reactive({ old_password: '', new_password: '' });
const walasTab = ref('siswa');

const openMenu = reactive({
  lembaga: true,
  guru: false,
  siswa: false,
  koko: false,
  rapor: true,
  walas: true,
  ekskulGuru: false,
});
const openMapel = reactive({});

const p5TabMap = {
  'p5ra-target': 'target',
  'p5ra-pembina': 'pembina',
  'kokurikuler-koor': 'kokurikuler',
};

const page = computed(() => appState.activePage);
const jMeta = computed(() => activeJenjang());
const isOperator = computed(() => ['proktor', 'staf'].includes(appState.user?.role));
const appTitle = computed(() =>
  (appState.lembaga?.judul_aplikasi || appState.branding?.judul_aplikasi || 'Rapor Digital Tengah Semester Madrasah').trim()
);
const appMonogram = computed(() => {
  const words = appTitle.value.split(/\s+/).filter(Boolean);
  return (words.slice(0, 2).map((w) => w[0]).join('') || 'RD').toUpperCase();
});
watch(appTitle, (t) => {
  if (typeof document !== 'undefined') document.title = t || 'Rapor Digital Tengah Semester Madrasah';
}, { immediate: true });
const logoSrc = computed(() =>
  appState.lembaga?.logo ? assetUrl(appState.lembaga.logo)
    : (appState.lembaga?.logo_kanan ? assetUrl(appState.lembaga.logo_kanan) : '')
);
const pageViewKey = computed(() =>
  `${page.value}-${appState.pageParams?.ajarId || ''}-${appState.pageParams?.targetId || ''}-${walasTab.value}`
);

function onKeyDown(e) {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && appState.user) {
    e.preventDefault();
    globalSearchOpen.value = !globalSearchOpen.value;
  }
}

function toggleMenu(key) {
  openMenu[key] = !openMenu[key];
}

function go(p, params = {}) {
  navigate(p, params);
  mobileMenu.value = false;
}

function goWalas(tabName) {
  walasTab.value = tabName;
  go('walas');
}

function openSemModal() {
  selectedSemId.value = Number(appState.semesterAktif?.id || 0);
  semesterModal.value = true;
}

async function boot() {
  try {
    const st = await apiGet('/api/setup/status', { silent: true });
    appState.installed = Boolean(st.data.installed);
    appState.requirements = st.data.requirements;
    appState.branding = st.data.branding;
    appState.jenjangOptions = st.data.jenjang_options || [];
    appState.jenjangMeta = st.data.jenjang_meta || null;
    appState.loginTahunAjaran = st.data.tahun_ajaran || [];
    appState.loginSemesters = st.data.semesters || [];
    appState.defaultSemester = st.data.default_semester || null;

    if (appState.installed) {
      try {
        await refreshMe();
        selectedSemId.value = Number(appState.semesterAktif?.id || 0);
      } catch {
        appState.user = null;
      }
    }
  } finally {
    appState.checked = true;
  }
}

async function switchSem() {
  await apiPost('/api/auth/switch-semester', { semester_id: selectedSemId.value });
  semesterModal.value = false;
  await refreshMe();
  notify('Berhasil berpindah semester (data kelas & siswa disinkronkan otomatis).');
}

async function changePass() {
  await apiPost('/api/auth/change-password', passForm);
  passModal.value = false;
  Object.assign(passForm, { old_password: '', new_password: '' });
  notify('Password berhasil diperbarui.');
}

async function stopImpersonate() {
  const res = await apiPost('/api/auth/stop-impersonate');
  hydrateMe(res.data);
  navigate('guru');
  notify('Kembali ke akun Operator.');
}

async function doLogout() {
  await apiPost('/api/auth/logout');
  appState.user = null;
  appState.impersonator = null;
  await boot();
  notify('Anda telah logout.');
}

onMounted(() => {
  initTheme();
  window.addEventListener('keydown', onKeyDown);
  boot();
});
onUnmounted(() => {
  window.removeEventListener('keydown', onKeyDown);
});
</script>
