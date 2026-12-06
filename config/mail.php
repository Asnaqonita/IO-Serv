<?php
/**
 * ============================================================================
 * KONFIGURASI PENGIRIMAN EMAIL SMTP / MAIL (config/mail.php)
 * ============================================================================
 * Halo Tim! File ini menyimpan pengaturan pengiriman email untuk fitur
 * "Kirim ke Email Saya" pada halaman Pratinjau & Edit Surat (`preview-surat.php`).
 *
 * CARA MENGAKTIFKAN PENGIRIMAN EMAIL SMTP GMAIL / KAMPUS DI LOKAL (XAMPP):
 * 1. Ubah `'enabled'` menjadi `true`.
 * 2. Isi `'smtp_user'` dengan alamat email Gmail/kampus Anda.
 * 3. Isi `'smtp_pass'` dengan App Password Gmail (16 karakter, bukan password login biasa).
 *
 * Jika `'smtp_user'` atau `'smtp_pass'` masih kosong di lingkungan lokal XAMPP,
 * sistem TIDAK akan mengalami fatal error/crash, melainkan menangkap statusnya
 * secara ramah dan tetap memperbarui/menyediakan tombol Download PDF & Word (.docx).
 * ============================================================================
 */

return [
    'enabled'    => true,
    'driver'     => 'smtp', // 'smtp' (socket SMTP langsung / PHPMailer) atau 'mail' (fungsi mail() bawaan PHP)
    'smtp_host'  => getenv('IO_SMTP_HOST') ?: 'smtp.gmail.com',
    'smtp_port'  => (int)(getenv('IO_SMTP_PORT') ?: 587),
    'smtp_secure'=> getenv('IO_SMTP_SECURE') ?: 'tls', // 'tls' (587) atau 'ssl' (465)
    'smtp_user'  => getenv('IO_SMTP_USER') ?: '',      // Isi email pengirim SMTP di sini (misal: 'kui.pnj@gmail.com')
    'smtp_pass'  => getenv('IO_SMTP_PASS') ?: '',      // Isi App Password SMTP 16 digit di sini
    'from_email' => getenv('IO_MAIL_FROM') ?: 'kui@pnj.ac.id',
    'from_name'  => 'KUI Politeknik Negeri Jakarta (I/O Service)',
    'reply_to'   => 'humas@pnj.ac.id',
];
