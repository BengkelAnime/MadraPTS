<template>
  <div>
    <!-- PROFIL MADRASAH (2 CUSTOM LOGO KOP + EDIT BEBAS) -->
    <div v-if="mode === 'profil'" class="grid grid-3" style="align-items:start;">
      <!-- KOLOM KIRI: 2 LOGO KOP + UBAH PASSWORD -->
      <div>
        <div class="card">
          <div class="card-header">
            <div>
              <h3 class="card-title">Logo Kop Rapor (2 Slot Kosong / Custom)</h3>
              <div class="card-sub">Kosong secara bawaan — unggah logo Instansi/Yayasan (Kiri) &amp; Madrasah (Kanan) sesuai kebutuhan</div>
            </div>
          </div>
          <div class="card-body">
            <!-- LOGO KIRI (KOSONG DEFAULT — BISA DIUPLOAD MANUAL) -->
            <div style="text-align:center;padding-bottom:14px;margin-bottom:14px;border-bottom:1px solid var(--border);">
              <div class="form-label">Logo Kiri Kop (Opsional — Instansi / Yayasan)</div>
              <img
                v-if="profil.logo_kiri"
                :src="assetUrl(profil.logo_kiri)"
                class="logo-preview-img"
              />
              <div v-else class="logo-placeholder-box">
                <span style="font-size:18px;opacity:0.6;">🖼️</span>
                <span>Kosong</span>
              </div>
              <div class="btn-row" style="justify-content:center;margin-top:8px;">
                <label class="btn btn-indigo btn-sm" style="cursor:pointer;">
                  Upload Logo Kiri
                  <input type="file" accept="image/png,image/jpeg,image/webp" style="display:none;" @change="e => uploadImg('logo_kiri', e)" />
                </label>
                <button v-if="profil.logo_kiri" type="button" class="btn btn-danger btn-sm" @click="deleteImg('logo_kiri')">Hapus Logo</button>
              </div>
            </div>

            <!-- LOGO KANAN / MADRASAH -->
            <div style="text-align:center;padding-bottom:14px;margin-bottom:14px;border-bottom:1px solid var(--border);">
              <div class="form-label">Logo Kanan Kop / Logo Madrasah</div>
              <img
                v-if="profil.logo_kanan || profil.logo"
                :src="assetUrl(profil.logo_kanan || profil.logo)"
                class="logo-preview-img"
              />
              <div v-else class="logo-placeholder-box">
                <span style="font-size:18px;opacity:0.6;">🏫</span>
                <span>Kosong</span>
              </div>
              <div class="btn-row" style="justify-content:center;margin-top:8px;">
                <label class="btn btn-indigo btn-sm" style="cursor:pointer;">
                  Upload Logo Madrasah
                  <input type="file" accept="image/png,image/jpeg,image/webp" style="display:none;" @change="e => uploadLogoMadrasah(e)" />
                </label>
                <button v-if="profil.logo_kanan || profil.logo" type="button" class="btn btn-danger btn-sm" @click="deleteLogoMadrasah">Hapus Logo</button>
              </div>
            </div>

            <!-- TTD KEPALA -->
            <div style="text-align:center;">
              <div class="form-label">Scan TTD / Stempel Kepala (Opsional)</div>
              <img
                v-if="profil.kepala_ttd"
                :src="assetUrl(profil.kepala_ttd)"
                style="max-width:140px;max-height:64px;object-fit:contain;margin:6px auto;display:block;border:1px solid var(--border);border-radius:6px;padding:4px;"
              />
              <div class="btn-row" style="justify-content:center;margin-top:6px;">
                <label class="btn btn-outline btn-sm" style="cursor:pointer;">
                  Upload TTD
                  <input type="file" accept="image/png,image/jpeg,image/webp" style="display:none;" @change="e => uploadImg('kepala_ttd', e)" />
                </label>
                <button v-if="profil.kepala_ttd" type="button" class="btn btn-danger btn-sm" @click="deleteImg('kepala_ttd')">Hapus</button>
              </div>
            </div>
          </div>
        </div>

        <!-- CARD UBAH PASSWORD -->
        <div class="card">
          <div class="card-header"><h3 class="card-title">Ubah Password Akun</h3></div>
          <form class="card-body" @submit.prevent="changePass">
            <div class="form-group"><label class="form-label">Password Lama</label><input v-model="passForm.old_password" type="password" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Password Baru</label><input v-model="passForm.new_password" type="password" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Konfirmasi Password Baru</label><input v-model="passForm.confirm" type="password" class="form-control" required /></div>
            <button type="submit" class="btn btn-indigo btn-sm">Simpan Password</button>
          </form>
        </div>
      </div>

      <!-- KOLOM KANAN: FORM PROFIL MADRASAH + PIMPINAN (100% BEBAS DIEDIT) -->
      <div style="grid-column:span 2;">
        <div class="alert alert-success">
          <strong>Mode Mandiri Aktif:</strong> Seluruh data Profil Madrasah, NSM, NPSN, Alamat, Logo Kiri/Kanan, dan Pimpinan dapat diubah bebas kapan saja tanpa perlu sinkronisasi pusat.
        </div>

        <form class="card" @submit.prevent="saveProfile">
          <div class="card-header"><h3 class="card-title">Identitas {{ jMeta.nama_lengkap }} ({{ jMeta.kode }})</h3></div>
          <div class="card-body">
            <div class="form-group inset-box">
              <label class="form-label" style="margin-bottom:2px;">Jenjang Madrasah (Terkunci Permanen)</label>
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span class="badge badge-indigo">🔒 {{ jMeta.label }}</span>
                <span style="font-size:12px;color:var(--muted);">Tidak dapat diubah setelah instalasi awal agar tingkat kelas, fase, template Excel &amp; data nilai tetap konsisten.</span>
              </div>
            </div>
            <div class="grid grid-2">
              <div class="form-group"><label class="form-label">Nama Madrasah *</label><input v-model="profil.nama" class="form-control" required /></div>
              <div class="form-group">
                <label class="form-label">Status Madrasah</label>
                <select v-model="profil.status_madrasah" class="form-control"><option value="Swasta">Swasta</option><option value="Negeri">Negeri</option></select>
              </div>
              <div class="form-group"><label class="form-label">NSM</label><input v-model="profil.nsm" class="form-control" /></div>
              <div class="form-group"><label class="form-label">NPSN</label><input v-model="profil.npsn" class="form-control" /></div>
              <div class="form-group">
                <label class="form-label">Nama / Judul Aplikasi (Tampil di Login, Sidebar &amp; Tab Browser)</label>
                <input v-model="profil.judul_aplikasi" class="form-control" placeholder="Rapor Digital Tengah Semester Madrasah" />
              </div>
              <div class="form-group"><label class="form-label">Subjudul Jenjang</label><input v-model="profil.subjudul_penilaian" class="form-control" /></div>
              <div class="form-group" style="grid-column:span 2;"><label class="form-label">Alamat Lengkap</label><input v-model="profil.alamat" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Desa / Kelurahan</label><input v-model="profil.kelurahan" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Kecamatan</label><input v-model="profil.kecamatan" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Kabupaten / Kota</label><input v-model="profil.kabupaten" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Provinsi</label><input v-model="profil.provinsi" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Kode Pos</label><input v-model="profil.kode_pos" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Telepon</label><input v-model="profil.telepon" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Email</label><input v-model="profil.email" class="form-control" /></div>
              <div class="form-group"><label class="form-label">Website</label><input v-model="profil.website" class="form-control" /></div>
            </div>
          </div>

          <div class="card-header" style="border-top:1px solid var(--border);"><h3 class="card-title">Pimpinan / Kepala Madrasah</h3></div>
          <div class="card-body">
            <div class="grid grid-2">
              <div class="form-group"><label class="form-label">Nama Kepala Madrasah</label><input v-model="profil.kepala_nama" class="form-control" /></div>
              <div class="form-group"><label class="form-label">NIP Kepala Madrasah</label><input v-model="profil.kepala_nip" class="form-control" placeholder="Isi '-' jika non-PNS" /></div>
            </div>
            <button type="submit" class="btn btn-indigo">Simpan Perubahan Profil &amp; Pimpinan</button>
          </div>
        </form>
      </div>
    </div>

    <!-- PENGATURAN LEMBAGA & DEFAULT HALAMAN LOGIN (PERSIS IMAGE 5) -->
    <div v-if="mode === 'pengaturan'">
      <div class="grid grid-2" style="align-items:start;">
        <form class="card" @submit.prevent="savePengaturan">
          <div class="card-header"><h3 class="card-title">Halaman Login Aplikasi &amp; Pengaturan PTS</h3></div>
          <div class="card-body">
            <div class="alert alert-indigo">
              Halaman ini digunakan untuk menentukan <strong>Tahun Ajaran</strong> dan <strong>Semester default</strong> pada halaman login.
              Tahun ajaran baru juga bertambah otomatis setiap tanggal <strong>12 Juli</strong> sambil membawa data siswa aktif sebelumnya.
            </div>

            <div class="form-group">
              <label class="form-label">Tahun Ajaran Aktif (Default Login)</label>
              <select v-model.number="pengaturan.default_tahun_ajaran_id" class="form-control">
                <option v-for="ta in periods.tahun_ajaran" :key="ta.id" :value="Number(ta.id)">{{ ta.nama }}</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Sistem Penilaian</label>
              <select v-model="pengaturan.sistem_penilaian" class="form-control">
                <option value="Paket">Sistem Paket</option>
                <option value="SKS">Sistem SKS</option>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label">Semester Aktif (Default Login)</label>
              <select v-model.number="pengaturan.default_semester_jenis" class="form-control">
                <option :value="1">Ganjil - {{ pengaturan.sistem_penilaian || 'Paket' }}</option>
                <option :value="2">Genap - {{ pengaturan.sistem_penilaian || 'Paket' }}</option>
              </select>
            </div>

            <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;" />

            <div class="grid grid-2">
              <div class="form-group">
                <label class="form-label">Nama Penilaian Utama</label>
                <input v-model="pengaturan.nama_penilaian" class="form-control" placeholder="Penilaian Tengah Semester (PTS)" />
              </div>
              <div class="form-group">
                <label class="form-label">Kunci Input Nilai Guru Global</label>
                <select v-model="pengaturan.kunci_input_guru" class="form-control">
                  <option value="0">Terbuka (Guru bisa input nilai)</option>
                  <option value="1">Terkunci Global</option>
                </select>
              </div>
            </div>

            <div class="btn-row" style="justify-content:flex-end;margin-top:12px;">
              <button type="submit" class="btn btn-indigo">Simpan Pengaturan</button>
            </div>
          </div>
        </form>

        <div class="card">
          <div class="card-header"><h3 class="card-title">Tema Tampilan (Mode Terang / Mode Malam)</h3></div>
          <div class="card-body">
            <div style="font-size:12.5px;color:var(--muted);margin-bottom:12px;">
              Pilih tema tampilan yang paling nyaman di mata. Dokumen cetak rapor PDF akan tetap menggunakan kertas putih &amp; tinta hitam otomatis.
            </div>
            <div class="grid grid-2">
              <button type="button" :class="['jenjang-card', appState.theme === 'light' ? 'selected' : '']" @click="applyTheme('light')">
                <div style="font-size:18px;margin-bottom:4px;">☀️</div>
                <strong>Mode Terang (Light)</strong>
                <div style="font-size:11.5px;color:var(--muted);margin-top:2px;">Cerah, bersih, minimalis untuk ruangan terang</div>
              </button>
              <button type="button" :class="['jenjang-card', appState.theme === 'dark' ? 'selected' : '']" @click="applyTheme('dark')">
                <div style="font-size:18px;margin-bottom:4px;">🌙</div>
                <strong>Mode Malam (Dark)</strong>
                <div style="font-size:11.5px;color:var(--muted);margin-top:2px;">Nyaman di mata saat lembur pengisian nilai</div>
              </button>
            </div>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h3 class="card-title">Kelola Tahun Ajaran (Auto-Add setiap 12 Juli)</h3></div>
          <div class="card-body">
            <form class="btn-row" style="margin-bottom:14px;" @submit.prevent="addTa">
              <input v-model="taBaru.nama" class="form-control form-control-sm" style="width:160px;" placeholder="contoh: 2027/2028" required />
              <input v-model.number="taBaru.tahun_mulai" type="number" class="form-control form-control-sm" style="width:110px;" required />
              <button type="submit" class="btn btn-primary btn-sm">+ Tambah TA Manual</button>
            </form>
            <div class="table-wrap">
              <table class="data-table">
                <thead><tr><th>Tahun Ajaran</th><th>Semester</th><th>Status Default</th><th>Aksi</th></tr></thead>
                <tbody>
                  <tr v-for="s in periods.semesters" :key="s.id">
                    <td><strong>{{ s.tahun_ajaran_nama }}</strong></td>
                    <td>{{ s.nama }}</td>
                    <td>
                      <span v-if="Number(s.aktif) === 1" class="badge badge-green">Default Login</span>
                      <span v-else class="badge badge-gray">-</span>
                    </td>
                    <td>
                      <button v-if="Number(s.aktif) !== 1" class="btn btn-outline btn-sm" @click="activateSem(s.id)">Aktifkan</button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ADMIN APLIKASI -->
    <div v-if="mode === 'admin'" class="card">
      <div class="card-header">
        <div>
          <h3 class="card-title">Admin Aplikasi (Level 1 — Operator / Proktor &amp; Staf)</h3>
          <div class="card-sub">Akun Operator berada di level puncak dan terpisah dari akun Guru/Wali Kelas.</div>
        </div>
        <button class="btn btn-indigo btn-sm" @click="openAdminModal()">+ Tambah Operator / Staf</button>
      </div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Username</th><th>Nama</th><th>Level</th><th>Email / HP</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-for="a in admins" :key="a.id">
              <td><strong>{{ a.username }}</strong></td>
              <td>{{ a.nama }}</td>
              <td><span :class="['badge', a.level === 'proktor' ? 'badge-indigo' : 'badge-gray']">{{ a.level }}</span></td>
              <td>{{ a.email || '-' }} / {{ a.hp || '-' }}</td>
              <td><span :class="['badge', Number(a.aktif) ? 'badge-green' : 'badge-red']">{{ Number(a.aktif) ? 'Aktif' : 'Nonaktif' }}</span></td>
              <td class="btn-row">
                <button class="btn btn-outline btn-sm" @click="openAdminModal(a)">Edit</button>
                <button v-if="a.id !== appState.user.id" class="btn btn-danger btn-sm" @click="delAdmin(a.id)">Hapus</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL ADMIN -->
    <div v-if="adminModal" class="modal-backdrop" @click.self="adminModal = false">
      <div class="modal-box">
        <div class="modal-header"><h3 class="card-title">{{ adminForm.id ? 'Edit Operator' : 'Tambah Operator / Staf' }}</h3><button class="btn btn-outline btn-sm" @click="adminModal = false">Tutup</button></div>
        <form class="modal-body" @submit.prevent="saveAdmin">
          <div class="grid grid-2">
            <div class="form-group"><label class="form-label">Username *</label><input v-model="adminForm.username" class="form-control" required /></div>
            <div class="form-group"><label class="form-label">Nama Lengkap *</label><input v-model="adminForm.nama" class="form-control" required /></div>
            <div class="form-group">
              <label class="form-label">Level Akses</label>
              <select v-model="adminForm.level" class="form-control">
                <option value="proktor">Proktor Utama (Full Akses)</option>
                <option value="staf">Staf Administrasi</option>
              </select>
            </div>
            <div class="form-group"><label class="form-label">Password {{ adminForm.id ? '(kosong = tetap)' : '*' }}</label><input v-model="adminForm.password" type="password" class="form-control" :required="!adminForm.id" /></div>
            <div class="form-group"><label class="form-label">Email</label><input v-model="adminForm.email" class="form-control" /></div>
            <div class="form-group"><label class="form-label">No HP</label><input v-model="adminForm.hp" class="form-control" /></div>
          </div>
          <div class="modal-footer" style="padding:12px 0 0;"><button type="button" class="btn btn-outline" @click="adminModal = false">Batal</button><button type="submit" class="btn btn-indigo">Simpan</button></div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch } from 'vue';
