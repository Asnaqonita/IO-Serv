<?php
/**
 * ============================================================================
 * HALAMAN KELOLA PENGAJUAN PDLN — ADMIN KUI (page-admin/pdln.php)
 * ============================================================================
 * Halo Tim! File ini menampilkan tabel daftar pengajuan Perjalanan Dinas Luar
 * Negeri (PDLN) dari Dosen, Tenaga Kependidikan, maupun Mahasiswa PNJ.
 *
 * ALUR KERJA FILE INI:
 * 1. Menampilkan Nama & NIP/NIM pemohon, Unit Kerja/Jurusan, Nama Kegiatan PDLN,
 *    Negara Tujuan, dan Status Pengajuan (misalnya Proses TTD atau SP Setneg Terbit).
 * 2. Tombol "Periksa" / "Detail" di kolom kanan memanggil `openCheckModal(...)`
 *    untuk memeriksa lampiran dokumen syarat Setneg dan memperbarui tahapan proses.
 * ============================================================================
 */
$daftarPdln = $daftarPdln ?? [];
include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-pdln">
  <div class="wrap admin-pdln-wide">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>PDLN</b></div>
    <div class="fhead">
      <div>
        <h2 class="ftitle">Data<em>PDLN</em></h2>
        <p class="fsub">Pengajuan Perjalanan Dinas Luar Negeri dosen &amp; tendik untuk seminar, studi banding, dan riset.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button type="button" class="btn main" style="padding:8px 16px;font-size:11.5px">Semua (2)</button>
        <button type="button" class="btn ghost" style="padding:8px 16px;font-size:11.5px">Seminar</button>
        <button type="button" class="btn ghost" style="padding:8px 16px;font-size:11.5px">Riset &amp; Workshop</button>
      </div>
    </div>

    <div class="tbox">
      <div style="display:flex;align-items:center;justify-content:space-between;padding:18px 22px;border-bottom:1px dashed var(--t300)">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="sec" style="margin:0"><span class="num">03</span></div>
          <h3 style="font:700 19px var(--serif);color:var(--t900)">Daftar Pengajuan &amp; Laporan PDLN</h3>
        </div>
        <span style="font-size:12.5px;color:var(--muted)"><?= (int)$jumlahSeluruhPdln ?> data ditampilkan</span>
      </div>
      <div class="twrap">
        <table class="ptbl">
          <thead>
            <tr>
              <th>Nama Dosen / Tendik &amp; NIP</th>
              <th>Unit Kerja</th>
              <th>Kegiatan PDLN</th>
              <th>Negara Tujuan</th>
              <th>Paspor / Exit Permit</th>
              <th>Status</th>
              <th style="text-align:right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($daftarPdln)): ?>
<<<<<<< Updated upstream
              <?php foreach ($daftarPdln as $row): ?>
                <tr>
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($row['nama_lengkap'] ?? '-') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px">NIP: <?= htmlspecialchars($row['nip'] ?? $row['nim'] ?? '-') ?></small>
                  </td>
                  <td><?= htmlspecialchars($row['unit_kerja'] ?? $row['jurusan'] ?? '-') ?></td>
                  <td><b><?= htmlspecialchars($row['nama_kegiatan'] ?? '-') ?></b></td>
                  <td><?= htmlspecialchars($row['negara_tujuan'] ?? '-') ?></td>
                  <td><span class="st g-proses"><?= htmlspecialchars($row['status_pdln'] ?? 'Proses TTD') ?></span></td>
                  <td style="text-align:right">
                    <button type="button" onclick="openCheckModal('<?= htmlspecialchars($row['nama_lengkap'] ?? '', ENT_QUOTES) ?>', 'Sivitas PNJ (NIP: <?= htmlspecialchars($row['nip'] ?? $row['nim'] ?? '', ENT_QUOTES) ?>)', 'PDLN', '<?= htmlspecialchars($row['nama_kegiatan'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($row['negara_tujuan'] ?? '', ENT_QUOTES) ?>')" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</button>
