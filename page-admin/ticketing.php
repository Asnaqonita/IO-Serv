<?php
/**
 * ============================================================================
 * HALAMAN TIKET PERTANYAAN PENGGUNA — ADMIN KUI (page-admin/ticketing.php)
 * ============================================================================
 * Menampilkan daftar pertanyaan yang dikirim pengguna melalui formulir bantuan
 * pada halaman FAQ (`faq-user.php` dan `index.php`).
 *
 * Saat Admin mengklik tombol "Kirim Jawaban", browser langsung membuka aplikasi
 * email (`mailto:`) menuju alamat email penanya dengan subjek dan kutipan
 * pertanyaan yang sudah terisi otomatis, sekaligus menandai status tiket
 * menjadi "Sudah Dibalas" di database PostgreSQL.
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

if (!function_exists('ensureTiketBantuanSchema')) {
    function ensureTiketBantuanSchema(PDO $koneksiDatabase): void
    {
        $koneksiDatabase->exec(
            "CREATE TABLE IF NOT EXISTS public.tiket_bantuan (
                id_tiket SERIAL PRIMARY KEY,
                kode_tiket VARCHAR(30) NOT NULL UNIQUE,
                id_user INTEGER REFERENCES public.users(id_user) ON DELETE SET NULL,
                nama_lengkap VARCHAR(100) NOT NULL,
                email VARCHAR(100) NOT NULL,
                subjek VARCHAR(80) NOT NULL,
                pesan TEXT NOT NULL,
                status_tiket VARCHAR(30) NOT NULL DEFAULT 'Belum Dibalas',
                tgl_kirim TIMESTAMP WITHOUT TIME ZONE DEFAULT CURRENT_TIMESTAMP,
                tgl_dibalas TIMESTAMP WITHOUT TIME ZONE
            )"
        );
    }
}

$daftarTiketBantuan = [];
$jumlahSemuaTiket   = 0;
$jumlahBelumDibalas = 0;
$jumlahSudahDibalas = 0;

try {
    ensureTiketBantuanSchema($koneksiDatabase);

    $pernyataanDaftarTiket = $koneksiDatabase->query(
        "SELECT id_tiket,
                kode_tiket,
                nama_lengkap,
                email,
                subjek,
                pesan,
                status_tiket,
                tgl_kirim,
                tgl_dibalas
         FROM tiket_bantuan
         ORDER BY
            CASE WHEN status_tiket = 'Belum Dibalas' THEN 0 ELSE 1 END ASC,
            tgl_kirim DESC,
            id_tiket DESC"
    );
    $daftarTiketBantuan = $pernyataanDaftarTiket->fetchAll(PDO::FETCH_ASSOC);

    foreach ($daftarTiketBantuan as $barisHitung) {
        $jumlahSemuaTiket++;
        if (($barisHitung['status_tiket'] ?? '') === 'Sudah Dibalas') {
            $jumlahSudahDibalas++;
        } else {
            $jumlahBelumDibalas++;
        }
    }
} catch (Throwable $abaikanKesalahan) {
}

include '../includes/admin-header.php';
include '../includes/admin-sidebar.php';
?>
<section class="page active" id="tab-ticketing">
  <div class="wrap">
    <div class="crumb"><a href="dashboard.php" onclick="switchTab('dashboard'); return false;">Beranda</a> / <b>Ticketing</b></div>

    <div class="fhead">
      <div>
        <h2 class="ftitle">Tiket<em>Pertanyaan</em></h2>
        <p class="fsub">Daftar pertanyaan dari halaman FAQ pengguna untuk dijawab langsung melalui email.</p>
      </div>
      <div class="tkt-filters">
        <button type="button" class="btn main filter-tiket-btn" data-filter="semua" onclick="filterTiket('semua')">
          Semua (<span id="cntTiketSemua"><?= (int)$jumlahSemuaTiket ?></span>)
        </button>
        <button type="button" class="btn ghost filter-tiket-btn" data-filter="belum" onclick="filterTiket('belum')">
          Belum Dibalas (<span id="cntTiketBelum"><?= (int)$jumlahBelumDibalas ?></span>)
        </button>
        <button type="button" class="btn ghost filter-tiket-btn" data-filter="sudah" onclick="filterTiket('sudah')">
          Sudah Dibalas (<span id="cntTiketSudah"><?= (int)$jumlahSudahDibalas ?></span>)
        </button>
      </div>
    </div>

    <div class="tbox">
      <div class="tkt-box-head">
        <div class="sec" style="margin:0">
          <span class="num">01</span>
          <h3>Daftar Pertanyaan Masuk</h3>
        </div>
      </div>

      <div class="twrap">
        <table class="ptbl tkt-table">
          <thead>
            <tr>
              <th>Tiket</th>
              <th>Pengirim</th>
              <th>Topik &amp; Pertanyaan</th>
              <th>Status</th>
              <th style="text-align:right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($daftarTiketBantuan)): ?>
              <?php foreach ($daftarTiketBantuan as $itemTiket):
                $idTiket       = (int)($itemTiket['id_tiket'] ?? 0);
                $kodeTiket     = trim((string)($itemTiket['kode_tiket'] ?? '-'));
                $namaPengirim  = trim((string)($itemTiket['nama_lengkap'] ?? '-'));
                $emailPengirim = trim((string)($itemTiket['email'] ?? ''));
                $topikTiket    = trim((string)($itemTiket['subjek'] ?? 'Umum'));
                $isiPesanTiket = trim((string)($itemTiket['pesan'] ?? ''));
                $statusTiket   = trim((string)($itemTiket['status_tiket'] ?? 'Belum Dibalas'));
                $sudahDibalas  = ($statusTiket === 'Sudah Dibalas');

                $waktuMentah   = (string)($itemTiket['tgl_kirim'] ?? '');
                $teksWaktu     = $waktuMentah !== '' ? date('d M Y, H:i', strtotime($waktuMentah)) : '-';

                $alamatTujuanAman   = str_replace(["\r", "\n", ' '], '', $emailPengirim);
                $subjekBalasanEmail = 'Balasan Tiket KUI PNJ [' . $kodeTiket . '] - ' . $topikTiket;
                $isiAwalBalasanEmail = "Yth. " . $namaPengirim . ",\r\n\r\n"
                    . "Terima kasih telah menghubungi Kantor Urusan Internasional (KUI) Politeknik Negeri Jakarta.\r\n"
                    . "Menanggapi pertanyaan Anda pada tiket " . $kodeTiket . " (" . $topikTiket . "):\r\n"
                    . "\"" . $isiPesanTiket . "\"\r\n\r\n"
                    . "Berikut penjelasan kami:\r\n";

                $tautanBalasEmail = 'mailto:' . $alamatTujuanAman
                    . '?subject=' . rawurlencode($subjekBalasanEmail)
                    . '&body=' . rawurlencode($isiAwalBalasanEmail);
              ?>
                <tr class="tkt-row" data-status="<?= $sudahDibalas ? 'sudah' : 'belum' ?>">
                  <td class="tkt-col-code">
                    <span class="tkt-code"><?= htmlspecialchars($kodeTiket) ?></span>
                    <small class="tkt-meta"><?= htmlspecialchars($teksWaktu) ?></small>
                  </td>
                  <td class="tkt-col-sender">
                    <b class="tkt-sender"><?= htmlspecialchars($namaPengirim) ?></b>
                    <small class="tkt-meta"><?= htmlspecialchars($emailPengirim) ?></small>
                  </td>
                  <td class="tkt-col-question">
                    <span class="tkt-topic"><?= htmlspecialchars($topikTiket) ?></span>
                    <p class="tkt-msg"><?= nl2br(htmlspecialchars($isiPesanTiket)) ?></p>
                  </td>
                  <td class="tkt-col-status">
                    <span class="st <?= $sudahDibalas ? 'g-disetujui' : 'g-proses' ?> status-tiket">
                      <?= $sudahDibalas ? 'Sudah Dibalas' : 'Belum Dibalas' ?>
                    </span>
                  </td>
                  <td class="tkt-col-action">
                    <a
                      href="<?= htmlspecialchars($tautanBalasEmail, ENT_QUOTES, 'UTF-8') ?>"
                      onclick="balasTiketEmail(<?= $idTiket ?>, this)"
                      class="btn <?= $sudahDibalas ? 'ghost' : 'main' ?> tkt-reply-btn"
                    >Kirim Jawaban</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="tkt-empty">
                  Belum ada tiket pertanyaan yang masuk dari halaman FAQ.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php include '../includes/admin-footer.php'; ?>