import { appState, activeJenjang, apiGet, apiPost, apiUpload, applyTheme, assetUrl, notify, refreshMe } from '../../api';

const props = defineProps({ mode: { type: String, default: 'profil' } }); // profil | pengaturan | admin
const jMeta = computed(() => activeJenjang());

const profil = reactive({});
const pengaturan = reactive({ sistem_penilaian: 'Paket', default_tahun_ajaran_id: 0, default_semester_jenis: 1 });
const periods = reactive({ tahun_ajaran: [], semesters: [] });
const taBaru = reactive({ nama: '2027/2028', tahun_mulai: 2027 });
const passForm = reactive({ old_password: '', new_password: '', confirm: '' });
const admins = ref([]);
const adminModal = ref(false);
const adminForm = reactive({ id: 0, username: '', nama: '', level: 'staf', email: '', hp: '', password: '', aktif: 1 });

async function loadAll() {
  const [p, g, per] = await Promise.all([
    apiGet('/api/operator/profile'),
    apiGet('/api/operator/pengaturan'),
    apiGet('/api/operator/periods'),
  ]);
  Object.assign(profil, p.data || {});
  Object.assign(pengaturan, { sistem_penilaian: 'Paket', ...(g.data || {}) });
  periods.tahun_ajaran = per.data.tahun_ajaran || [];
  periods.semesters = per.data.semesters || [];
  const activeSem = periods.semesters.find((s) => Number(s.aktif) === 1) || periods.semesters[0];
  if (activeSem) {
    pengaturan.default_tahun_ajaran_id = Number(activeSem.tahun_ajaran_id);
    pengaturan.default_semester_jenis = Number(activeSem.jenis);
  }
  if (props.mode === 'admin' && appState.user?.role === 'proktor') {
    await loadAdmins();
  }
}

