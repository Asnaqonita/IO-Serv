<?php
/**
 * ============================================================================
 * LAYOUT FOOTER PANEL ADMIN (includes/admin-footer.php)
 * ============================================================================
 * Menutup halaman dashboard administrator, menyiapkan jembatan variabel
 * `window.APP_PREFIX`, dan memuat file JavaScript khusus admin (`assets/admin.js`).
 * ============================================================================
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$awalanJalur       = $awalanJalur ?? '../';
$lokasiFileAdminJs = __DIR__ . '/../assets/admin.js';
$versiFileAdminJs  = file_exists($lokasiFileAdminJs) ? filemtime($lokasiFileAdminJs) : time();
$opsiFormatJson    = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
</main>
<!-- ============ TOAST CONTAINER ============ -->
<div class="toasts" id="toasts"></div>

<!-- ============ FOOTER ============ -->
<footer>
  <span id="admin-footer-text"><b>I/O Service</b> — Kantor Urusan Internasional Politeknik Negeri Jakarta &copy; 2026.</span>
</footer>

<!-- ============ JEMBATAN DATA PHP KE JAVASCRIPT ADMIN ============ -->
<script>
  window.APP_PREFIX = <?= json_encode($awalanJalur, $opsiFormatJson) ?>;
</script>
<script src="<?= $awalanJalur ?>assets/admin.js?v=<?= $versiFileAdminJs ?>"></script>
</body>
</html>
