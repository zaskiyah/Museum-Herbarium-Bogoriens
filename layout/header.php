<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$judul_halaman    = isset($judul_halaman) ? $judul_halaman : "Herbarium Bogoriense";
$tanpa_breadcrumb = isset($tanpa_breadcrumb) ? $tanpa_breadcrumb : false;

// Status login (sistem login ada di layanan.php)
$hdr_login = isset($_SESSION["role"]);
$hdr_role  = $hdr_login ? $_SESSION["role"] : "pengunjung";
$hdr_nama  = ($hdr_login && !empty($_SESSION["nama"])) ? $_SESSION["nama"] : "Tamu";
$hdr_huruf = mb_strtoupper(mb_substr($hdr_nama, 0, 1, "UTF-8"), "UTF-8");
$hdr_label = ($hdr_role === "pengurus") ? "Pengurus" : (($hdr_role === "anggota") ? "Anggota" : "Pengunjung");
$hdr_h     = function ($t) { return htmlspecialchars((string)$t, ENT_QUOTES, "UTF-8"); };
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $hdr_h($judul_halaman); ?> - Herbarium Bogoriense</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<header>
<div class="brand">
<a href="index.php"><img src="images/Main_Logo_of_National_Research_and_Innovation_Agency_of_Indonesia.svg" alt="Logo BRIN"></a>
<div class="brand-teks">
<h1>Herbarium Bogoriense - BRIN</h1>
<p>Pusat Riset Konservasi Tumbuhan dan Kebun Raya</p>
</div>
</div>

<form class="cari-header" action="katalog.php" method="GET">
<input type="text" name="keyword" placeholder="Cari koleksi (mis. adas)...">
<button type="submit">Cari</button>
</form>

<!-- Pojok kanan atas: foto profil + tombol 3 garis -->
<div class="akun-kanan">
<div class="profil <?php echo $hdr_login ? "login" : "tamu"; ?>">
<div class="avatar"><?php echo $hdr_h($hdr_huruf); ?></div>
<div class="profil-info">
<strong><?php echo $hdr_h($hdr_nama); ?></strong>
<small><?php echo $hdr_login ? $hdr_h($hdr_label) . " &middot; Sudah masuk" : "Belum masuk"; ?></small>
</div>
</div>

<button type="button" class="btn-menu" id="btnMenu" aria-label="Buka menu akun" aria-expanded="false" aria-controls="menuAkun">
<span></span><span></span><span></span>
</button>

<div class="menu-akun" id="menuAkun" hidden>
<?php if (!$hdr_login) { ?>
<a href="layanan.php">Masuk</a>
<a href="layanan.php?mode=daftar">Daftar</a>
<?php } else { ?>
<div class="menu-sapa">Masuk sebagai <strong><?php echo $hdr_h($hdr_nama); ?></strong></div>
<?php if ($hdr_role === "pengurus") { ?>
<a class="menu-khusus" href="katalog.php?tambah=1#panelTambah">+ Upload / Tambah Koleksi</a>
<?php } ?>
<a href="layanan.php?aksi=keluar">Keluar</a>
<?php } ?>
</div>
</div>

<nav>
<a href="index.php">Beranda</a>
<a href="katalog.php">Katalog Koleksi</a>
<a href="index.php#kontak">Lokasi &amp; Layanan</a>
</nav>

<?php if (!$tanpa_breadcrumb && $judul_halaman !== "Beranda") { ?>
<p class="breadcrumb"><a href="index.php">Beranda</a> &rsaquo; <?php echo $hdr_h($judul_halaman); ?></p>
<?php } ?>
</header>

<script>
(function () {
  var b = document.getElementById("btnMenu"), m = document.getElementById("menuAkun");
  if (!b || !m) return;
  function tutup() { m.hidden = true; b.setAttribute("aria-expanded", "false"); }
  b.addEventListener("click", function (ev) {
    ev.stopPropagation();
    var buka = m.hidden;
    m.hidden = !buka;
    b.setAttribute("aria-expanded", buka ? "true" : "false");
  });
  document.addEventListener("click", function (ev) { if (!m.contains(ev.target)) tutup(); });
  document.addEventListener("keydown", function (ev) { if (ev.key === "Escape") tutup(); });
})();
</script>