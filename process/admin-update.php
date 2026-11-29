<?php
/**
 * ============================================================================
 * PROSES VERIFIKASI BERKAS & UBAH STATUS PENGAJUAN (process/admin-update.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pengiriman (`action="../process/admin-update.php"`)
 * dari Pop-up Modal Pemeriksaan Berkas (`page-admin/modal-check.php`) yang muncul
 * saat Admin mengklik tombol "Periksa" pada tabel Outbound, Inbound, atau PDLN.
 *
 * ALUR YANG DISIAPKAN DI FILE INI:
 * 1. Menangkap pilihan dropdown `status` verifikasi baru (01 Baru Masuk,
 *    02 Sedang Dicek, Minta Perbaikan, 03 Proses TTD, atau 04 Selesai & Siap Diambil).
 * 2. Menangkap file `file_surat_selesai` (PDF surat yang sudah terbit) dan
 *    `catatan_admin` untuk dikirimkan ke notifikasi akun pemohon.
 * ============================================================================
 */
