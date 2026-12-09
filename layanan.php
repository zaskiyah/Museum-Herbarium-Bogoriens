<?php
session_start();

$akun_bawaan = [
    "anggota@brin.go.id"  => ["sandi" => "anggota123",  "nama" => "Zaskiyah Nurfauziah", "role" => "anggota"],
    "pengurus@brin.go.id" => ["sandi" => "pengurus123", "nama" => "Pengurus Herbarium",  "role" => "pengurus"],
];

$berkas = [
    "adas"  => "images/adas.jpg",
    "jamur" => "images/jamur tudung pengantin.jpg",
    "gis"   => "images/Peta pesebaran adas.png",
];

// Akun hasil pendaftaran disimpan di tabel `pengguna` pada MySQL (sandi disimpan dalam bentuk hash)
function siapkan_tabel_pengguna($koneksi) {
    mysqli_query($koneksi, "CREATE TABLE IF NOT EXISTS pengguna (
        id_pengguna    INT AUTO_INCREMENT PRIMARY KEY,
        nama           VARCHAR(60)  NOT NULL,
        email          VARCHAR(100) NOT NULL UNIQUE,
        sandi_hash     VARCHAR(255) NOT NULL,
        role           VARCHAR(20)  NOT NULL DEFAULT 'anggota',
        tanggal_daftar TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function cari_pengguna($koneksi, $email) {
    $st = mysqli_prepare($koneksi, "SELECT nama, email, sandi_hash, role FROM pengguna WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($st, "s", $email);
    mysqli_stmt_execute($st);
    $baris = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    return $baris ? $baris : null;
}

function simpan_pengguna($koneksi, $nama, $email, $hash) {
    $role = "anggota";   // peran pendaftar selalu anggota
    $st = mysqli_prepare($koneksi, "INSERT INTO pengguna (nama, email, sandi_hash, role) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($st, "ssss", $nama, $email, $hash, $role);
    $ok = mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
    return $ok;
}

function masuk_dan_arahkan($nama, $role, $teks) {
    $_SESSION["nama"] = $nama;
    $_SESSION["role"] = $role;
    $tujuan = $_SESSION["tujuan"] ?? "";
    unset($_SESSION["tujuan"]);
    if ($tujuan == "") {
        $_SESSION["flash"] = $teks;
        $tujuan = "layanan.php";
    }
    header("Location: " . $tujuan);
    exit;
}

$koleksi = [
    "adas" => [
        "judul"  => "Adas (Foeniculum vulgare Mill)",
        "penemu" => "Penemu: Philip Miller",
        "morfologi" => "Adas adalah tumbuhan herba asal Laut Tengah timur berukuran 0,5-2 meter dengan daun berbentuk pita halus, bunga majemuk kuning, dan biji kering beralur. Tumbuh subur di dataran tinggi yang sejuk. Tumbuhan suku Apiaceae ini kaya minyak atsiri dan senyawa aktif seperti anetol serta fenkon, dan dimanfaatkan sebagai bumbu, sayuran, serta bahan baku minyak telon.",
        "meta" => [["Famili","Apiaceae"],["Kerajaan","Plantae"],["Ordo","Apiales"],["Genus","Foeniculum"],["Spesies","F. vulgare"],["Penemu","Philip Miller"]],
    ],
    "jamur" => [
        "judul"  => "Jamur Tudung Pengantin (Dictyophora phalloidea)",
        "penemu" => "Penemu: Nicaise Auguste Desvaux",
        "morfologi" => "Jamur Tudung Pengantin memiliki tudung berbentuk lonceng dengan tangkai putih berongga, serta indusium berupa jaring-jaring putih yang menjuntai seperti kerudung pengantin. Umumnya tumbuh di tanah kaya serasah dan humus di hutan tropis yang lembap. Koleksi ini merekam keindahan anatomi jamur melalui karya ilustrasi botani klasik abad ke-19.",
        "meta" => [["Famili","Phallaceae"],["Divisi","Basidiomycota"],["Kelas","Agaricomycetes"],["Ordo","Phallales"],["Genus","Phallus"],["Spesies","P. indusiatus"],["Penemu","Nicaise Auguste Desvaux"]],
    ],
    "gis" => [
        "judul"  => "Geospasial: Sebaran Adas (Foeniculum vulgare Mill.)",
        "penemu" => "Lokasi: Adas / Foeniculum vulgare Mill",
        "morfologi" => "Adas tumbuh di habitat dataran tinggi dan pegunungan yang sejuk. Titik koleksi spesimen tercatat di area pegunungan Jawa Barat (sekitar Sumedang-Bandung) dan Jawa Timur (sekitar Tengger, Malang-Pasuruan).",
        "meta" => [["Nama Tumbuhan","Adas / Foeniculum vulgare Mill."],["Cakupan Sebaran","Multi-lokasi / Distribusi Pegunungan Jawa"],["Titik Koordinat 1 (Jawa Barat)","6.80° S, 107.85° E"],["Titik Koordinat 2 (Jawa Timur)","7.98° S, 112.95° E"],["Karakteristik Geografis","Dataran tinggi/pegunungan sejuk"]],
    ],
];

// Koleksi tambahan (hasil form tambah_koleksi.php) diambil dari database agar PDF/foto unduhannya sesuai
function ambil_koleksi_db($koneksi, $kode) {
    $sql = "SELECT tabel_koleksi.kode_singkat, tabel_koleksi.nomor_inventaris, tabel_koleksi.judul_koleksi,
                   tabel_koleksi.nama_ilmiah, tabel_koleksi.penemu, tabel_koleksi.famili, tabel_koleksi.ordo,
                   tabel_koleksi.genus, tabel_koleksi.spesies, tabel_koleksi.deskripsi, tabel_koleksi.file_gambar,
                   tabel_koleksi.tahun_perolehan, kategori.nama_kategori
            FROM tabel_koleksi
            INNER JOIN kategori ON tabel_koleksi.id_kategori_fk = kategori.id_kategori
            WHERE tabel_koleksi.kode_singkat = ?
            LIMIT 1";
    $st = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($st, "s", $kode);
    mysqli_stmt_execute($st);
    $d = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
    mysqli_stmt_close($st);
    if (!$d) {
        return null;
    }

    $meta = [];
    $kolom = [
        "Nomor Inventaris" => "nomor_inventaris", "Kategori" => "nama_kategori", "Nama Ilmiah" => "nama_ilmiah",
        "Ordo" => "ordo", "Famili" => "famili", "Genus" => "genus", "Spesies" => "spesies",
        "Penemu" => "penemu", "Tahun Perolehan" => "tahun_perolehan",
    ];
    foreach ($kolom as $label => $nama_kolom) {
        if ($d[$nama_kolom] !== null && $d[$nama_kolom] !== "") {
            $meta[] = [$label, (string)$d[$nama_kolom]];
        }
    }
    return [
        "koleksi" => [
            "judul"     => $d["judul_koleksi"],
            "penemu"    => ($d["penemu"] ? "Penemu: " . $d["penemu"] : "Kode koleksi: " . $d["kode_singkat"]),
            "morfologi" => mb_strimwidth((string)$d["deskripsi"], 0, 900, "..."),   // PDF hanya satu halaman
            "meta"      => $meta,
        ],
        "file" => $d["file_gambar"] ? "images/" . basename($d["file_gambar"]) : "",
    ];
}

function pdf_teks($t) {
    $k = @iconv("UTF-8", "windows-1252//TRANSLIT", $t);   // PDF memakai WinAnsi
    if ($k === false) {
        $k = $t;
    }
    return str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $k);
}
function pdf_tulis(&$isi, $x, $y, $font, $ukuran, $teks) {
    $isi .= "BT /$font $ukuran Tf $x $y Td (" . pdf_teks($teks) . ") Tj ET\n";
}
// Siapkan foto untuk disisipkan ke PDF (diubah ke JPEG agar bisa dipakai langsung oleh PDF)
function siapkan_gambar_pdf($file) {
    if ($file == "" || !file_exists($file)) {
        return null;
    }
    $info = @getimagesize($file);
    if ($info === false || $info[0] < 1 || $info[1] < 1) {
        return null;
    }
    $w = $info[0];
    $h = $info[1];
    $tipe = $info[2];

    if (function_exists("imagecreatetruecolor")) {   // ekstensi GD (aktif di XAMPP)
        $src = null;
        if ($tipe == IMAGETYPE_JPEG && function_exists("imagecreatefromjpeg")) {
            $src = @imagecreatefromjpeg($file);
        } elseif ($tipe == IMAGETYPE_PNG && function_exists("imagecreatefrompng")) {
            $src = @imagecreatefrompng($file);
        } elseif ($tipe == IMAGETYPE_WEBP && function_exists("imagecreatefromwebp")) {
            $src = @imagecreatefromwebp($file);
        }
        if ($src) {
            $lebar  = min($w, 800);                       // perkecil agar PDF tidak berat
            $tinggi = (int)round($h * $lebar / $w);
            $dst = imagecreatetruecolor($lebar, $tinggi);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // latar putih untuk PNG transparan
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $lebar, $tinggi, $w, $h);
            ob_start();
            imagejpeg($dst, null, 85);
            $data = ob_get_clean();
            imagedestroy($src);
            imagedestroy($dst);
            return ["data" => $data, "w" => $lebar, "h" => $tinggi];
        }
    }
    if ($tipe == IMAGETYPE_JPEG && (($info["channels"] ?? 3) == 3)) {   // tanpa GD: JPEG RGB dipakai apa adanya
        return ["data" => file_get_contents($file), "w" => $w, "h" => $h];
    }
    return null;
}

function buat_pdf_metadata($k, $pengunduh, $file_gambar = "") {
    // Bilah olive di atas + nama lembaga
    $isi  = "0.31 0.36 0.16 rg 0 800 595 42 re f\n";
    $isi .= "1 1 1 rg\n";
    pdf_tulis($isi, 50, 816, "F2", 13, "Herbarium Bogoriense - BRIN");
    $isi .= "0.17 0.19 0.18 rg\n";

    $y = 765;
    foreach (explode("\n", wordwrap($k["judul"], 48, "\n", true)) as $baris) {
        pdf_tulis($isi, 50, $y, "F2", 16, $baris);
        $y -= 22;
    }
    pdf_tulis($isi, 50, $y, "F1", 11, $k["penemu"]);

    $gambar = siapkan_gambar_pdf($file_gambar);
    if ($gambar) {
        $skala = min(260 / $gambar["w"], 190 / $gambar["h"]);   // muat dalam kotak 260 x 190
        $lebar_pdf  = round($gambar["w"] * $skala, 2);
        $tinggi_pdf = round($gambar["h"] * $skala, 2);
        $y -= 18;
        $isi .= "q $lebar_pdf 0 0 $tinggi_pdf 50 " . ($y - $tinggi_pdf) . " cm /Im1 Do Q\n";
        $isi .= "0.89 0.85 0.75 RG 0.5 w 50 " . ($y - $tinggi_pdf) . " $lebar_pdf $tinggi_pdf re S\n";
        $isi .= "0.17 0.19 0.18 rg\n";
        $y -= $tinggi_pdf + 28;
    } else {
        $y -= 34;
    }

    pdf_tulis($isi, 50, $y, "F2", 13, "Metadata Taksonomi");
    $y -= 22;
    foreach ($k["meta"] as $m) {
        $nilai = explode("\n", wordwrap($m[1], 50, "\n", true));
        pdf_tulis($isi, 50, $y, "F2", 11, $m[0]);
        foreach ($nilai as $n) {
            pdf_tulis($isi, 250, $y, "F1", 11, $n);
            $y -= 16;
        }
        $y -= 3;
    }

    $y -= 14;
    pdf_tulis($isi, 50, $y, "F2", 13, "Deskripsi Morfologi & Habitat");
    $y -= 22;
    foreach (explode("\n", wordwrap($k["morfologi"], 82, "\n", true)) as $baris) {
        pdf_tulis($isi, 50, $y, "F1", 11, $baris);
        $y -= 16;
    }

    pdf_tulis($isi, 50, 40, "F1", 9, "Diunduh oleh " . $pengunduh . " pada " . date("d-m-Y H:i") . " - Repositori Herbarium Bogoriense BRIN");

    $objek = [
        1 => "<< /Type /Catalog /Pages 2 0 R >>",
        2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
        3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
        4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
        5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
        6 => "<< /Length " . strlen($isi) . " >>\nstream\n" . $isi . "endstream",
    ];
    if ($gambar) {
        $objek[3] = str_replace("/F2 5 0 R >> >> /Contents", "/F2 5 0 R >> /XObject << /Im1 7 0 R >> >> /Contents", $objek[3]);
        $objek[7] = "<< /Type /XObject /Subtype /Image /Width " . $gambar["w"] . " /Height " . $gambar["h"]
                  . " /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($gambar["data"]) . " >>\nstream\n"
                  . $gambar["data"] . "\nendstream";
    }
    $pdf = "%PDF-1.4\n";
    $posisi = [];
    foreach ($objek as $no => $isi_objek) {
        $posisi[$no] = strlen($pdf);
        $pdf .= $no . " 0 obj\n" . $isi_objek . "\nendobj\n";
    }
    $mulai_xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objek) + 1) . "\n0000000000 65535 f \n";
    foreach ($posisi as $p) {
        $pdf .= sprintf("%010d 00000 n \n", $p);
    }
    $pdf .= "trailer\n<< /Size " . (count($objek) + 1) . " /Root 1 0 R >>\nstartxref\n" . $mulai_xref . "\n%%EOF";
    return $pdf;
}

