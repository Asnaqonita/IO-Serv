<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN LAPORAN KEGIATAN PDLN (process/pdln-laporan.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pengiriman (`action="process/pdln-laporan.php"`)
 * dari formulir `#f-laporan` pada halaman `pdln-user.php` (Sub-menu Laporan Kegiatan).
 *
 * DATA YANG DITERIMA FILE INI DARI FORM LAPORAN PDLN:
 * - Bagian 01 (Data Laporan):
 *   `id_pdln` (pengajuan PDLN terkait yang sudah disetujui), `email`,
 *   `tgl_berangkat`, `tgl_pulang`, `ringkasan_hasil`, `tindak_lanjut`.
 * - Bagian 02 (Upload Dokumen Laporan - `$_FILES`):
 *   `file_laporan_akhir`, `dokumentasi_kegiatan`, `file_sp_setneg_user` (opsional).
 * ============================================================================
 */
