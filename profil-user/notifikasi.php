<?php
/**
 * ============================================================================
 * SUB-PANEL 03: PUSAT NOTIFIKASI PENGGUNA (profil-user/notifikasi.php)
 * ============================================================================
 * Halo Tim! File ini menampilkan tab "03 Pusat Notifikasi" di halaman Portal Akun.
 *
 * ALUR KERJA FILE INI:
 * 1. Jika file ini dibuka langsung via URL `profil-user/notifikasi.php`, otomatis
 *    dimuat melalui `profil-user/index.php` (`$_GET['tab'] = 'notifikasi'`) agar
 *    tampilan header, CSS, dan sidebar tetap utuh.
 * 2. Menampilkan daftar pemberitahuan terbaru terkait progres verifikasi berkas
 *    sesuai role pengguna yang sedang login (`mahasiswa`, `sivitas`, atau `eksternal`),
 *    lengkap dengan titik kuning penanda pesan belum dibaca (`.unread`) dan tombol
 *    "Tandai Semua Dibaca".
 * ============================================================================
 */
if (empty($diDalamIndeksProfil)) {
    $_GET['tab'] = 'notifikasi';
    require __DIR__ . '/index.php';
    return;
}

$profilPengguna   = (!empty($_SESSION['user']) && is_array($_SESSION['user'])) ? $_SESSION['user'] : [];
$daftarNotifikasi = $daftarNotifikasi ?? [];
$peranKartuProfil = $peranKartuProfil ?? 'mahasiswa';
?>
      <div>
        <section id="pane-notifikasi" class="profile-pane">
          <div class="shell">
            <div class="sec">
              <span class="num">03</span>
              <h3>Pemberitahuan Sistem &amp; Progres Berkas</h3>
              <i class="dash"></i>
            </div>

            <div class="profile-notif-toolbar">
              <span class="profile-notif-lead">Menampilkan notifikasi terbaru terkait verifikasi berkas:</span>
              <button type="button" class="btn ghost btn-xs" onclick="toast('Semua notifikasi telah ditandai sudah dibaca.')">Tandai Semua Dibaca</button>
            </div>

            <?php if (!empty($daftarNotifikasi)): ?>
              <?php foreach ($daftarNotifikasi as $itemNotifikasi): ?>
                <div class="profile-notif-item <?= !empty($itemNotifikasi['unread']) ? 'unread' : '' ?>">
                  <?php if (!empty($itemNotifikasi['unread'])): ?>
                    <span class="profile-notif-dot"></span>
                  <?php else: ?>
                    <div class="profile-notif-spacer"></div>
                  <?php endif; ?>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title"><?= htmlspecialchars((string)($itemNotifikasi['judul'] ?? ''), ENT_QUOTES, 'UTF-8') ?></b>
                      <span class="profile-notif-time"><?= htmlspecialchars((string)($itemNotifikasi['tgl_kirim'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="profile-notif-msg"><?= htmlspecialchars((string)($itemNotifikasi['pesan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                  </div>
                </div>
              <?php endforeach; ?>

            <?php elseif ($peranKartuProfil === 'mahasiswa'): ?>
              <div id="notif-items-mahasiswa" class="role-notif-group">
                <div class="profile-notif-item unread">
                  <span class="profile-notif-dot"></span>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title">Verifikasi Berkas Outbound Sedang Berjalan</b>
                      <span class="profile-notif-time">Hari ini, 10:45 WIB</span>
                    </div>
                    <p class="profile-notif-msg">Dokumen permohonan rekomendasi paspor &amp; visa Anda telah diterima dan saat ini sedang dalam proses review oleh validator KUI.</p>
                  </div>
                </div>

                <div class="profile-notif-item unread">
                  <span class="profile-notif-dot"></span>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title">Surat Rekomendasi Jurusan Divalidasi</b>
                      <span class="profile-notif-time">Kemarin, 14:20 WIB</span>
                    </div>
                    <p class="profile-notif-msg">Surat persetujuan jurusan dan tanda tangan kaprodi telah diverifikasi keabsahannya untuk program mobilitas mahasiswa.</p>
                  </div>
                </div>

                <div class="profile-notif-item">
                  <div class="profile-notif-spacer"></div>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title">Pengingat Kelengkapan Berkas Outbound</b>
                      <span class="profile-notif-time">3 Hari yang lalu</span>
                    </div>
                    <p class="profile-notif-msg">Pastikan seluruh file persyaratan (transkrip, paspor, surat izin ortu) diunggah dalam format PDF yang jelas dan berukuran maksimal 5 MB.</p>
                  </div>
                </div>
              </div>

            <?php elseif ($peranKartuProfil === 'sivitas'): ?>
              <div id="notif-items-civitas" class="role-notif-group">
                <div class="profile-notif-item unread">
                  <span class="profile-notif-dot"></span>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title">Surat Persetujuan (SP) Setneg Telah Terbit</b>
                      <span class="profile-notif-time">Hari ini, 09:15 WIB</span>
                    </div>
                    <p class="profile-notif-msg">Surat persetujuan izin perjalanan dinas luar negeri dari Kemensetneg telah selesai diproses. Silakan unduh dokumen PDF pada menu Riwayat PDLN.</p>
                  </div>
                </div>

                <div class="profile-notif-item unread">
                  <span class="profile-notif-dot"></span>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title">Validasi Dokumen TOR &amp; Undangan Resmi Selesai</b>
                      <span class="profile-notif-time">2 Hari yang lalu</span>
                    </div>
                    <p class="profile-notif-msg">Berkas TOR dan surat undangan seminar IEEE telah disetujui pimpinan dan diteruskan ke Biro Kerja Sama Kemendikbudristek.</p>
                  </div>
                </div>
              </div>

            <?php else: ?>
              <div id="notif-items-eksternal" class="role-notif-group">
                <div class="profile-notif-item unread">
                  <span class="profile-notif-dot"></span>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title">Letter of Acceptance (LoA) Under Review</b>
                      <span class="profile-notif-time">Today, 11:30 WIB</span>
                    </div>
                    <p class="profile-notif-msg">Your inbound research visit request has been approved by the department. Formal Letter of Acceptance is currently being signed by the Director.</p>
                  </div>
                </div>

                <div class="profile-notif-item unread">
                  <span class="profile-notif-dot"></span>
                  <div class="profile-notif-body">
                    <div class="profile-notif-head">
                      <b class="profile-notif-title">Passport Verification Completed</b>
                      <span class="profile-notif-time">Yesterday, 16:00 WIB</span>
                    </div>
                    <p class="profile-notif-msg">Passport scan document has met all validity standards for foreign student visa clearance in Indonesia.</p>
                  </div>
                </div>
              </div>
            <?php endif; ?>

          </div>
        </section>
      </div>
