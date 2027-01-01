<template>
  <div>
    <div class="grid grid-2">
      <div class="card">
        <div class="card-header"><h3 class="card-title">Buat Backup Data Baru</h3></div>
        <div class="card-body">
          <div class="alert alert-info">
            Backup akan mengemas <strong>seluruh database MySQL</strong> (lembaga, kelas, guru, siswa, nilai PTS, P5RA, kokurikuler, penataan rapor)
            dan <strong>folder uploads</strong> (logo/foto/TTD) ke dalam arsip <code>.zip</code> dengan checksum SHA-256.
          </div>
          <button class="btn btn-primary" :disabled="creating" @click="createBackup">
            {{ creating ? 'Membuat Backup...' : 'Buat Backup Sekarang (.zip)' }}
          </button>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title">Restore dari File Backup (.zip)</h3></div>
        <div class="card-body">
          <div class="alert alert-warning">
            <strong>Perhatian:</strong> Restore akan mengganti seluruh isi database dengan isi file backup. Buat backup terlebih dahulu sebelum melakukan restore.
          </div>
          <div class="form-group">
            <input type="file" accept=".zip" class="form-control" @change="e => uploadFile = e.target.files?.[0] || null" />
          </div>
          <button class="btn btn-danger" :disabled="!uploadFile || restoring" @click="restoreUpload">
            {{ restoring ? 'Memulihkan Database...' : 'Unggah & Restore Backup' }}
          </button>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3 class="card-title">Riwayat Backup di Server</h3></div>
      <div class="card-body table-wrap">
        <table class="data-table">
          <thead><tr><th>Nama File</th><th>Ukuran</th><th>SHA-256 (Singkat)</th><th>Dibuat Oleh</th><th>Waktu</th><th>Aksi</th></tr></thead>
          <tbody>
            <tr v-for="b in backups" :key="b.id">
              <td><strong>{{ b.filename }}</strong></td>
              <td>{{ formatBytes(b.size_bytes) }}</td>
              <td><code>{{ (b.sha256 || '').slice(0, 16) }}...</code></td>
              <td>{{ b.created_by }}</td>
              <td>{{ b.created_at }}</td>
              <td class="btn-row">
                <a v-if="b.exists" :href="apiUrl('/api/backup/download?filename=' + encodeURIComponent(b.filename))" class="btn btn-outline btn-sm">Download</a>
                <button v-if="b.exists" class="btn btn-warning btn-sm" :disabled="restoring" @click="restoreServer(b.filename)">Restore</button>
                <button class="btn btn-danger btn-sm" @click="delBackup(b.id)">Hapus</button>
              </td>
            </tr>
            <tr v-if="!backups.length">
              <td colspan="6" style="text-align:center;color:var(--muted);padding:20px;">Belum ada file backup tersimpan.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { apiGet, apiPost, apiUpload, apiUrl, notify, refreshMe } from '../../api';

const backups = ref([]);
const creating = ref(false);
const restoring = ref(false);
const uploadFile = ref(null);

function formatBytes(b) {
  const n = Number(b || 0);
  if (n < 1024) return n + ' B';
  if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
  return (n / 1048576).toFixed(2) + ' MB';
}

async function load() {
  const res = await apiGet('/api/backup');
  backups.value = res.data || [];
}

async function createBackup() {
  creating.value = true;
  try {
    await apiPost('/api/backup/create');
    notify('Backup data berhasil dibuat!');
    await load();
  } finally {
    creating.value = false;
  }
}

async function restoreServer(filename) {
  if (!confirm(`Restore database dari ${filename}? Semua data saat ini akan ditimpa!`)) return;
  restoring.value = true;
  try {
    await apiPost('/api/backup/restore', { filename });
    notify('Database berhasil dipulihkan!');
    await refreshMe();
    await load();
  } finally {
    restoring.value = false;
  }
}

async function restoreUpload() {
  if (!uploadFile.value || !confirm('Yakin memulihkan database dari file ZIP yang diunggah?')) return;
  restoring.value = true;
  try {
    const fd = new FormData();
    fd.append('file', uploadFile.value);
    await apiUpload('/api/backup/restore', fd);
    notify('Database berhasil dipulihkan dari file upload!');
    uploadFile.value = null;
    await refreshMe();
    await load();
  } finally {
    restoring.value = false;
  }
}

async function delBackup(id) {
  if (!confirm('Hapus arsip backup ini?')) return;
  await apiPost('/api/backup/delete', { id });
  notify('Backup dihapus.');
  await load();
}

onMounted(load);
</script>
