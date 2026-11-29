<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN FORMULIR PENGAJUAN INBOUND (process/inbound-submit.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pengiriman (`action="process/inbound-submit.php"`)
 * dari formulir `#f-inbound` pada halaman `inbound-user.php`.
 *
 * DATA YANG DITERIMA FILE INI DARI FORM INBOUND:
 * - Bagian A (Data Pribadi Pemohon):
 *   `full_name`, `country_origin`, `no_paspor`, `passport_expiry`, `gender`,
 *   `birth_date`, `email`, `phone_number`.
 * - Bagian B (Latar Belakang Akademik):
 *   `home_institution`, `prodi`, `department`, `academic_level`.
 * - Bagian C (Pilihan Program di PNJ):
 *   `jenis_kegiatan`, `unit_host_pnj`, `nama_program` (periode studi).
 * - Bagian D (File Upload - `$_FILES`):
 *   `file_scan_paspor`, `file_proposal_tor`, `file_cv`, `file_surat_instansi`.
 * ============================================================================
 */
