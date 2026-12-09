<?php
/**
 * ============================================================================
 * FILE KONFIGURASI KONEKSI DATABASE POSTGRESQL (config/database.php)
 * ============================================================================
 * Halo Tim! File ini adalah "pintu gerbang" penghubung antara kodingan PHP
 * kita dengan database PostgreSQL (pgAdmin). Setiap halaman yang butuh baca
 * atau simpan data (seperti Login, Register, Profil, dll.) wajib memanggil
 * file ini lebih dulu menggunakan `require_once`.
 *
 * ALUR KERJA FILE INI:
 * 1. Menyiapkan informasi alamat server database (host, port, nama DB, user, password).
 * 2. Membuka koneksi menggunakan PDO (PHP Data Objects) agar aman dari serangan
 *    SQL Injection saat kita memakai parameter binding (`:nama_kolom`).
 * 3. Mengatur mode error ke `ERRMODE_EXCEPTION` supaya kalau ada salah ketik
 *    query SQL, PHP langsung memberitahu letak salahnya.
 * 4. Mengatur format hasil data ke `FETCH_ASSOC` supaya data dari tabel bisa
 *    langsung dipanggil pakai nama kolomnya, contoh: `$row['nama_lengkap']`.
 * ============================================================================
 */

// ==========================================
// 1. KONFIGURASI KREDENSIAL DATABASE (SUPABASE)
// ==========================================
$hostDatabase         = 'aws-1-ap-southeast-2.pooler.supabase.com';
$portDatabase         = '5432';
$namaDatabase         = 'postgres';
$namaPenggunaDatabase = 'postgres.jhqpzxexeqzishuxmcft';
$kataSandiDatabase    = 'service-10_1-pnj';

// 2. KONEKSI PDO POSTGRESQL
// ==========================================
try {
    // Menyusun kalimat alamat koneksi (DSN / Data Source Name) untuk PostgreSQL + SSL
    $alamatKoneksiDsn = "pgsql:host=$hostDatabase;port=$portDatabase;dbname=$namaDatabase;sslmode=require";
    // Membuat objek koneksi database bernama $koneksiDatabase yang nanti dipakai di file-file lain
    $koneksiDatabase = new PDO($alamatKoneksiDsn, $namaPenggunaDatabase, $kataSandiDatabase);
    // Kalau ada query SQL yang gagal/error, langsung lemparkan pesan Exception (jangan diam saja)
    $koneksiDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Setiap kali mengambil data (fetch), kembalikan dalam bentuk array asosiatif ($barisData['nama_kolom'])
    $koneksiDatabase->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $kesalahanKoneksi) {
    // Jika koneksi ke Supabase gagal (tidak ada internet / password salah), tampilkan pesan ini
    die("Koneksi Database Supabase Gagal: " . $kesalahanKoneksi->getMessage());
}
