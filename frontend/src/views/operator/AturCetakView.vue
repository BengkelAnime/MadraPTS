<template>
  <div class="grid grid-2" style="align-items:start;">
    <!-- PANEL PENGATURAN PENATAAN RAPOR -->
    <form class="card" @submit.prevent="save">
      <div class="card-header">
        <div>
          <h3 class="card-title">Pengaturan Penataan &amp; Cetak Rapor PTS</h3>
          <div style="font-size:12px;color:var(--muted);">Atur kertas, margin, font, kop, watermark, urutan seksi, dan tanda tangan sesuai selera madrasah.</div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Simpan Penataan</button>
      </div>
      <div class="card-body">
        <div class="grid grid-2">
          <div class="form-group" style="grid-column:span 2;">
            <label class="form-label">Judul Rapor Utama</label>
            <input v-model="cfg.judul_rapor" class="form-control" />
          </div>
          <div class="form-group">
            <label class="form-label">Subjudul Rapor</label>
            <input v-model="cfg.subjudul_rapor" class="form-control" />
          </div>
          <div class="form-group">
            <label class="form-label">Tempat Titimangsa</label>
            <input v-model="cfg.cetak_tempat" class="form-control" placeholder="Kabupaten / Kota" />
          </div>
          <div class="form-group">
            <label class="form-label">Tanggal Cetak Rapor</label>
            <input v-model="cfg.cetak_tanggal" type="date" class="form-control" />
          </div>
          <div class="form-group">
            <label class="form-label">Teks Watermark (kosong = nonaktif)</label>
            <input v-model="cfg.cetak_watermark" class="form-control" placeholder="contoh: DOKUMEN PTS" />
          </div>
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;" />
        <div class="form-label" style="font-size:13.5px;margin-bottom:8px;">Ukuran Kertas, Margin &amp; Tipografi</div>
        <div class="grid grid-3">
          <div class="form-group">
            <label class="form-label">Kertas</label>
            <select v-model="cfg.kertas" class="form-control">
              <option value="A4">A4 (210 x 297 mm)</option>
              <option value="F4">F4 / Folio (215 x 330 mm)</option>
              <option value="Letter">Letter (216 x 279 mm)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Orientasi</label>
            <select v-model="cfg.orientasi" class="form-control">
              <option value="portrait">Portrait</option>
              <option value="landscape">Landscape</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Ukuran Font (px)</label>
            <input v-model.number="cfg.font_size" type="number" min="8" max="16" class="form-control" />
          </div>
          <div class="form-group"><label class="form-label">Margin Atas (mm)</label><input v-model.number="cfg.margin_top" type="number" min="4" max="40" class="form-control" /></div>
          <div class="form-group"><label class="form-label">Margin Bawah (mm)</label><input v-model.number="cfg.margin_bottom" type="number" min="4" max="40" class="form-control" /></div>
          <div class="form-group"><label class="form-label">Margin Kiri/Kanan (mm)</label><input v-model.number="cfg.margin_left" type="number" min="4" max="40" class="form-control" @input="cfg.margin_right = cfg.margin_left" /></div>
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;" />
        <div class="form-label" style="font-size:13.5px;margin-bottom:8px;">Kop Madrasah &amp; Footer</div>
        <div class="btn-row" style="margin-bottom:10px;">
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.kop_tampil" /> Tampilkan Kop</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.kop_logo_kiri" /> Logo Kiri</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.kop_logo_kanan" /> Logo Kanan</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_nomor_halaman" /> Nomor Halaman</label>
        </div>
        <div class="form-group"><label class="form-label">Kop Baris 1 (Instansi / Yayasan — Opsional)</label><input v-model="cfg.kop_baris1" class="form-control" placeholder="contoh: YAYASAN PENDIDIKAN ... (kosongkan jika tidak perlu)" /></div>
        <div class="form-group"><label class="form-label">Kop Baris 2 (Nama Madrasah)</label><input v-model="cfg.kop_baris2" class="form-control" /></div>
        <div class="form-group"><label class="form-label">Kop Baris 3 (Alamat/Kontak)</label><input v-model="cfg.kop_baris3" class="form-control" /></div>
        <div class="form-group"><label class="form-label">Teks Footer</label><input v-model="cfg.footer_teks" class="form-control" /></div>

        <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;" />
        <div class="form-label" style="font-size:13.5px;margin-bottom:8px;">Komponen &amp; Kolom yang Ditampilkan</div>
        <div class="grid grid-3" style="font-size:12.5px;">
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_sampul" /> Halaman Sampul</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_identitas" /> Halaman Identitas</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_sikap" /> Sikap (K13)</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_kkm" /> Kolom KKM/KKTP</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_predikat" /> Kolom Predikat</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_deskripsi" /> Kolom Deskripsi</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_kokurikuler" /> Kokurikuler</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_p5ra" /> P5RA</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_ekstra" /> Ekstrakurikuler</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_prestasi" /> Prestasi</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_absen" /> Ketidakhadiran</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_catatan" /> Catatan Walas</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_tanggapan_ortu" /> Tanggapan Ortu</label>
          <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_qr" /> QR Verifikasi</label>
        </div>

        <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;" />
        <div class="form-label" style="font-size:13.5px;margin-bottom:8px;">Urutan Seksi Isi Rapor (Geser Naik/Turun)</div>
        <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px;">
          <div v-for="(sec, idx) in cfg.urutan_seksi" :key="sec" class="inset-box" style="display:flex;justify-content:space-between;align-items:center;padding:6px 10px;">
            <span><strong>{{ idx + 1 }}.</strong> {{ labelSeksi[sec] || sec }}</span>
            <div class="btn-row">
              <button type="button" class="btn btn-outline btn-sm" :disabled="idx === 0" @click="moveSeksi(idx, -1)">&uarr;</button>
              <button type="button" class="btn btn-outline btn-sm" :disabled="idx === cfg.urutan_seksi.length - 1" @click="moveSeksi(idx, 1)">&darr;</button>
            </div>
          </div>
        </div>

        <div class="form-label" style="font-size:13.5px;margin-bottom:8px;">Blok Tanda Tangan</div>
        <div class="grid grid-3">
          <div class="form-group">
            <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_ttd_ortu" /> TTD Orang Tua</label>
            <input v-model="cfg.label_ttd_ortu" class="form-control form-control-sm" style="margin-top:4px;" />
          </div>
          <div class="form-group">
            <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_ttd_walas" /> TTD Wali Kelas</label>
            <input v-model="cfg.label_ttd_walas" class="form-control form-control-sm" style="margin-top:4px;" />
          </div>
          <div class="form-group">
            <label><input type="checkbox" :true-value="1" :false-value="0" v-model="cfg.tampil_ttd_kepala" /> TTD Kepala</label>
            <input v-model="cfg.label_ttd_kepala" class="form-control form-control-sm" style="margin-top:4px;" />
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%;margin-top:8px;">Simpan Semua Pengaturan Penataan Rapor</button>
      </div>
    </form>

    <!-- LIVE PREVIEW PENATAAN RAPOR -->
    <div class="card" style="position:sticky;top:70px;">
      <div class="card-header">
        <h3 class="card-title">Live Preview Tata Letak Rapor PTS</h3>
        <span class="badge badge-blue">{{ cfg.kertas }} • {{ cfg.orientasi }} • {{ cfg.font_size }}px</span>
      </div>
      <div class="card-body" style="background:var(--preview-bg);padding:16px;overflow:auto;max-height:78vh;">
        <div
          class="rapor-sheet"
          :style="{
            padding: `${cfg.margin_top}px ${cfg.margin_right}px ${cfg.margin_bottom}px ${cfg.margin_left}px`,
            fontSize: `${cfg.font_size}px`,
            lineHeight: cfg.line_height,
          }"
        >
          <div v-if="cfg.cetak_watermark" class="rapor-watermark" :style="{ opacity: cfg.watermark_opacity || 0.08 }">
            <div class="rapor-watermark-text">{{ cfg.cetak_watermark }}</div>
          </div>

          <div class="rapor-inner">
            <div v-if="Number(cfg.kop_tampil)" style="display:flex;align-items:center;justify-content:space-between;border-bottom:3px double #000;padding-bottom:6px;margin-bottom:10px;text-align:center;">
              <img v-if="Number(cfg.kop_logo_kiri) && logoKiri" :src="logoKiri" style="width:48px;height:48px;object-fit:contain;" />
              <div style="flex:1;padding:0 8px;">
                <div style="font-weight:700;font-size:1.05em;">{{ cfg.kop_baris1 }}</div>
                <div style="font-weight:800;font-size:1.2em;">{{ cfg.kop_baris2 || appState.lembaga?.nama }}</div>
                <div style="font-size:0.85em;">{{ cfg.kop_baris3 || appState.lembaga?.alamat }}</div>
              </div>
              <img v-if="Number(cfg.kop_logo_kanan) && logoKanan" :src="logoKanan" style="width:48px;height:48px;object-fit:contain;" />
            </div>

            <div style="text-align:center;font-weight:700;margin-bottom:10px;">
              <div>{{ cfg.judul_rapor }}</div>
              <div style="font-size:0.95em;">{{ cfg.subjudul_rapor }}</div>
            </div>

            <div v-for="sec in cfg.urutan_seksi" :key="sec" style="margin-bottom:8px;">
              <div v-if="sec === 'nilai'">
                <strong>Capaian Nilai Mata Pelajaran (Contoh)</strong>
                <table class="rapor-table" style="margin-top:4px;">
                  <thead>
                    <tr>
                      <th style="width:28px;">No</th>
                      <th>Mata Pelajaran</th>
                      <th v-if="Number(cfg.tampil_kkm)" style="width:44px;">KKM</th>
                      <th style="width:48px;">Nilai</th>
                      <th v-if="Number(cfg.tampil_predikat)" style="width:46px;">Pred</th>
                      <th v-if="Number(cfg.tampil_deskripsi)">Deskripsi Capaian</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr>
                      <td style="text-align:center;">1</td>
                      <td>Al-Qur'an Hadis</td>
                      <td v-if="Number(cfg.tampil_kkm)" style="text-align:center;">75</td>
                      <td style="text-align:center;">88</td>
                      <td v-if="Number(cfg.tampil_predikat)" style="text-align:center;">B</td>
                      <td v-if="Number(cfg.tampil_deskripsi)">Baik dalam menguasai materi Penilaian Tengah Semester.</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-else-if="sec === 'sikap' && Number(cfg.tampil_sikap)" style="border:1px solid #000;padding:4px 6px;font-size:0.9em;">
                <strong>Sikap Spiritual &amp; Sosial (K13):</strong> Predikat Baik
              </div>
              <div v-else-if="sec === 'kokurikuler' && Number(cfg.tampil_kokurikuler)" style="border:1px solid #000;padding:4px 6px;font-size:0.9em;">
                <strong>Kokurikuler:</strong> Kegiatan Profil Lulusan (Baik)
              </div>
              <div v-else-if="sec === 'p5ra' && Number(cfg.tampil_p5ra)" style="border:1px solid #000;padding:4px 6px;font-size:0.9em;">
                <strong>Proyek P5RA:</strong> Berkembang Sesuai Harapan (BSH)
              </div>
              <div v-else-if="sec === 'ekstra' && Number(cfg.tampil_ekstra)" style="border:1px solid #000;padding:4px 6px;font-size:0.9em;">
                <strong>Ekstrakurikuler:</strong> Pramuka — Sangat Baik
              </div>
              <div v-else-if="sec === 'prestasi' && Number(cfg.tampil_prestasi)" style="border:1px solid #000;padding:4px 6px;font-size:0.9em;">
                <strong>Prestasi:</strong> Juara 1 KSM Tingkat Kabupaten
              </div>
              <div v-else-if="sec === 'absen' && Number(cfg.tampil_absen)" style="border:1px solid #000;padding:4px 6px;font-size:0.9em;">
                <strong>Ketidakhadiran:</strong> Sakit: 0 | Izin: 1 | Tanpa Keterangan: 0
              </div>
              <div v-else-if="sec === 'catatan' && Number(cfg.tampil_catatan)" style="border:1px solid #000;padding:4px 6px;font-size:0.9em;">
                <strong>Catatan Wali Kelas:</strong> Pertahankan prestasi belajar pada tengah semester ini.
              </div>
            </div>

            <div style="display:flex;justify-content:space-between;margin-top:16px;text-align:center;font-size:0.9em;">
              <div v-if="Number(cfg.tampil_ttd_ortu)" style="flex:1;">
                <div>Mengetahui,</div>
                <div>{{ cfg.label_ttd_ortu }}</div>
                <div style="height:36px;"></div>
                <div>( ............................ )</div>
              </div>
              <div v-if="Number(cfg.tampil_ttd_walas)" style="flex:1;">
                <div>{{ cfg.cetak_tempat || 'Kota' }}, {{ cfg.cetak_tanggal || '2025-10-15' }}</div>
                <div>{{ cfg.label_ttd_walas }}</div>
                <div style="height:36px;"></div>
                <div><strong>Nama Wali Kelas</strong></div>
              </div>
              <div v-if="Number(cfg.tampil_ttd_kepala)" style="flex:1;">
                <div>Mengetahui,</div>
                <div>{{ cfg.label_ttd_kepala }}</div>
                <div style="height:36px;"></div>
                <div><strong>{{ appState.lembaga?.kepala_nama || 'Nama Kepala Madrasah' }}</strong></div>
              </div>
            </div>

            <div v-if="cfg.footer_teks || Number(cfg.tampil_nomor_halaman)" style="border-top:1px solid #94a3b8;margin-top:14px;padding-top:4px;display:flex;justify-content:space-between;font-size:0.8em;color:#475569;">
              <span>{{ cfg.footer_teks }}</span>
              <span v-if="Number(cfg.tampil_nomor_halaman)">Halaman 1</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, computed, onMounted, watch } from 'vue';