$pesan           = "";      // String
$jenis_pesan     = "";      // String: "ok" / "gagal"
$akses_diberikan = false;   // Boolean
$email_input     = "";      // String
$nama_input      = "";      // String
$fitur_diminta   = "";      // String
$galat           = [];      // Array: kesalahan form daftar
$mode = (isset($_GET["mode"]) && $_GET["mode"] == "daftar") ? "daftar" : "masuk";   // String

if (isset($_GET["aksi"]) && $_GET["aksi"] == "keluar") {
    session_destroy();
    header("Location: layanan.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    include_once __DIR__ . "/service/database.php";   // koneksi terpusat -> $koneksi
    siapkan_tabel_pengguna($koneksi);
    $aksi_form   = $_POST["aksi"] ?? "masuk";
    $email_input = strtolower(trim($_POST["email"] ?? ""));
    $sandi_input = $_POST["sandi"] ?? "";

    if ($aksi_form == "daftar") {
        $mode        = "daftar";
        $nama_input  = trim($_POST["nama"] ?? "");
        $sandi_ulang = $_POST["sandi2"] ?? "";

        if (!preg_match("/^[\p{L} .,'\-]{3,60}$/u", $nama_input)) {
            $galat[] = "Nama lengkap 3-60 karakter, hanya huruf.";
        }
        if (!filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
            $galat[] = "Format email tidak valid.";
        } elseif (isset($akun_bawaan[$email_input]) || cari_pengguna($koneksi, $email_input)) {
            $galat[] = "Email sudah terdaftar. Silakan masuk.";
        }
        if (strlen($sandi_input) < 8) {
            $galat[] = "Kata sandi minimal 8 karakter.";
        }
        if ($sandi_input !== $sandi_ulang) {
            $galat[] = "Ulangi kata sandi tidak sama.";
        }

        if (count($galat) == 0) {
            $hash = password_hash($sandi_input, PASSWORD_DEFAULT);
            if (simpan_pengguna($koneksi, $nama_input, $email_input, $hash)) {
                masuk_dan_arahkan($nama_input, "anggota", "Pendaftaran Berhasil. Selamat datang, " . $nama_input . ".");
            } else {
                $galat[] = "Akun gagal disimpan ke database. Periksa koneksi MySQL.";
            }
        }
    } else {
        if ($email_input == "" || $sandi_input == "") {
            $pesan = "Email dan kata sandi wajib diisi.";
            $jenis_pesan = "gagal";
        } elseif (strlen($sandi_input) < 8) {
            $pesan = "Kata sandi minimal 8 karakter.";
            $jenis_pesan = "gagal";
        } else {
            $pengguna_db = cari_pengguna($koneksi, $email_input);
            $nama_ok = "";
            $role_ok = "";

            if (isset($akun_bawaan[$email_input]) && $akun_bawaan[$email_input]["sandi"] == $sandi_input) {
                $nama_ok = $akun_bawaan[$email_input]["nama"];
                $role_ok = $akun_bawaan[$email_input]["role"];
            } elseif ($pengguna_db && password_verify($sandi_input, $pengguna_db["sandi_hash"])) {
                $nama_ok = $pengguna_db["nama"];
                $role_ok = $pengguna_db["role"];
            }

            if ($role_ok != "") {
                masuk_dan_arahkan($nama_ok, $role_ok, "Login Berhasil. Selamat datang, " . $nama_ok . ".");
            } else {
                $pesan = "Login Gagal: Email atau Kata Sandi Salah";
                $jenis_pesan = "gagal";
            }
        }
    }
}

if (isset($_SESSION["flash"])) {
    $pesan = $_SESSION["flash"];
    $jenis_pesan = "ok";
    unset($_SESSION["flash"]);
}

$sudah_login = isset($_SESSION["role"]);
$role        = $sudah_login ? $_SESSION["role"] : "pengunjung";   // String

if (isset($_GET["fitur"])) {
    $fitur_diminta = $_GET["fitur"];
    $id_berkas = $_GET["id"] ?? "adas";
    $kunci_bawaan = strtolower($id_berkas);
    if (isset($berkas[$kunci_bawaan])) {
        $id_berkas = $kunci_bawaan;   // koleksi bawaan: adas, jamur, gis
    } else {
        include_once __DIR__ . "/service/database.php";   // koneksi terpusat -> $koneksi
        $dari_db = ambil_koleksi_db($koneksi, $id_berkas);
        if ($dari_db) {
            $koleksi[$id_berkas] = $dari_db["koleksi"];
            $berkas[$id_berkas]  = $dari_db["file"];
        } else {
            $id_berkas = "adas";
        }
    }

    if ($role == "pengurus") {
        $akses_diberikan = true;
        $pesan = "Akses Penuh: Lihat, Unduh, dan Kelola Koleksi";
    } elseif ($role == "anggota") {
        if ($fitur_diminta == "lihat" || $fitur_diminta == "unduh" || $fitur_diminta == "pdf") {
            $akses_diberikan = true;
            $pesan = "Akses Diberikan";
        } else {
            $pesan = "Akses Ditolak: Fitur Khusus Pengurus";
        }
    } else {
        if ($fitur_diminta == "lihat") {
            $akses_diberikan = true;
            $pesan = "Akses Diberikan";
        } else {
            $pesan = "Akses Ditolak: Silakan Masuk atau Daftar sebagai Anggota";
        }
    }
    $jenis_pesan = $akses_diberikan ? "ok" : "gagal";

    if (!$akses_diberikan && !$sudah_login && ($fitur_diminta == "unduh" || $fitur_diminta == "pdf")) {
        $_SESSION["tujuan"] = "detail.php?kode=" . urlencode($id_berkas);
    }

    if ($akses_diberikan && $fitur_diminta == "pdf") {
        $pdf = buat_pdf_metadata($koleksi[$id_berkas], $_SESSION["nama"], $berkas[$id_berkas]);
        header("Content-Type: application/pdf");
        header("Content-Disposition: attachment; filename=\"metadata-" . $id_berkas . ".pdf\"");
        header("Content-Length: " . strlen($pdf));
        echo $pdf;
        exit;
    }

    if ($akses_diberikan && $fitur_diminta == "unduh") {
        $file = $berkas[$id_berkas];
        if (file_exists($file)) {
            $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $tipe = ($ext == "png") ? "image/png" : "image/jpeg";
            header("Content-Type: " . $tipe);
            header("Content-Disposition: attachment; filename=\"" . basename($file) . "\"");
            header("Content-Length: " . filesize($file));
            readfile($file);
            exit;
        } else {
            $pesan = "File tidak ditemukan di server.";
            $jenis_pesan = "gagal";
        }
    }
}

$judul_halaman = "Masuk & Daftar";
include "layout/header.php";
?>
<main>
<section>
<?php if ($sudah_login) { ?>
<h2>Akun Anda</h2>
<?php } elseif ($mode == "daftar") { ?>
<h2>Buat Akun Baru</h2>
<?php } else { ?>
<h2>Masuk ke Akun</h2>
<?php } ?>

<?php if ($pesan != "") { ?>
<address class="pesan-<?= $jenis_pesan ?>">
<strong><?= htmlspecialchars($pesan) ?></strong>
</address>
<?php } ?>

<?php if (count($galat) > 0) { ?>
<address class="pesan-gagal">
<strong>Pendaftaran belum berhasil:</strong>
<ul style="padding-left:20px; margin-top:6px;">
<?php foreach ($galat as $g) { ?>
<li><?= htmlspecialchars($g) ?></li>
<?php } ?>
</ul>
</address>
<?php } ?>

<?php if ($sudah_login) { ?>
<p>Anda masuk sebagai <strong><?= htmlspecialchars($_SESSION["nama"]) ?></strong> (<?= htmlspecialchars($role) ?>).</p>
<div class="aksi">
<a class="btn" href="katalog.php">Lihat Katalog</a>
<a class="btn btn-alt" href="layanan.php?aksi=keluar">Keluar</a>
</div>

<?php } else { ?>
<div class="tab-akun">
<a class="btn<?= $mode == "masuk" ? "" : " btn-alt" ?>" href="layanan.php">Masuk</a>
<a class="btn<?= $mode == "daftar" ? "" : " btn-alt" ?>" href="layanan.php?mode=daftar">Daftar</a>
</div>

<?php if ($mode == "masuk") { ?>
<form class="formulir form-akun" action="layanan.php" method="POST" novalidate>
<input type="hidden" name="aksi" value="masuk">
<fieldset>
<legend><strong>Data Akun</strong></legend>
<div class="field">
<label for="email">Email <span class="tanda-wajib">*</span></label>
<input type="email" id="email" name="email" value="<?= htmlspecialchars($email_input) ?>" placeholder="nama@instansi.ac.id">
</div>
<div class="field">
<label for="sandi">Kata Sandi <span class="tanda-wajib">*</span></label>
<input type="password" id="sandi" name="sandi" placeholder="Minimal 8 karakter">
</div>
</fieldset>
<button type="submit">Masuk</button>
</form>
<p class="petunjuk">Belum punya akun? <a href="layanan.php?mode=daftar">Daftar di sini</a>.</p>
<p class="petunjuk">Akun uji: anggota@brin.go.id / anggota123 &nbsp;|&nbsp; pengurus@brin.go.id / pengurus123</p>

<?php } else { ?>
<form class="formulir form-akun" action="layanan.php?mode=daftar" method="POST" novalidate>
<input type="hidden" name="aksi" value="daftar">
<fieldset>
<legend><strong>Data Pendaftaran</strong></legend>
<div class="field">
<label for="nama">Nama Lengkap <span class="tanda-wajib">*</span></label>
<input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama_input) ?>" placeholder="Contoh: Zaskiyah Nurfauziah">
</div>
<div class="field">
<label for="email">Email <span class="tanda-wajib">*</span></label>
<input type="email" id="email" name="email" value="<?= htmlspecialchars($email_input) ?>" placeholder="nama@instansi.ac.id">
</div>
<div class="field">
<label for="sandi">Kata Sandi <span class="tanda-wajib">*</span></label>
<input type="password" id="sandi" name="sandi" placeholder="Minimal 8 karakter">
</div>
<div class="field">
<label for="sandi2">Ulangi Kata Sandi <span class="tanda-wajib">*</span></label>
<input type="password" id="sandi2" name="sandi2" placeholder="Ketik ulang kata sandi">
</div>
</fieldset>
<button type="submit">Daftar</button>
</form>
<p class="petunjuk">Sudah punya akun? <a href="layanan.php">Masuk di sini</a>.</p>
<?php } ?>
<?php } ?>
</section>
</main>
<?php include "layout/footer.php"; ?>