async function saveProfile() {
  const res = await apiPost('/api/operator/profile', profil);
  Object.assign(profil, res.data);
  await refreshMe();
  notify('Profil madrasah & pimpinan berhasil disimpan.');
}

async function uploadImg(jenis, e) {
  const f = e.target.files?.[0];
  if (!f) return;
  const fd = new FormData();
  fd.append('jenis', jenis);
  fd.append('file', f);
  const res = await apiUpload('/api/operator/profile/upload-image', fd);
  profil[jenis] = res.data.path;
  await refreshMe();
  notify('Logo berhasil diperbarui.');
  e.target.value = '';
}

async function uploadLogoMadrasah(e) {
  const f = e.target.files?.[0];
  if (!f) return;
  const fd1 = new FormData();
  fd1.append('jenis', 'logo_kanan');
  fd1.append('file', f);
  const res = await apiUpload('/api/operator/profile/upload-image', fd1);
  // Simpan juga ke slot logo utama agar tampil di sidebar & login
  const fd2 = new FormData();
  fd2.append('jenis', 'logo');
  fd2.append('file', f);
  await apiUpload('/api/operator/profile/upload-image', fd2);
  profil.logo_kanan = res.data.path;
  profil.logo = res.data.path;
  await refreshMe();
  notify('Logo Madrasah berhasil diunggah (tampil di Sidebar, Login, dan Kop Kanan Rapor).');
  e.target.value = '';
}