import { appState, activeJenjang, apiGet, apiPost, assetUrl, notify } from '../../api';

const cfg = reactive({
  judul_rapor: 'CAPAIAN HASIL PENILAIAN TENGAH SEMESTER (PTS)',
  subjudul_rapor: activeJenjang().nama_lengkap.toUpperCase(),
  cetak_tempat: '', cetak_tanggal: '', cetak_watermark: '',
  watermark_logo: 0, watermark_opacity: 0.08,
  kertas: 'A4', orientasi: 'portrait',
  margin_top: 12, margin_bottom: 12, margin_left: 15, margin_right: 15,
  font_size: 11, line_height: 1.35,
  kop_tampil: 1, kop_baris1: '', kop_baris2: '', kop_baris3: '',
  kop_logo_kiri: 1, kop_logo_kanan: 0,
  tampil_nomor_halaman: 1, footer_teks: '',
  tampil_sampul: 1, tampil_identitas: 1, tampil_sikap: 1, tampil_kkm: 1,
  tampil_predikat: 1, tampil_deskripsi: 1, tampil_p5ra: 1, tampil_kokurikuler: 1,
  tampil_ekstra: 1, tampil_prestasi: 1, tampil_absen: 1, tampil_catatan: 1,
  tampil_tanggapan_ortu: 1, tampil_qr: 1,
  tampil_ttd_ortu: 1, tampil_ttd_walas: 1, tampil_ttd_kepala: 1,
  label_ttd_ortu: 'Orang Tua / Wali', label_ttd_walas: 'Wali Kelas', label_ttd_kepala: 'Kepala Madrasah',
  urutan_seksi: ['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan'],
});

