<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN TIKET PERTANYAAN FAQ / HELPDESK (process/ticket-submit.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pengiriman (`action="process/ticket-submit.php"`)
 * dari formulir Kirim Tiket Bantuan (`#tktForm`) yang ada di halaman Beranda
 * (`index.php`) dan halaman FAQ (`faq-user.php`).
 * Saat ini pembuatan nomor tiket (`TKT-2026-XXXX`) dan tampilan konfirmasi
 * `#tkDone` ditangani langsung secara interaktif oleh JavaScript di `assets/script.js`,
 * sedangkan file ini disiapkan apabila tim ingin menyimpan riwayat tiket ke database.
 * ============================================================================
 */

