<template>
  <div class="modal-backdrop" @click.self="$emit('close')">
    <div class="modal-box modal-xl">
      <div class="modal-header no-print">
        <div>
          <h3 class="card-title">Pratinjau &amp; Cetak: {{ modeTitle }}</h3>
          <div v-if="payload" style="font-size:12px;color:var(--muted);">
            Kelas {{ payload.kelas.nama }} (Fase {{ payload.kelas.fase || 'E' }}) •
            {{ mode === 'legger' ? (leggerData.rows.length + ' siswa') : (payload.rapor.length + ' siswa') }} •
            Kertas {{ mode === 'legger' ? 'A4 Landscape' : `${cfg.kertas} ${cfg.orientasi}` }}
          </div>
        </div>
        <div class="btn-row">
          <label v-if="mode === 'rapor'" style="font-size:12px;display:flex;align-items:center;gap:5px;margin-right:6px;">
            <input type="checkbox" v-model="localIncludeSampul" /> Sertakan Sampul &amp; Identitas
          </label>
          <button class="btn btn-indigo btn-sm" :disabled="!ready" @click="doPrint">🖨️ Cetak / Simpan PDF</button>
          <button class="btn btn-outline btn-sm" @click="$emit('close')">Tutup</button>
        </div>
      </div>

      <div class="modal-body" style="background:var(--preview-bg);">
        <div v-if="!ready" style="text-align:center;padding:44px;font-weight:600;">Memuat dokumen cetak...</div>

        <!-- ==================== MODE LEGGER PDF (LANDSCAPE) ==================== -->
        <div v-else-if="mode === 'legger'" class="rapor-sheet" style="width:297mm;padding:12mm;font-size:10.5px;">
          <div class="rapor-inner">
            <div style="display:flex;align-items:center;justify-content:space-between;border-bottom:3px double #000;padding-bottom:6px;margin-bottom:10px;text-align:center;">
              <img v-if="Number(cfg.kop_logo_kiri) && logoKiri" :src="logoKiri" style="width:52px;height:52px;object-fit:contain;" />
              <div style="flex:1;padding:0 10px;">
                <div style="font-weight:700;font-size:12px;">{{ cfg.kop_baris1 }}</div>
                <div style="font-weight:800;font-size:15px;">{{ cfg.kop_baris2 || payload.lembaga.nama }}</div>
                <div style="font-style:italic;font-size:11px;">{{ alamatKop }}</div>
              </div>
              <img v-if="Number(cfg.kop_logo_kanan) && logoKanan" :src="logoKanan" style="width:52px;height:52px;object-fit:contain;" />
            </div>

            <div style="text-align:center;font-weight:800;font-size:13px;margin-bottom:8px;">
              LEGGER NILAI PENILAIAN TENGAH SEMESTER (PTS) — KELAS {{ payload.kelas.nama }}<br />
              <span style="font-weight:500;font-size:11px;">Semester {{ payload.semester.nama }} Tahun Ajaran {{ payload.semester.tahun_ajaran_nama }} • Wali Kelas: {{ payload.kelas.walas_nama || '-' }}</span>
            </div>

            <table class="rapor-table">
              <thead>
                <tr>
                  <th style="width:28px;">No</th>
                  <th style="width:90px;">NISN</th>
                  <th>Nama Siswa</th>
                  <th style="width:28px;">L/P</th>
                  <th v-for="m in leggerData.mapels" :key="m.id" style="font-size:9.5px;">{{ m.nama_singkat || m.kode }}</th>
                  <th style="width:46px;">Jml</th>
                  <th style="width:44px;">Rata</th>
                  <th style="width:36px;">Rank</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(r, idx) in leggerData.rows" :key="r.id">
                  <td style="text-align:center;">{{ idx + 1 }}</td>
                  <td>{{ r.nisn || r.nis_lokal }}</td>
                  <td>{{ r.nama }}</td>
                  <td style="text-align:center;">{{ r.jk }}</td>
                  <td v-for="m in leggerData.mapels" :key="m.id" style="text-align:center;">
                    {{ r.nilai_mapel[m.id] != null ? Math.round(r.nilai_mapel[m.id]) : '-' }}
                  </td>
                  <td style="text-align:center;font-weight:700;">{{ Math.round(r.jumlah) }}</td>
                  <td style="text-align:center;font-weight:700;">{{ r.rata_rata }}</td>
                  <td style="text-align:center;font-weight:700;">{{ r.peringkat }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- ==================== MODE PER-SISWA / BATCH KELAS ==================== -->
        <template v-else>
          <div v-for="(item, rIdx) in payload.rapor" :key="item.siswa.id">
            <!-- 1. SAMPUL RAPOR -->
            <div v-if="showSampul" :class="['rapor-sheet', (showIdentitas || showMain || rIdx < payload.rapor.length - 1) ? 'page-break' : '']" :style="sheetStyle">
              <div class="rapor-inner" style="text-align:center;display:flex;flex-direction:column;justify-content:space-between;min-height:245mm;padding:18mm 8mm;">
                <div>
                  <div v-if="logoKiri || logoKanan" style="display:flex;justify-content:center;gap:24px;margin-bottom:16px;">
                    <img v-if="logoKiri" :src="logoKiri" style="width:86px;height:86px;object-fit:contain;" />
                    <img v-if="logoKanan" :src="logoKanan" style="width:86px;height:86px;object-fit:contain;" />
                  </div>
                  <div style="font-weight:700;font-size:1.15em;">{{ cfg.kop_baris1 }}</div>
                  <h2 style="margin:12px 0 4px;font-size:1.45em;">{{ cfg.judul_rapor }}</h2>
                  <h3 style="margin:4px 0;font-size:1.25em;">{{ payload.lembaga.nama }}</h3>
                  <div style="font-size:0.98em;font-weight:600;margin-bottom:4px;">{{ payload.jenjang_meta?.nama_lengkap || '' }}</div>
                  <div style="font-size:1em;">Semester {{ payload.semester.nama }} — Tahun Ajaran {{ payload.semester.tahun_ajaran_nama }}</div>
                </div>

                <div style="margin:24px auto;max-width:420px;width:100%;">
                  <div style="margin-bottom:6px;font-weight:700;">NAMA PESERTA DIDIK</div>
                  <div style="border:2px solid #000;padding:10px 14px;font-size:1.25em;font-weight:700;">{{ item.siswa.nama }}</div>
                  <div style="margin-top:16px;margin-bottom:6px;font-weight:700;">NIS / NISN</div>
                  <div style="border:1.5px solid #000;padding:8px 14px;font-size:1.05em;">
                    {{ item.siswa.nis_lokal }} / {{ item.siswa.nisn || '-' }}
                  </div>
                </div>

                <div>
                  <div style="font-weight:700;font-size:1.1em;">{{ payload.lembaga.nama }}</div>
                  <div>{{ alamatKop }}</div>
                </div>
              </div>
            </div>

            <!-- 2. IDENTITAS PESERTA DIDIK -->
            <div v-if="showIdentitas" :class="['rapor-sheet', (showMain || rIdx < payload.rapor.length - 1) ? 'page-break' : '']" :style="sheetStyle">
              <div class="rapor-inner">
                <h3 style="text-align:center;margin:0 0 14px;text-decoration:underline;">IDENTITAS PESERTA DIDIK</h3>
                <table style="line-height:1.9;">
                  <tbody>
                    <tr><td style="width:210px;">1. Nama Peserta Didik</td><td style="width:14px;">:</td><td><strong>{{ item.siswa.nama }}</strong></td></tr>
                    <tr><td>2. NIS / NISN</td><td>:</td><td>{{ item.siswa.nis_lokal }} / {{ item.siswa.nisn || '-' }}</td></tr>
                    <tr><td>3. Tempat, Tanggal Lahir</td><td>:</td><td>{{ item.siswa.tempat_lahir || '-' }}, {{ formatTanggal(item.siswa.tgl_lahir) }}</td></tr>
                    <tr><td>4. Jenis Kelamin</td><td>:</td><td>{{ item.siswa.jk === 'P' ? 'Perempuan' : 'Laki-laki' }}</td></tr>
                    <tr><td>5. Agama</td><td>:</td><td>{{ item.siswa.agama || 'Islam' }}</td></tr>
                    <tr><td>6. Status dalam Keluarga</td><td>:</td><td>{{ item.siswa.status_keluarga || '-' }} (Anak ke-{{ item.siswa.anak_ke || '-' }})</td></tr>
                    <tr><td>7. Alamat Peserta Didik</td><td>:</td><td>{{ item.siswa.alamat || '-' }}</td></tr>
                    <tr><td>8. Madrasah / Sekolah Asal</td><td>:</td><td>{{ item.siswa.sekolah_asal || '-' }}</td></tr>
                    <tr><td>9. Diterima di Madrasah ini</td><td>:</td><td>Di Kelas {{ item.siswa.tingkat_awal || payload.jenjang_meta?.tingkat_default || '10' }}, Tanggal {{ formatTanggal(item.siswa.tgl_terima) }}</td></tr>
                    <tr><td>10. Nama Orang Tua</td><td>:</td><td>Ayah: {{ item.siswa.nama_ayah || '-' }} / Ibu: {{ item.siswa.nama_ibu || '-' }}</td></tr>
                    <tr><td>11. Pekerjaan Orang Tua</td><td>:</td><td>Ayah: {{ item.siswa.pekerjaan_ayah || '-' }} / Ibu: {{ item.siswa.pekerjaan_ibu || '-' }}</td></tr>
                    <tr><td>12. Alamat Orang Tua</td><td>:</td><td>{{ item.siswa.alamat_ortu || '-' }}</td></tr>
                    <tr v-if="item.siswa.nama_wali"><td>13. Nama Wali</td><td>:</td><td>{{ item.siswa.nama_wali }} ({{ item.siswa.pekerjaan_wali || '-' }})</td></tr>
                  </tbody>
                </table>
              </div>
            </div>

            <!-- 3. HALAMAN UTAMA CAPAIAN PTS -->
            <div v-if="showMain" :class="['rapor-sheet', rIdx < payload.rapor.length - 1 ? 'page-break' : '']" :style="sheetStyle">
              <div v-if="cfg.cetak_watermark" class="rapor-watermark" :style="{ opacity: cfg.watermark_opacity || 0.08 }">
                <div class="rapor-watermark-text">{{ cfg.cetak_watermark }}</div>
              </div>

              <div class="rapor-inner">
                <!-- KOP MADRASAH 2 LOGO (PERSIS IMAGES 10 & 14) -->
                <div v-if="Number(cfg.kop_tampil)" style="display:flex;align-items:center;justify-content:space-between;border-bottom:3px double #000;padding-bottom:7px;margin-bottom:8px;text-align:center;">
                  <div style="width:70px;display:flex;justify-content:flex-start;">
                    <img v-if="Number(cfg.kop_logo_kiri) && logoKiri" :src="logoKiri" style="width:64px;height:64px;object-fit:contain;" />
                  </div>
                  <div style="flex:1;padding:0 8px;line-height:1.25;">
                    <div style="font-weight:700;font-size:1.15em;letter-spacing:0.02em;">{{ cfg.kop_baris1 }}</div>
                    <div style="font-weight:800;font-size:1.35em;margin:1px 0;">{{ cfg.kop_baris2 || payload.lembaga.nama }}</div>
                    <div style="font-style:italic;font-size:0.92em;">{{ cfg.kop_baris3 || payload.lembaga.alamat }}</div>
                    <div v-if="wilayahKop" style="font-style:italic;font-size:0.92em;">{{ wilayahKop }}</div>
                  </div>
                  <div style="width:70px;display:flex;justify-content:flex-end;">
                    <img v-if="Number(cfg.kop_logo_kanan) && logoKanan" :src="logoKanan" style="width:64px;height:64px;object-fit:contain;" />
                  </div>
                </div>

                <!-- BLOK IDENTITAS SISWA + GARIS GANDA BAWAH (PERSIS IMAGES 10 & 14) -->
                <table style="border-bottom:3px double #000;padding-bottom:6px;margin-bottom:12px;font-size:0.98em;">
                  <tbody>
                    <tr>
                      <td style="width:13%;padding:2px 0;">NAMA</td><td style="width:2%;">:</td><td style="width:45%;"><strong>{{ item.siswa.nama }}</strong></td>
                      <td style="width:16%;">Kelas</td><td style="width:2%;">:</td><td>{{ payload.kelas.nama }}</td>
                    </tr>
                    <tr>
                      <td style="padding:2px 0;">NIS/NISN</td><td>:</td><td>{{ item.siswa.nis_lokal }} / {{ item.siswa.nisn || '-' }}</td>
                      <td>Fase</td><td>:</td><td>{{ payload.kelas.fase || 'E' }}</td>
                    </tr>
                    <tr>
                      <td style="padding:2px 0;">Madrasah</td><td>:</td><td>{{ payload.lembaga.nama }}</td>
                      <td>Semester</td><td>:</td><td>{{ payload.semester.nama }}</td>
                    </tr>
                    <tr>
                      <td style="padding:2px 0 6px;">Alamat</td><td style="padding-bottom:6px;">:</td><td style="padding-bottom:6px;">{{ payload.lembaga.alamat || '-' }}</td>
                      <td style="padding-bottom:6px;">Tahun Ajaran</td><td style="padding-bottom:6px;">:</td><td style="padding-bottom:6px;">{{ payload.semester.tahun_ajaran_nama }}</td>
                    </tr>
                  </tbody>
                </table>

                <!-- JUDUL TENGAH -->
                <div style="text-align:center;font-weight:800;font-size:1.18em;margin-bottom:10px;letter-spacing:0.02em;">
                  {{ mode === 'lampiran' ? 'LAMPIRAN CAPAIAN P5RA, KOKURIKULER & EKSTRAKURIKULER' : mode === 'rekap' ? 'REKAP HASIL PENILAIAN TENGAH SEMESTER (PTS)' : cfg.judul_rapor }}
                </div>

                <!-- SEKSI DINAMIS -->
                <template v-for="sec in activeSections" :key="sec">
                  <!-- SIKAP K13 -->
                  <div v-if="sec === 'sikap' && Number(cfg.tampil_sikap) && isK13" style="margin-bottom:10px;">
                    <div style="font-weight:700;margin-bottom:4px;">Sikap Spiritual dan Sosial</div>
                    <table class="rapor-table">
                      <thead><tr><th style="width:150px;">Aspek</th><th style="width:95px;">Predikat</th><th>Deskripsi</th></tr></thead>
                      <tbody>
                        <tr>
                          <td><strong>1. Sikap Spiritual</strong></td>
                          <td style="text-align:center;">{{ item.sikap?.spiritual?.predikat || 'Baik' }}</td>
                          <td>{{ item.sikap?.spiritual?.deskripsi || 'Menjalankan ibadah dengan baik.' }}</td>
                        </tr>
                        <tr>
                          <td><strong>2. Sikap Sosial</strong></td>
                          <td style="text-align:center;">{{ item.sikap?.sosial?.predikat || 'Baik' }}</td>
                          <td>{{ item.sikap?.sosial?.deskripsi || 'Menunjukkan sikap jujur, disiplin, dan santun.' }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <!-- TABEL NILAI MATA PELAJARAN -->
                  <div v-if="sec === 'nilai'" style="margin-bottom:12px;">
                    <table class="rapor-table">
                      <thead>
                        <tr>
                          <th colspan="2" style="width:31%;">Mata Pelajaran</th>
                          <th v-if="Number(cfg.tampil_kkm) && isK13" style="width:42px;">KKM</th>
                          <th style="width:68px;">{{ isK13 ? 'Pengetahuan' : 'Nilai Akhir' }}</th>
                          <th v-if="Number(cfg.tampil_predikat) && isK13" style="width:40px;">Pred</th>
                          <th v-if="isK13" style="width:68px;">Keterampilan</th>
                          <th v-if="isK13 && Number(cfg.tampil_predikat)" style="width:40px;">Pred</th>
                          <th v-if="Number(cfg.tampil_deskripsi) && mode !== 'rekap'">Capaian Kompetensi</th>
                        </tr>
                      </thead>
                      <tbody>
                        <template v-for="(group, gIdx) in buildMapelGroups(item.nilai_mapel)" :key="'grp-' + gIdx">
                          <tr v-if="group.title">
                            <td :colspan="colSpanNilai" style="font-weight:700;background:#fff;">{{ group.title }}</td>
                          </tr>
                          <template v-for="entry in group.entries" :key="entry.key">
                            <!-- SUB-GRUP PAI / MUATAN LOKAL (PERSIS IMAGE 10 & 14) -->
                            <template v-if="entry.isSubGroup">
                              <tr>
                                <td style="width:28px;text-align:center;">{{ entry.no }}</td>
                                <td style="font-weight:600;">{{ entry.title }}</td>
                                <td v-if="Number(cfg.tampil_kkm) && isK13"></td>
                                <td></td>
                                <td v-if="Number(cfg.tampil_predikat) && isK13"></td>
                                <td v-if="isK13"></td>
                                <td v-if="isK13 && Number(cfg.tampil_predikat)"></td>
                                <td v-if="Number(cfg.tampil_deskripsi) && mode !== 'rekap'"></td>
                              </tr>
                              <tr v-for="(sub, sIdx) in entry.items" :key="sub.ajar_id">
                                <td style="border-top:none;border-bottom:none;"></td>
                                <td style="padding-left:10px;">{{ String.fromCharCode(65 + sIdx) }}. {{ sub.nama }}</td>
                                <td v-if="Number(cfg.tampil_kkm) && isK13" style="text-align:center;">{{ sub.kkm }}</td>
                                <td style="text-align:center;">{{ Math.round(sub.nilai_akhir) }}</td>
                                <td v-if="Number(cfg.tampil_predikat) && isK13" style="text-align:center;">{{ sub.predikat || '-' }}</td>
                                <td v-if="isK13" style="text-align:center;">{{ Math.round(sub.ket_nilai) }}</td>
                                <td v-if="isK13 && Number(cfg.tampil_predikat)" style="text-align:center;">{{ sub.ket_predikat || '-' }}</td>
                                <td v-if="Number(cfg.tampil_deskripsi) && mode !== 'rekap'" style="text-align:left;">{{ sub.deskripsi || '-' }}</td>
                              </tr>
                            </template>
                            <!-- BARIS MAPEL BIASA -->
                            <tr v-else>
                              <td style="width:28px;text-align:center;">{{ entry.no }}</td>
                              <td>{{ entry.item.nama }}</td>
                              <td v-if="Number(cfg.tampil_kkm) && isK13" style="text-align:center;">{{ entry.item.kkm }}</td>
                              <td style="text-align:center;">{{ Math.round(entry.item.nilai_akhir) }}</td>
                              <td v-if="Number(cfg.tampil_predikat) && isK13" style="text-align:center;">{{ entry.item.predikat || '-' }}</td>
                              <td v-if="isK13" style="text-align:center;">{{ Math.round(entry.item.ket_nilai) }}</td>
                              <td v-if="isK13 && Number(cfg.tampil_predikat)" style="text-align:center;">{{ entry.item.ket_predikat || '-' }}</td>
                              <td v-if="Number(cfg.tampil_deskripsi) && mode !== 'rekap'" style="text-align:left;">{{ entry.item.deskripsi || '-' }}</td>
                            </tr>
                          </template>
                        </template>
                        <!-- BARIS JUMLAH NILAI (PERSIS IMAGES 11 & 15) -->
                        <tr>
                          <td colspan="2" style="font-weight:700;">Jumlah</td>
                          <td v-if="Number(cfg.tampil_kkm) && isK13"></td>
                          <td style="text-align:center;font-weight:700;">{{ Math.round(item.jumlah_nilai) }}</td>
                          <td v-if="Number(cfg.tampil_predikat) && isK13"></td>
                          <td v-if="isK13"></td>
                          <td v-if="isK13 && Number(cfg.tampil_predikat)"></td>
                          <td v-if="Number(cfg.tampil_deskripsi) && mode !== 'rekap'">
                            <span v-if="mode === 'rekap'">Rata-Rata: {{ item.rata_rata }}</span>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <!-- KOKURIKULER NARASI (PERSIS IMAGES 12 & 15) -->
                  <div v-if="sec === 'kokurikuler' && Number(cfg.tampil_kokurikuler) && item.kokurikuler.length" style="margin-bottom:10px;">
                    <div style="font-weight:700;margin-bottom:4px;">Kokurikuler</div>
                    <div class="rapor-box">{{ item.kokurikuler_narasi }}</div>
                  </div>

                  <!-- P5RA -->
                  <div v-if="sec === 'p5ra' && Number(cfg.tampil_p5ra) && item.p5ra.length" style="margin-bottom:10px;">
                    <div style="font-weight:700;margin-bottom:4px;">Proyek Penguatan Profil Pelajar Pancasila &amp; Rahmatan lil Alamin (P5RA)</div>
                    <table class="rapor-table">
                      <thead><tr><th style="width:30px;">No</th><th>Proyek / Tema</th><th>Dimensi &amp; Nilai RA</th><th style="width:68px;">Capaian</th></tr></thead>
                      <tbody>
                        <tr v-for="(p, pIdx) in item.p5ra" :key="p.id">
                          <td style="text-align:center;">{{ pIdx + 1 }}</td>
                          <td><strong>{{ p.proyek_judul }}</strong> ({{ p.tema }})</td>
                          <td>{{ p.dimensi }} — {{ p.subelemen }} <span v-if="p.nilai_ra">({{ p.nilai_ra }})</span></td>
                          <td style="text-align:center;font-weight:700;">{{ p.nilai }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <!-- EKSTRAKURIKULER (MIN 2 BARIS — PERSIS IMAGES 12 & 15) -->
                  <div v-if="sec === 'ekstra' && Number(cfg.tampil_ekstra)" style="margin-bottom:10px;">
                    <div style="font-weight:700;margin-bottom:4px;">Ekstrakurikuler</div>
                    <table class="rapor-table">
                      <thead><tr><th style="width:32px;">No</th><th style="width:34%;">Kegiatan Ekstrakurikuler</th><th style="width:15%;">Nilai</th><th>Keterangan</th></tr></thead>
                      <tbody>
                        <tr v-for="rowIdx in Math.max(2, item.ekskul.length)" :key="'ek-' + rowIdx">
                          <td style="text-align:center;">{{ rowIdx }}</td>
                          <td>{{ item.ekskul[rowIdx - 1]?.ekskul_nama || '' }}</td>
                          <td style="text-align:center;">{{ item.ekskul[rowIdx - 1]?.predikat || '' }}</td>
                          <td>{{ item.ekskul[rowIdx - 1]?.keterangan || '' }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <!-- PRESTASI (MIN 3 BARIS — PERSIS IMAGES 12 & 15) -->
                  <div v-if="sec === 'prestasi' && Number(cfg.tampil_prestasi)" style="margin-bottom:10px;">
                    <div style="font-weight:700;margin-bottom:4px;">Prestasi</div>
                    <table class="rapor-table">
                      <thead><tr><th style="width:32px;">No</th><th style="width:34%;">Jenis Prestasi</th><th>Keterangan</th></tr></thead>
                      <tbody>
                        <tr v-for="rowIdx in Math.max(3, item.prestasi.length)" :key="'pr-' + rowIdx">
                          <td style="text-align:center;">{{ rowIdx }}</td>
                          <td>{{ item.prestasi[rowIdx - 1]?.jenis || '' }}</td>
                          <td>{{ item.prestasi[rowIdx - 1]?.keterangan || '' }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>

                  <!-- KETIDAKHADIRAN (PERSIS IMAGES 12 & 13) -->
                  <div v-if="sec === 'absen' && Number(cfg.tampil_absen)" style="margin-bottom:10px;">
                    <div style="font-weight:700;margin-bottom:4px;">Ketidakhadiran</div>
                    <table class="rapor-table">
                      <tbody>
                        <tr><td style="width:38%;">Sakit</td><td style="width:14%;text-align:center;">{{ item.absen.sakit || 0 }}</td><td>Hari</td></tr>
                        <tr><td>Izin</td><td style="text-align:center;">{{ item.absen.izin || 0 }}</td><td>Hari</td></tr>
                        <tr><td>Alpa</td><td style="text-align:center;">{{ item.absen.alpha || 0 }}</td><td>Hari</td></tr>
                      </tbody>
                    </table>
                  </div>

                  <!-- CATATAN WALI KELAS -->
                  <div v-if="sec === 'catatan' && Number(cfg.tampil_catatan)" style="margin-bottom:10px;">
                    <div style="font-weight:700;margin-bottom:4px;">Catatan Wali Kelas</div>
                    <div class="rapor-box">{{ item.catatan || '' }}</div>
                  </div>
                </template>

                <!-- TANGGAPAN ORANG TUA/WALI (PERSIS IMAGES 12 & 13) -->
                <div v-if="mode === 'rapor' && Number(cfg.tampil_tanggapan_ortu ?? 1)" style="margin-bottom:14px;">
                  <div style="font-weight:700;margin-bottom:4px;">Tanggapan Orang Tua/Wali</div>
                  <div class="rapor-box" style="min-height:54px;"></div>
                </div>

                <!-- BLOK TANDA TANGAN + QR CODE VERIFIKASI (PERSIS IMAGE 13) -->
                <div style="margin-top:16px;page-break-inside:avoid;">
                  <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                    <div v-if="Number(cfg.tampil_ttd_ortu)" style="width:38%;padding-left:18px;">
                      <div>&nbsp;</div>
                      <div>{{ cfg.label_ttd_ortu || 'Orang Tua/Wali' }}</div>
                      <div style="height:54px;"></div>
                      <div style="border-bottom:1px solid #000;width:165px;"></div>
                    </div>
                    <div v-if="Number(cfg.tampil_ttd_walas)" style="width:42%;">
                      <div>{{ cfg.cetak_tempat || payload.lembaga.kabupaten }}, {{ formatTanggal(cfg.cetak_tanggal) }}</div>
                      <div>{{ cfg.label_ttd_walas || 'Wali Kelas' }}</div>
                      <div style="height:54px;"></div>
                      <div style="font-weight:700;">{{ payload.kelas.walas_nama || '................................' }}</div>
                      <div>NIP. {{ payload.kelas.walas_nip || '-' }}</div>
                    </div>
                  </div>

                  <div style="display:flex;align-items:flex-start;margin-top:12px;">
                    <!-- QR CODE VERIFIKASI (OFFLINE SVG) -->
                    <div style="width:38%;padding-left:10px;">
                      <div v-if="Number(cfg.tampil_qr ?? 1)" style="position:relative;width:88px;height:88px;">
                        <svg :viewBox="`0 0 ${qrSize} ${qrSize}`" width="88" height="88" style="display:block;">
                          <rect :width="qrSize" :height="qrSize" fill="#fff" />
                          <template v-for="(cell, ci) in buildQrCells(item)" :key="ci">
                            <rect :x="cell.x" :y="cell.y" width="1" height="1" fill="#000" />
                          </template>
                        </svg>
                        <img
                          v-if="logoKiri || logoKanan"
                          :src="logoKiri || logoKanan"
                          style="position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);width:22px;height:22px;background:#fff;padding:2px;border-radius:3px;object-fit:contain;"
                        />
                      </div>
                    </div>

                    <div v-if="Number(cfg.tampil_ttd_kepala)" style="width:42%;">
                      <div>Mengetahui</div>
                      <div>{{ cfg.label_ttd_kepala || 'Kepala Madrasah' }}</div>
                      <div style="height:54px;display:flex;align-items:center;">
                        <img v-if="payload.lembaga.kepala_ttd" :src="assetUrl(payload.lembaga.kepala_ttd)" style="max-height:50px;object-fit:contain;" />
                      </div>
                      <div style="font-weight:700;">{{ payload.lembaga.kepala_nama || '................................' }}</div>
                      <div>NIP. {{ payload.lembaga.kepala_nip || '-' }}</div>
                    </div>
                  </div>
                </div>

                <!-- FOOTER HALAMAN (PERSIS IMAGES 11, 13, 15) -->
                <div v-if="Number(cfg.tampil_nomor_halaman)" style="margin-top:20px;padding-top:4px;display:flex;justify-content:space-between;font-size:0.85em;color:#1e293b;">
                  <span>{{ payload.kelas.nama }} _ {{ item.siswa.nama }} _ {{ item.siswa.nisn || item.siswa.nis_lokal }}</span>
                  <span>Halaman 1</span>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue';
import { apiGet, assetUrl } from '../api';

const props = defineProps({
  kelasId: { type: Number, required: true },
  siswaId: { type: Number, default: 0 },
  mode: { type: String, default: 'rapor' }, // rapor | nilai | rekap | sampul | identitas | lampiran | legger
  includeSampul: { type: Boolean, default: false },
});
defineEmits(['close']);

const payload = ref(null);
const leggerData = reactive({ mapels: [], rows: [] });
const localIncludeSampul = ref(props.includeSampul);
const qrSize = 25;
let styleEl = null;

const ready = computed(() => (props.mode === 'legger' ? !!payload.value && leggerData.rows !== null : !!payload.value));
const cfg = computed(() => payload.value?.cetak || {});
const isK13 = computed(() => Number(payload.value?.kelas?.kurikulum_id) === 1);

const modeTitle = computed(() => ({
  rapor: 'Rapor PTS Lengkap',
  nilai: 'Lembar Nilai PTS',
  rekap: 'Rekap Nilai PTS',
  sampul: 'Sampul Rapor PTS',
  identitas: 'Identitas Peserta Didik',
  lampiran: 'Lampiran P5RA / Kokurikuler / Ekskul',
  legger: 'Legger Nilai PTS (PDF)',
}[props.mode] || 'Cetak Rapor PTS'));

const showSampul = computed(() => props.mode === 'sampul' || (props.mode === 'rapor' && localIncludeSampul.value));
const showIdentitas = computed(() => props.mode === 'identitas' || (props.mode === 'rapor' && localIncludeSampul.value && Number(cfg.value.tampil_identitas)));
const showMain = computed(() => ['rapor', 'nilai', 'rekap', 'lampiran'].includes(props.mode));

const activeSections = computed(() => {
  if (props.mode === 'nilai') return ['nilai'];
  if (props.mode === 'rekap') return ['nilai', 'absen'];
  if (props.mode === 'lampiran') return ['kokurikuler', 'p5ra', 'ekstra', 'prestasi'];
  return cfg.value.urutan_seksi || ['sikap', 'nilai', 'kokurikuler', 'p5ra', 'ekstra', 'prestasi', 'absen', 'catatan'];
});

const logoKiri = computed(() =>
  payload.value?.lembaga?.logo_kiri ? assetUrl(payload.value.lembaga.logo_kiri) : ''
);
const logoKanan = computed(() => {
  const l = payload.value?.lembaga;
  if (!l) return '';
  return l.logo_kanan ? assetUrl(l.logo_kanan) : (l.logo ? assetUrl(l.logo) : '');
});

const wilayahKop = computed(() => {
  const l = payload.value?.lembaga || {};
  const parts = [];
  if (l.kecamatan) parts.push('Kecamatan ' + l.kecamatan);
  if (l.kabupaten) parts.push(l.kabupaten);
  const joined = parts.join(', ');
  return l.provinsi ? (joined ? `${joined} - ${l.provinsi}` : l.provinsi) : joined;
});
const alamatKop = computed(() => {
  const l = payload.value?.lembaga || {};
  return [l.alamat, wilayahKop.value].filter(Boolean).join(' • ');
});

const sheetStyle = computed(() => {
  const c = cfg.value;
  const w = c.orientasi === 'landscape' ? (c.kertas === 'F4' ? '330mm' : '297mm') : (c.kertas === 'F4' ? '215mm' : '210mm');
  return {
    width: w,
    padding: `${c.margin_top || 12}mm ${c.margin_right || 15}mm ${c.margin_bottom || 12}mm ${c.margin_left || 15}mm`,
    fontSize: `${c.font_size || 11}px`,
    lineHeight: c.line_height || 1.35,
  };
});

const colSpanNilai = computed(() => {
  let n = 3; // No + Mapel (colspan 2) + Nilai Akhir
  if (isK13.value) {
    if (Number(cfg.value.tampil_kkm)) n++;
    if (Number(cfg.value.tampil_predikat)) n += 2;
    n++; // Keterampilan
  }
  if (Number(cfg.value.tampil_deskripsi) && props.mode !== 'rekap') n++;
  return n;
});

/**
 * Susun pengelompokan mapel sesuai jenjang (MI, MTs, dan MA):
 * - MA (jenjang_id == 4 / show_kelompok_header == true):
 *     Header "Kelompok Mata Pelajaran Umum" (PAI A-D, Umum, Mulok) & "Kelompok Mata Pelajaran Pilihan" (Kelompok C)
 * - MI & MTs (show_kelompok_header == false):
 *     Daftar nomor berurutan langsung tanpa baris header Kelompok Umum/Pilihan (sub-grup PAI A-D & Muatan Lokal)
 */
function buildMapelGroups(list) {
  const showHeader = Boolean(payload.value?.jenjang_meta?.show_kelompok_header ?? true);
  const umum = [];
  const paiItems = [];
  const mulokItems = [];
  const pilihan = [];

  for (const m of list || []) {
    const sub = (m.sub_kelompok || '').toLowerCase();
    const kel = (m.kelompok || 'A').toUpperCase();
    if (sub.includes('agama') || ['QH', 'AA', 'FQH', 'SKI'].includes((m.kode || '').toUpperCase())) {
      paiItems.push(m);
    } else if (kel === 'MULOK' || sub.includes('lokal')) {
      mulokItems.push(m);
    } else if (showHeader && (kel === 'C' || sub.includes('peminatan') || sub.includes('pilihan'))) {
      pilihan.push(m);
    } else {
      umum.push(m);
    }
  }

  const groups = [];
  const umumEntries = [];
  let no = 1;
  if (paiItems.length) {
    umumEntries.push({ key: 'pai', isSubGroup: true, no: no++, title: 'Pendidikan Agama Islam', items: paiItems });
  }
  for (const u of umum) {
    umumEntries.push({ key: 'u-' + u.ajar_id, isSubGroup: false, no: no++, item: u });
  }
  if (mulokItems.length) {
    umumEntries.push({ key: 'mulok', isSubGroup: true, no: no++, title: 'Muatan Lokal', items: mulokItems });
  }
  if (umumEntries.length) {
    groups.push({ title: showHeader ? 'Kelompok Mata Pelajaran Umum' : '', entries: umumEntries });
  }
  if (showHeader && pilihan.length) {
    let pNo = 1;
    groups.push({
      title: 'Kelompok Mata Pelajaran Pilihan',
      entries: pilihan.map((p) => ({ key: 'p-' + p.ajar_id, isSubGroup: false, no: pNo++, item: p })),
    });
  }
  return groups;
}

/**
 * Generator pola QR Verifikasi deterministik (100% offline SVG, persis Image 13).
 */
function buildQrCells(item) {
  const seedStr = `${payload.value?.lembaga?.npsn || 'MA'}|${item.siswa.nisn || item.siswa.nis_lokal}|${payload.value?.kelas?.nama}|${payload.value?.semester?.tahun_ajaran_nama}|${payload.value?.semester?.nama}`;
  let h = 2166136261;
  for (let i = 0; i < seedStr.length; i++) {
    h ^= seedStr.charCodeAt(i);
    h = Math.imul(h, 16777619);
  }
  const cells = [];
  const isFinder = (x, y, ox, oy) => {
    const dx = x - ox, dy = y - oy;
    if (dx < 0 || dx > 6 || dy < 0 || dy > 6) return false;
    return dx === 0 || dx === 6 || dy === 0 || dy === 6 || (dx >= 2 && dx <= 4 && dy >= 2 && dy <= 4);
  };
  for (let y = 0; y < qrSize; y++) {
    for (let x = 0; x < qrSize; x++) {
      const inTL = x < 8 && y < 8;
      const inTR = x >= qrSize - 8 && y < 8;
      const inBL = x < 8 && y >= qrSize - 8;
      const inCenter = x >= 9 && x <= 15 && y >= 9 && y <= 15;
      if (inCenter) continue;
      if (inTL) { if (isFinder(x, y, 0, 0)) cells.push({ x, y }); continue; }
      if (inTR) { if (isFinder(x, y, qrSize - 7, 0)) cells.push({ x, y }); continue; }
      if (inBL) { if (isFinder(x, y, 0, qrSize - 7)) cells.push({ x, y }); continue; }
      h = Math.imul(h ^ (x * 31 + y * 17), 2246822519) >>> 0;
      if ((h & 1) === 1) cells.push({ x, y });
    }
  }
  return cells;
}

function formatTanggal(iso) {
  if (!iso) return new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
  const d = new Date(iso + 'T00:00:00');
  return Number.isNaN(d.getTime()) ? iso : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}

function injectPageRule() {
  const c = cfg.value;
  const size = props.mode === 'legger'
    ? 'A4 landscape'
    : (c.kertas === 'F4' ? (c.orientasi === 'landscape' ? '330mm 215mm' : '215mm 330mm') : `${c.kertas || 'A4'} ${c.orientasi || 'portrait'}`);
  styleEl = document.createElement('style');
  styleEl.textContent = `@media print { @page { size: ${size}; margin: 0; } }`;
  document.head.appendChild(styleEl);
}

function doPrint() {
  window.print();
}

onMounted(async () => {
  const qs = `kelas_id=${props.kelasId}` + (props.siswaId ? `&siswa_id=${props.siswaId}` : '');
  const reqs = [apiGet('/api/cetak/rapor?' + qs)];
  if (props.mode === 'legger') reqs.push(apiGet(`/api/cetak/legger?kelas_id=${props.kelasId}`));
  const [raporRes, legRes] = await Promise.all(reqs);
  payload.value = raporRes.data;
  if (legRes) {
    leggerData.mapels = legRes.data.mapels || [];
    leggerData.rows = legRes.data.rows || [];
  }
  injectPageRule();
});

onUnmounted(() => {
  if (styleEl) styleEl.remove();
});
</script>
