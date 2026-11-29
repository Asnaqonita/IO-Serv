<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN FORMULIR PENGAJUAN OUTBOUND (process/outbound-submit.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pengiriman (`action="process/outbound-submit.php"`)
 * dari formulir `#f-outbound` pada halaman `outbound-user.php`.
 *
 * DATA YANG DITERIMA FILE INI DARI FORM OUTBOUND:
 * - Bagian 01 (Data Mahasiswa):
 *   `nama_lengkap`, `nim`, `tempat_lahir`, `tanggal_lahir`, `jurusan`, `prodi`,
 *   `semester`, `tahun_akademik`, `no_hp`, `email`.
 * - Bagian 02 (Data Program):
 *   `jenis_layanan`, `nama_program`, `universitas_tujuan`, `negara_tujuan`,
 *   `tgl_mulai`, `tgl_selesai`.
 * - Bagian 03 (File Upload - `$_FILES`):
 *   `file_transkrip`, `file_pengantar_jurusan`, `file_loa_undangan`, `file_ktm_ktp`.
 * ============================================================================
 */
