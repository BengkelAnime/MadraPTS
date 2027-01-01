import { reactive } from 'vue';

export const appState = reactive({
  loading: false,
  installed: true,
  checked: false,
  branding: null,
  requirements: null,
  jenjangOptions: [],
  jenjangMeta: null,
  loginTahunAjaran: [],
  loginSemesters: [],
  defaultSemester: null,
  user: null,
  levelTier: 3,
  levelLabel: '',
  roleTags: [],
  impersonator: null,
  lembaga: null,
  semesterAktif: null,
  tahunAjaran: [],
  semesters: [],
  pengaturan: {},
  guruContext: null,
  activePage: 'dashboard',
  pageParams: {},
  toasts: [],
  theme: 'light',
});

export function applyTheme(mode) {
  const m = mode === 'dark' ? 'dark' : 'light';
  appState.theme = m;
  if (typeof document !== 'undefined') {
    document.documentElement.setAttribute('data-theme', m);
  }
  try {
    localStorage.setItem('madrapts_theme', m);
  } catch {
    // ignore storage errors
  }
}

export function initTheme() {
  try {
    const saved = localStorage.getItem('madrapts_theme');
    if (saved === 'dark' || saved === 'light') {
      applyTheme(saved);
      return;
    }
  } catch {
    // ignore
  }
  applyTheme('light');
}

export function toggleTheme() {
  applyTheme(appState.theme === 'dark' ? 'light' : 'dark');
}

let toastSeq = 1;
export function notify(message, type = 'success', duration = 4000) {
  const id = toastSeq++;
  appState.toasts.push({ id, message, type });
  if (duration > 0) {
    setTimeout(() => {
      const idx = appState.toasts.findIndex((t) => t.id === id);
      if (idx >= 0) appState.toasts.splice(idx, 1);
    }, duration);
  }
}

export function basePath() {
  const b = typeof window !== 'undefined' && window.__APP_BASE__ ? window.__APP_BASE__ : '';
  return b.replace(/\/+$/, '');
}

export function apiUrl(path) {
  const clean = path.startsWith('/') ? path : '/' + path;
  return basePath() + clean;
}

export function assetUrl(relPath) {
  if (!relPath) return '';
  if (/^https?:\/\//i.test(relPath)) return relPath;
  const clean = relPath.replace(/^\/+/, '');
  return (basePath() ? basePath() + '/' : '') + clean;
}

export async function apiRequest(path, options = {}) {
  const { method = 'GET', body = null, formData = null, silent = false } = options;
  const fetchOpts = {
    method,
    credentials: 'same-origin',
    headers: {},
  };
  if (formData) {
    fetchOpts.body = formData;
  } else if (body !== null) {
    fetchOpts.headers['Content-Type'] = 'application/json';
    fetchOpts.body = JSON.stringify(body);
  }

  const res = await fetch(apiUrl(path), fetchOpts);
  let json = null;
  try {
    json = await res.json();
  } catch {
    json = { success: false, message: `Respons server tidak valid (HTTP ${res.status}).` };
  }

  if (res.status === 401 && path !== '/api/auth/me' && path !== '/api/auth/login') {
    appState.user = null;
    appState.impersonator = null;
  }

  if (!res.ok || !json.success) {
    const err = new Error(json.message || `HTTP ${res.status}`);
    err.status = res.status;
    err.errors = json.errors || null;
    if (!silent) notify(err.message, 'error', 5500);
    throw err;
  }
  return json;
}

export const apiGet = (path, opts = {}) => apiRequest(path, { ...opts, method: 'GET' });
export const apiPost = (path, body = {}, opts = {}) => apiRequest(path, { ...opts, method: 'POST', body });
export const apiUpload = (path, formData, opts = {}) => apiRequest(path, { ...opts, method: 'POST', formData });

export function hydrateMe(data) {
  appState.user = data.user;
  appState.levelTier = data.level_tier || 3;
  appState.levelLabel = data.level_label || '';
  appState.roleTags = data.role_tags || [];
  appState.impersonator = data.impersonator || null;
  appState.lembaga = data.lembaga;
  if (data.lembaga) appState.branding = data.lembaga;
  if (data.jenjang_meta) appState.jenjangMeta = data.jenjang_meta;
  appState.semesterAktif = data.semester_aktif;
  appState.tahunAjaran = data.tahun_ajaran || [];
  appState.semesters = data.semesters || [];
  appState.pengaturan = data.pengaturan || {};
  appState.guruContext = data.guru_context || null;
}

export async function refreshMe() {
  const res = await apiGet('/api/auth/me', { silent: true });
  hydrateMe(res.data);
  return res.data;
}

export function navigate(page, params = {}) {
  appState.activePage = page;
  appState.pageParams = params;
}

const DEFAULT_MA_META = {
  kode: 'MA',
  jenjang_id: 4,
  nama_lengkap: 'Madrasah Aliyah',
  nama_singkat: '(MA)',
  label: 'MA — Madrasah Aliyah (Kelas X–XII)',
  has_jurusan: true,
  show_kelompok_header: true,
  tingkat_lulus: 12,
  tingkat_default: 10,
  sekolah_asal_label: 'MTs / SMP Asal',
  tingkat_list: [
    { value: 10, roman: 'X', label: 'Kelas 10 (X / Fase E)', fase: 'E' },
    { value: 11, roman: 'XI', label: 'Kelas 11 (XI / Fase F)', fase: 'F' },
    { value: 12, roman: 'XII', label: 'Kelas 12 (XII / Fase F)', fase: 'F' },
  ],
  fase_list: ['E', 'F'],
  jurusan_list: ['Umum', 'IPA / MIPA', 'IPS', 'Bahasa', 'Keagamaan'],
};

export function activeJenjang() {
  return appState.jenjangMeta || DEFAULT_MA_META;
}
