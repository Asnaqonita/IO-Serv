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
// 1. KONFIGURASI KREDENSIAL DATABASE
// ==========================================
$hostDatabase         = 'localhost';          // Alamat server database lokal di komputer kita
$portDatabase         = '5432';               // Port standar bawaan PostgreSQL
$namaDatabase         = 'io_service_1_db';    // Nama database yang dibuat di pgAdmin
$namaPenggunaDatabase = 'postgres';           // Username default PostgreSQL
$kataSandiDatabase    = '';                   // Isi dengan password pgAdmin kalian jika memakai password

// ==========================================
// 2. KONEKSI PDO POSTGRESQL
// ==========================================
try {
    // Menyusun kalimat alamat koneksi (DSN / Data Source Name) untuk PostgreSQL
    $alamatKoneksiDsn = "pgsql:host=$hostDatabase;port=$portDatabase;dbname=$namaDatabase";

    // Membuat objek koneksi database bernama $koneksiDatabase yang nanti dipakai di file-file lain
    $koneksiDatabase = new PDO($alamatKoneksiDsn, $namaPenggunaDatabase, $kataSandiDatabase);

    // Kalau ada query SQL yang gagal/error, langsung lemparkan pesan Exception (jangan diam saja)
    $koneksiDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Setiap kali mengambil data (fetch), kembalikan dalam bentuk array asosiatif ($barisData['nama_kolom'])
    $koneksiDatabase->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $kesalahanKoneksi) {
    // Jika database belum dinyalakan atau nama DB salah, hentikan program dan tampilkan pesan ini
    die("Koneksi Database Lokal Gagal: " . $kesalahanKoneksi->getMessage());
}