async function deleteLogoMadrasah() {
  await apiPost('/api/operator/profile/delete-image', { jenis: 'logo_kanan' });
  await apiPost('/api/operator/profile/delete-image', { jenis: 'logo' });
  profil.logo_kanan = '';
  profil.logo = '';
  await refreshMe();
  notify('Logo Madrasah dihapus.');
}

async function deleteImg(jenis) {
  await apiPost('/api/operator/profile/delete-image', { jenis });
  profil[jenis] = '';
  await refreshMe();
  notify('Gambar dihapus / direset.');
}

async function changePass() {
  if (passForm.new_password !== passForm.confirm) {
    notify('Konfirmasi password tidak cocok.', 'error');
    return;
  }
  await apiPost('/api/auth/change-password', { old_password: passForm.old_password, new_password: passForm.new_password });
  Object.assign(passForm, { old_password: '', new_password: '', confirm: '' });
  notify('Password berhasil diperbarui.');
}

async function savePengaturan() {
  await apiPost('/api/operator/pengaturan', pengaturan);
  await loadAll();
  await refreshMe();
  notify('Pengaturan default login & PTS berhasil disimpan.');
}

async function addTa() {
  await apiPost('/api/operator/tahun-ajaran', taBaru);
  notify('Tahun ajaran baru ditambahkan.');
  await loadAll();
  await refreshMe();
}

async function activateSem(id) {
  await apiPost('/api/operator/semester/activate', { semester_id: id });
  notify('Semester default login diperbarui.');
  await loadAll();
  await refreshMe();
}

async function loadAdmins() {
  const res = await apiGet('/api/operator/admins');
  admins.value = res.data || [];
}

function openAdminModal(a = null) {
  Object.assign(adminForm, a ? { ...a, password: '' } : { id: 0, username: '', nama: '', level: 'staf', email: '', hp: '', password: '', aktif: 1 });
  adminModal.value = true;
}

async function saveAdmin() {
  await apiPost('/api/operator/admins', adminForm);
  adminModal.value = false;
  notify('Akun operator disimpan.');
  await loadAdmins();
}

async function delAdmin(id) {
  if (!confirm('Hapus akun operator ini?')) return;
  await apiPost('/api/operator/admins/delete', { id });
  notify('Akun dihapus.');
  await loadAdmins();
}

onMounted(loadAll);
watch(() => props.mode, (m) => { if (m === 'admin') loadAdmins(); });
</script>