=======
              <?php foreach ($daftarPdln as $barisPdln): ?>
                <?php
                $adalahBarisMahasiswa = ($barisPdln['kategori_asli'] ?? '') === 'mahasiswa';
                $labelIdentitas       = $adalahBarisMahasiswa ? 'NIM' : 'NIP';
                $nilaiIdentitas       = $barisPdln['nip_nim'] ?? ($barisPdln['nip'] ?? $barisPdln['nim'] ?? '-');
                $labelPeranPemohon    = $adalahBarisMahasiswa
                    ? 'Mahasiswa PNJ (NIM: ' . $nilaiIdentitas . ')'
                    : 'Sivitas PNJ (NIP: ' . $nilaiIdentitas . ')';
                $kelasWarnaStatus     = 'g-' . ($barisPdln['status_group'] ?? 'proses');
                $sudahSelesai         = ($barisPdln['status_group'] ?? '') === 'disetujui';
                $wajibPasporBaris     = (strcasecmp(trim((string)($barisPdln['wajib_paspor'] ?? 'Tidak')), 'Ya') === 0) ? 'Ya' : 'Tidak';
                $sudahAjukanPaspor    = !empty($barisPdln['has_paspor_dinas']);
                $jenisProsesPaspor    = (string)($barisPdln['paspor_jenis_proses'] ?? '');
                $statusProsesPaspor   = (string)($barisPdln['paspor_status'] ?? 'Menunggu Fisik di KUI');
                $fileSyaratPaspor     = (string)($barisPdln['paspor_file_syarat'] ?? '');
                ?>
                <tr class="pdln-adm-row" data-kat="<?= htmlspecialchars($barisPdln['filter_kat'] ?? 'lainnya', ENT_QUOTES, 'UTF-8') ?>">
                  <td>
                    <b style="color:var(--t900)"><?= htmlspecialchars($barisPdln['nama_lengkap'] ?? '-', ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12.5px"><?= $labelIdentitas ?>: <?= htmlspecialchars((string)$nilaiIdentitas, ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><?= htmlspecialchars($barisPdln['unit_kerja'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <b><?= htmlspecialchars($barisPdln['nama_kegiatan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></b>
                    <small style="display:block;color:var(--muted);font-size:12px"><?= htmlspecialchars(($barisPdln['kode_pdln'] ?? '') . (!empty($barisPdln['jenis_kegiatan']) ? ' · ' . $barisPdln['jenis_kegiatan'] : ''), ENT_QUOTES, 'UTF-8') ?></small>
                  </td>
                  <td><?= htmlspecialchars($barisPdln['negara_tujuan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <span style="display:inline-block;padding:2px 8px;font-size:11.5px;font-weight:700;border:1px solid <?= $wajibPasporBaris === 'Ya' ? '#C48400' : 'var(--t200)' ?>;background:<?= $wajibPasporBaris === 'Ya' ? '#FFFBEB' : 'var(--t50)' ?>;color:<?= $wajibPasporBaris === 'Ya' ? '#854D0E' : 'var(--muted)' ?>">
                      Wajib: <?= $wajibPasporBaris ?>
                    </span>
                    <?php if ($sudahAjukanPaspor): ?>
                      <div style="margin-top:6px">
                        <span class="st g-proses" style="font-size:11px;padding:3px 8px">
                          <?= htmlspecialchars(($jenisProsesPaspor !== '' ? $jenisProsesPaspor : 'Exit Permit') . ' — ' . $statusProsesPaspor, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if ($fileSyaratPaspor !== ''): ?>
                          <?php
                          $labelBerkasPaspor = [
                              'scan_paspor_dinas' => 'Scan Paspor Dinas',
                              'sp_setneg'         => 'SP Setneg',
                              'ktp'               => 'Scan KTP',
                              'sk_surat_tugas'    => 'SK / Surat Tugas',
                              'pas_foto'          => 'Pas Foto',
                              'dokumen_pendukung' => 'Dokumen Pendukung',
                          ];
                          $berkasDecoded = json_decode($fileSyaratPaspor, true);
                          ?>
                          <div style="margin-top:4px;display:flex;flex-direction:column;gap:2px">
                            <?php if (is_array($berkasDecoded) && !empty($berkasDecoded)): ?>
                              <?php foreach ($berkasDecoded as $kunciB => $jalurB): ?>
                                <?php if (is_string($jalurB) && $jalurB !== ''): ?>
                                  <a href="../<?= htmlspecialchars(ltrim($jalurB, '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="font-size:12px;font-weight:600;color:var(--t700);text-decoration:underline">
                                    <?= htmlspecialchars($labelBerkasPaspor[$kunciB] ?? ucwords(str_replace('_', ' ', (string)$kunciB)), ENT_QUOTES, 'UTF-8') ?>
                                  </a>
                                <?php endif; ?>
                              <?php endforeach; ?>
                            <?php else: ?>
                              <a href="../<?= htmlspecialchars(ltrim($fileSyaratPaspor, '/'), ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" style="font-size:12px;font-weight:600;color:var(--t700);text-decoration:underline">
                                Lihat / Unduh Berkas
                              </a>
                            <?php endif; ?>
                          </div>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td>
                    <span class="st <?= htmlspecialchars($kelasWarnaStatus, ENT_QUOTES, 'UTF-8') ?>">
                      <?= htmlspecialchars(($barisPdln['status_label'] ?? 'Baru Diajukan') . ($sudahSelesai ? ' ✓' : ' (' . (int)($barisPdln['prog'] ?? 0) . '%)'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td style="text-align:right;white-space:nowrap">
                    <a href="pdln-detail.php?id=<?= (int)$barisPdln['id_pdln'] ?>" class="btn <?= $sudahSelesai ? 'ghost' : 'main' ?>" style="padding:6px 14px;font-size:11.5px"><?= $sudahSelesai ? 'Detail' : 'Periksa' ?></a>
>>>>>>> Stashed changes
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
<<<<<<< Updated upstream
                <td>
                  <b style="color:var(--t900)">Dr. Ir. Hendra Wijaya</b>
                  <small style="display:block;color:var(--muted);font-size:12.5px">NIP: 197804122005011002</small>
                </td>
                <td>Jurusan Teknik Elektro</td>
                <td><b>Seminar Internasional IEEE</b></td>
                <td>Jerman</td>
                <td><span class="st g-proses">Proses TTD</span></td>
                <td style="text-align:right">
                  <button type="button" onclick="openCheckModal('Dr. Ir. Hendra Wijaya', 'Sivitas Dosen (NIP: 19780412...)', 'PDLN', 'Seminar Internasional IEEE', 'Jerman')" class="btn main" style="padding:6px 14px;font-size:11.5px">Periksa</button>
                </td>
              </tr>
              <tr>
                <td>
                  <b style="color:var(--t900)">Dr. Nurul Hidayati, M.T.</b>
                  <small style="display:block;color:var(--muted);font-size:12.5px">NIP: 198209152008122001</small>
                </td>
                <td>Jurusan Teknik Mesin</td>
                <td><b>Workshop Green Hydrogen Technology</b></td>
                <td>Jepang</td>
                <td><span class="st g-disetujui">SP Setneg Terbit ✓</span></td>
                <td style="text-align:right">
                  <button type="button" onclick="openCheckModal('Dr. Nurul Hidayati, M.T.', 'Sivitas Dosen', 'PDLN', 'Workshop Green Hydrogen', 'Jepang')" class="btn ghost" style="padding:6px 14px;font-size:11.5px">Detail</button>
                </td>
=======
                <td colspan="7" style="text-align:center;padding:28px;color:var(--muted)">Belum ada pengajuan PDLN yang tercatat di database.</td>
>>>>>>> Stashed changes
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php
include '../includes/admin-footer.php';
?>
