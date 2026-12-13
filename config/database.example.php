<?php
/**
 * Template Konfigurasi Koneksi Database PostgreSQL
 * Salin file ini menjadi `config/database.php` lalu sesuaikan kredensial Anda.
 */

$hostDatabase         = 'localhost';
$portDatabase         = '5432';
$namaDatabase         = 'io_service_1_db';
$namaPenggunaDatabase = 'postgres';
$kataSandiDatabase    = '';

try {
    $alamatKoneksiDsn = "pgsql:host=$hostDatabase;port=$portDatabase;dbname=$namaDatabase";
    $koneksiDatabase = new PDO($alamatKoneksiDsn, $namaPenggunaDatabase, $kataSandiDatabase);
    $koneksiDatabase->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $koneksiDatabase->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $kesalahanKoneksi) {
    die("Koneksi Database Gagal: " . $kesalahanKoneksi->getMessage());
}
