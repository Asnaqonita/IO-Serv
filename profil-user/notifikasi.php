<?php
/**
 * ============================================================================
 * SUB-PANEL 03: PUSAT NOTIFIKASI PENGGUNA (profil-user/notifikasi.php)
 * ============================================================================
 * Menampilkan seluruh notifikasi dan pengumuman broadcast riil yang dikirim
 * oleh Admin KUI dari tabel `notifikasi` di PostgreSQL untuk user yang sedang
 * login (tanpa data dummy).
 * ============================================================================
 */
if (empty($diDalamIndeksProfil)) {
    $_GET['tab'] = 'notifikasi';
    require __DIR__ . '/index.php';
    return;
}

$daftarNotifikasi      = $daftarNotifikasi ?? [];
$jumlahNotifBelumDibaca = (int)($jumlahNotifBelumDibaca ?? 0);
?>
<section id="pane-notifikasi" class="profile-pane">
  <div class="shell">
    <div class="sec">
      <span class="num">03</span>
      <h3>Pusat Notifikasi &amp; Pengumuman KUI</h3>
      <i class="dash"></i>
    </div>

    <div class="profile-notif-toolbar">
      <span class="profile-notif-lead">
        <?php if (!empty($daftarNotifikasi)): ?>
          Menampilkan <?= count($daftarNotifikasi) ?> notifikasi (<?= $jumlahNotifBelumDibaca ?> belum dibaca):
        <?php else: ?>
          Notifikasi &amp; pengumuman resmi dari Admin KUI akan tampil di sini.
        <?php endif; ?>
      </span>
      <?php if ($jumlahNotifBelumDibaca > 0): ?>
        <form action="index.php?tab=notifikasi" method="POST" style="display:inline">
          <input type="hidden" name="action_type" value="mark_notif_read">
          <button type="submit" class="btn ghost btn-xs">Tandai Semua Dibaca</button>
        </form>
      <?php endif; ?>
    </div>

    <?php if (!empty($daftarNotifikasi)): ?>
      <?php foreach ($daftarNotifikasi as $itemNotifikasi):
        $belumDibaca = !empty($itemNotifikasi['unread']);
      ?>
        <div class="profile-notif-item <?= $belumDibaca ? 'unread' : '' ?>">
          <?php if ($belumDibaca): ?>
            <span class="profile-notif-dot"></span>
          <?php else: ?>
            <div class="profile-notif-spacer"></div>
          <?php endif; ?>
          <div class="profile-notif-body">
            <div class="profile-notif-head">
              <b class="profile-notif-title"><?= htmlspecialchars((string)($itemNotifikasi['judul'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></b>
              <span class="profile-notif-time"><?= htmlspecialchars((string)($itemNotifikasi['tgl_kirim'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p class="profile-notif-msg"><?= htmlspecialchars((string)($itemNotifikasi['pesan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="profile-empty-state">
        <p>Belum ada notifikasi atau pengumuman dari Admin KUI untuk akun Anda.</p>
      </div>
    <?php endif; ?>

  </div>
</section>