const labelSeksi = {
  sikap: 'Sikap Spiritual & Sosial (K13)',
  nilai: 'Tabel Nilai Mata Pelajaran (PTS/STS)',
  kokurikuler: 'Penilaian Kokurikuler',
  p5ra: 'Proyek P5RA',
  ekstra: 'Ekstrakurikuler',
  prestasi: 'Prestasi Siswa',
  absen: 'Ketidakhadiran (Absensi)',
  catatan: 'Catatan Wali Kelas',
};

const logoKiri = computed(() =>
  appState.lembaga?.logo_kiri ? assetUrl(appState.lembaga.logo_kiri) : ''
);
const logoKanan = computed(() =>
  appState.lembaga?.logo_kanan ? assetUrl(appState.lembaga.logo_kanan) : (appState.lembaga?.logo ? assetUrl(appState.lembaga.logo) : '')
);

async function load() {
  const res = await apiGet('/api/operator/cetak-settings');
  Object.assign(cfg, res.data || {});
}

function moveSeksi(idx, delta) {
  const target = idx + delta;
  if (target < 0 || target >= cfg.urutan_seksi.length) return;
  const arr = [...cfg.urutan_seksi];
  [arr[idx], arr[target]] = [arr[target], arr[idx]];
  cfg.urutan_seksi = arr;
}

async function save() {
  const res = await apiPost('/api/operator/cetak-settings', cfg);
  Object.assign(cfg, res.data || {});
  notify('Penataan & pengaturan cetak rapor PTS berhasil disimpan!');
}

onMounted(load);
watch(() => appState.semesterAktif?.id, load);
</script>
