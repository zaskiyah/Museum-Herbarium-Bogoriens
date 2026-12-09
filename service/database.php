<?php
/* ==========================================================
   service/database.php - Koneksi basis data + fungsi bantu (terpusat)
   Cara pakai di halaman mana pun:  include "service/database.php";
   Hasilnya: variabel $koneksi siap dipakai, plus fungsi e(), bersihkan(), path_gambar().
   ========================================================== */

// 1) Kredensial server (default XAMPP: user root, tanpa password)
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "db_glam_herbarium";

// 2) Buat koneksi. PHP 8.1+ melempar exception bila gagal, PHP lama mengembalikan false,
//    jadi keduanya ditangani agar pesan kesalahannya selalu rapi.
mysqli_report(MYSQLI_REPORT_OFF);
try {
    $koneksi = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);
} catch (mysqli_sql_exception $ex) {
    $koneksi = false;
}

// 3) Penanganan kesalahan koneksi
if (!$koneksi) {
    http_response_code(500);
    die("Koneksi database gagal: " . mysqli_connect_error()
        . ". Pastikan MySQL di XAMPP sudah Start dan database '" . $db_name . "' sudah dibuat.");
}

// 4) Set charset supaya huruf/simbol (mis. tanda derajat pada koordinat) tersimpan benar
mysqli_set_charset($koneksi, "utf8mb4");

/* ==========================================================
   Fungsi bantu yang dipakai bersama
   ========================================================== */

// Escape keluaran HTML (mencegah XSS)
if (!function_exists("e")) {
    function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, "UTF-8"); }
}

// Sanitasi masukan formulir: buang spasi berlebih di tepi dan tag HTML/PHP
if (!function_exists("bersihkan")) {
    function bersihkan($teks) { return trim(strip_tags((string)$teks)); }
}

// Alamat gambar koleksi (foto bawaan dipakai bila kolom file_gambar kosong)
if (!function_exists("path_gambar")) {
    function path_gambar($f) {
        if (!$f) return "images/adas.jpg";
        return (strpos($f, "/") !== false) ? $f : "images/" . $f;
    }
}