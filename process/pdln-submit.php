<?php
/**
 * ============================================================================
 * PROSES PENGIRIMAN FORMULIR PENGAJUAN PDLN (process/pdln-submit.php)
 * ============================================================================
 * Halo Tim! File ini adalah target pengiriman (`action="process/pdln-submit.php"`)
 * dari formulir `#f-pdln` pada halaman `pdln-user.php` (Sub-menu Input Pengajuan).
 *
 * DATA YANG DITERIMA FILE INI DARI FORM PDLN:
 * 1. Bagian 01 (Identitas Pemohon):
 *    `kategori_pemohon` ('mahasiswa' atau 'sivitas'), beserta biodata pemohon
 *    (`nama_lengkap`, `nim`/`nip`, `nidn`, `jurusan`/`unit_kerja`, `prodi`/`jabatan`,
 *    `pangkat_golongan`, `no_paspor`, `no_hp`, `email`/`email_pnj`).
 * 2. Bagian 02 (Detail Kegiatan Luar Negeri):
 *    `nama_kegiatan`, `jenis_kegiatan`, `negara_tujuan`, `institusi_tujuan`,
 *    `tgl_berangkat`, `tgl_pulang`, `sumber_dana`.
 * 3. Bagian 03 (Upload 12 Dokumen PDLN - `$_FILES`):
 *    `file_tor`, `file_memo`, `file_surat_tugas`, `file_undangan`, `file_jadwal`,
 *    `file_setneg`, `file_relevansi`, `file_pembiayaan`, `file_mou`, `file_brosur`,
 *    `file_bukti_reg`, `file_clearance`.
 * 4. Bagian 04 (Array Data Peserta Kegiatan - bisa 1 s/d 10 peserta):
 *    `nama_peserta[]`, `nip[]`, `nik[]`, `no_paspor_peserta[]`, `kategori_jabatan[]`,
 *    `jabatan[]`, `email[]`, `no_telp[]`, serta file `ktp[]` dan `paspor[]`.
 * ============================================================================
 */
