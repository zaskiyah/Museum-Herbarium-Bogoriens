<?php
/* ==========================================================
   hapus_koleksi.php - Penghapusan koleksi (Controller + Model)
   Alur: POST dari tombol "Hapus Koleksi" di detail.php
         -> cek peran & CSRF -> DELETE FROM tabel_koleksi -> redirect ke katalog.php
   ========================================================== */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "service/database.php";   // menghasilkan $koneksi

/* 1. Hanya pengurus yang boleh menghapus */
if (!isset($_SESSION["role"])) {
    $_SESSION["tujuan"] = "katalog.php";
    header("Location: layanan.php");
    exit;
}
if ($_SESSION["role"] !== "pengurus") {
    http_response_code(403);
    die("Akses Ditolak: Fitur Khusus Pengurus");
}

/* 2. Hanya metode POST (penghapusan tidak boleh lewat tautan/GET) */
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katalog.php");
    exit;
}

/* 3. Validasi token CSRF dan kode koleksi */
$csrf = (isset($_POST["csrf"]) && is_string($_POST["csrf"])) ? $_POST["csrf"] : "";
$kode = (isset($_POST["kode"]) && is_string($_POST["kode"])) ? bersihkan($_POST["kode"]) : "";

if (empty($_SESSION["csrf"]) || !hash_equals($_SESSION["csrf"], $csrf)) {
    http_response_code(400);
    die("Sesi formulir tidak valid. Kembali ke katalog lalu coba lagi.");
}
if ($kode === "" || !preg_match('/^[A-Za-z0-9_-]{2,30}$/', $kode)) {
    header("Location: katalog.php");
    exit;
}

/* 4. Ambil nama file foto sebelum barisnya dihapus */
$st = mysqli_prepare($koneksi, "SELECT file_gambar FROM tabel_koleksi WHERE kode_singkat = ? LIMIT 1");
mysqli_stmt_bind_param($st, "s", $kode);
mysqli_stmt_execute($st);
$baris = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
mysqli_stmt_close($st);

if (!$baris) {
    header("Location: katalog.php");   // koleksi sudah tidak ada
    exit;
}
$foto = $baris["file_gambar"];

/* 5. DELETE (prepared statement) */
$del = mysqli_prepare($koneksi, "DELETE FROM tabel_koleksi WHERE kode_singkat = ? LIMIT 1");
mysqli_stmt_bind_param($del, "s", $kode);
$ok = mysqli_stmt_execute($del);
$terhapus = mysqli_stmt_affected_rows($del);
mysqli_stmt_close($del);

if (!$ok || $terhapus < 1) {
    http_response_code(500);
    die("Koleksi gagal dihapus dari database.");
}

/* 6. Hapus berkas foto hanya bila hasil unggahan koleksi ini (nama diawali kode_) dan tidak dipakai koleksi lain */
if ($foto) {
    $nama = basename($foto);
    if (strpos($nama, strtolower($kode) . "_") === 0) {
        $cek = mysqli_prepare($koneksi, "SELECT COUNT(id_koleksi) FROM tabel_koleksi WHERE file_gambar = ?");
        mysqli_stmt_bind_param($cek, "s", $foto);
        mysqli_stmt_execute($cek);
        $dipakai = mysqli_fetch_row(mysqli_stmt_get_result($cek))[0];
        mysqli_stmt_close($cek);
        $jalur = __DIR__ . "/images/" . $nama;
        if ((int)$dipakai === 0 && is_file($jalur)) { @unlink($jalur); }
    }
}

$_SESSION["csrf"] = bin2hex(random_bytes(16));
header("Location: katalog.php?terhapus=" . urlencode($kode));   // Post/Redirect/Get
exit;