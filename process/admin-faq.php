<?php
/**
 * ============================================================================
 * PROSES TAMBAH / HAPUS FAQ OLEH ADMIN (process/admin-faq.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pemrosesan (`action="../process/admin-faq.php"`)
 * dari formulir "Tambah FAQ Baru" pada halaman `page-admin/faq.php`.
 *
 * ALUR YANG DISIAPKAN DI FILE INI:
 * 1. Menangkap input `kategori` (Outbound/Inbound/PDLN/Umum), `pertanyaan`,
 *    dan `jawaban` yang dikirim oleh Admin KUI.
 * 2. Menyimpan pertanyaan & jawaban baru ke tabel FAQ di database (atau
 *    menghapus item FAQ berdasarkan ID) lalu mengembalikan Admin ke `page-admin/faq.php`.
 * ============================================================================
 */
