<?php
/* ==========================================================
   katalog.php - Halaman katalog (View): data koleksi dari MySQL ditampilkan dinamis
   ========================================================== */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "service/database.php";   // menghasilkan $koneksi

$judul_halaman = "Katalog Koleksi";

// Tautan lama "katalog.php?tambah=1" (mis. dari menu header) diarahkan ke halaman formulir
if (isset($_GET["tambah"])) {
    header("Location: tambah_koleksi.php");
    exit;
}

// Hak akses: hanya pengurus yang melihat tombol "Tambah Koleksi"
$boleh  = isset($_SESSION["role"]) && $_SESSION["role"] === "pengurus";
$sukses = isset($_GET["sukses"]) ? $_GET["sukses"] : "";   // kode koleksi yang baru disimpan
$terhapus = (isset($_GET["terhapus"]) && is_string($_GET["terhapus"])) ? $_GET["terhapus"] : "";   // kode koleksi yang baru dihapus

include "layout/header.php";

// Parameter pencarian (GET)
$kat = isset($_GET["kategori_koleksi"]) ? $_GET["kategori_koleksi"] : "";
$kw  = isset($_GET["keyword"]) ? trim($_GET["keyword"]) : "";
$tampilan = (isset($_GET["tampilan"]) && $_GET["tampilan"] === "kartu") ? "kartu" : "tabel";

// Kueri teroptimasi: kolom eksplisit (tanpa SELECT *), JOIN PK-FK, WHERE, ORDER BY, LIMIT
$sql = "SELECT tabel_koleksi.kode_singkat, tabel_koleksi.nomor_inventaris, tabel_koleksi.judul_koleksi,
               tabel_koleksi.nama_ilmiah, tabel_koleksi.penemu, tabel_koleksi.famili, tabel_koleksi.file_gambar,
               tabel_koleksi.tahun_perolehan, kategori.kode_kategori, kategori.nama_kategori
        FROM tabel_koleksi
        INNER JOIN kategori ON tabel_koleksi.id_kategori_fk = kategori.id_kategori";

$where = [];
$tipe  = "";
$par   = [];
if ($kat !== "") {
    $where[] = "kategori.kode_kategori = ?";
    $tipe .= "s";
    $par[] = $kat;
}
if ($kw !== "") {
    $where[] = "(tabel_koleksi.judul_koleksi LIKE ? OR tabel_koleksi.nama_ilmiah LIKE ? OR tabel_koleksi.penemu LIKE ?)";
    $tipe .= "sss";
    $like = "%" . $kw . "%";
    array_push($par, $like, $like, $like);
}
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY kategori.id_kategori ASC, tabel_koleksi.judul_koleksi ASC LIMIT 50";

$stmt = mysqli_prepare($koneksi, $sql);
if ($par) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$par);
}
mysqli_stmt_execute($stmt);
$hasil  = mysqli_stmt_get_result($stmt);
$jumlah = mysqli_num_rows($hasil);

// Tampilan kartu: kelompokkan hasil per kategori (perulangan while)
$grup = [];
if ($tampilan === "kartu") {
    while ($r = mysqli_fetch_assoc($hasil)) {
        $k = $r["kode_kategori"];
        $grup[$k]["nama"] = $r["nama_kategori"];
        $grup[$k]["item"][] = $r;
    }
}

$ket = [
    "spesimen_fisik" => "Spesimen herbarium kering yang tersimpan sebagai acuan taksonomi.",
    "arsip_visual"   => "Ilustrasi dan dokumen bersejarah hasil eksplorasi botani.",
    "digital_gis"    => "Pemetaan lokasi dan persebaran koleksi berbasis koordinat."
];

// Parameter yang dibawa saat berpindah tampilan (filter pencarian tidak hilang)
$qs = http_build_query(array_filter(["kategori_koleksi" => $kat, "keyword" => $kw], function ($v) { return $v !== ""; }));
$tautTabel = "katalog.php" . ($qs ? "?" . $qs : "");
$tautKartu = "katalog.php?" . ($qs ? $qs . "&" : "") . "tampilan=kartu";
?>
<main>
<section>
<h2>Katalog Koleksi Herbarium</h2>

<?php if ($boleh) { ?>
<?php if ($sukses !== "") { ?>
<div class="alert alert-sukses">
Koleksi berhasil disimpan.
<a href="detail.php?kode=<?php echo urlencode($sukses); ?>">Lihat detail koleksi &rarr;</a> &middot;
<a href="tambah_koleksi.php">Tambah koleksi lain</a>
</div>
<?php } ?>
<?php if ($terhapus !== "") { ?>
<div class="alert alert-sukses">Koleksi <strong><?php echo e($terhapus); ?></strong> berhasil dihapus.</div>
<?php } ?>
<div class="aksi aksi-atas">
<a class="btn" href="tambah_koleksi.php">+ Tambah Koleksi</a>
</div>
<?php } ?>

<form action="katalog.php" method="GET">
<?php if ($tampilan === "kartu") { ?><input type="hidden" name="tampilan" value="kartu"><?php } ?>
<fieldset>
<legend><strong>Pencarian Katalog Koleksi</strong></legend><br>
<label for="kategori_koleksi">Pilih Kategori Koleksi:</label><br>
<select id="kategori_koleksi" name="kategori_koleksi">
<option value="">-- Semua Kategori Koleksi --</option>
<option value="spesimen_fisik" <?php if ($kat == "spesimen_fisik") echo "selected"; ?>>Koleksi Botani Fisik</option>
<option value="arsip_visual" <?php if ($kat == "arsip_visual") echo "selected"; ?>>Dokumen &amp; Arsip Visual</option>
<option value="digital_gis" <?php if ($kat == "digital_gis") echo "selected"; ?>>Geospasial</option>
</select><br><br>
<label for="keyword">Kata Kunci (Nama Koleksi / Penemu):</label><br>
<input type="text" id="keyword" name="keyword" value="<?php echo e($kw); ?>" placeholder="Contoh: Foeniculum vulgare / Desvaux" size="40"><br>
<button type="submit">Cari di Repositori</button>
<a class="btn btn-alt" href="katalog.php">Reset Filter</a>
</fieldset>
</form>

<div class="bar-tampilan">
<p class="jumlah-data"><strong><?php echo (int)$jumlah; ?></strong> koleksi ditemukan</p>
<div class="pilih-tampilan">
<a class="btn <?php echo $tampilan === "tabel" ? "" : "btn-alt"; ?>" href="<?php echo e($tautTabel); ?>">Tampilan Tabel</a>
<a class="btn <?php echo $tampilan === "kartu" ? "" : "btn-alt"; ?>" href="<?php echo e($tautKartu); ?>">Tampilan Kartu</a>
</div>
</div>

<?php if ($jumlah === 0) { ?>
<p id="kosong">Koleksi tidak ditemukan.</p>

<?php } elseif ($tampilan === "tabel") { ?>
<div class="tabel-gulir">
<table class="tabel-data">
<caption>Tabel Data Koleksi Herbarium</caption>
<thead>
<tr>
<th>No</th>
<th>Nomor Inventaris</th>
<th>Judul Koleksi</th>
<th>Kategori</th>
<th>Penemu</th>
<th>Tahun</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php
$no = 1;
while ($row = mysqli_fetch_assoc($hasil)) {   // satu iterasi = satu baris data dari MySQL
?>
<tr<?php if ($sukses !== "" && strcasecmp($sukses, $row["kode_singkat"]) === 0) echo ' class="baris-baru"'; ?>>
<td><?php echo $no++; ?></td>
<td><?php echo e($row["nomor_inventaris"] !== null && $row["nomor_inventaris"] !== "" ? $row["nomor_inventaris"] : "-"); ?></td>
<td><?php echo e($row["judul_koleksi"]); ?></td>
<td><?php echo e($row["nama_kategori"]); ?></td>
<td><?php echo e($row["penemu"] !== null && $row["penemu"] !== "" ? $row["penemu"] : "-"); ?></td>
<td><?php echo e($row["tahun_perolehan"] ? $row["tahun_perolehan"] : "-"); ?></td>
<td><a href="detail.php?kode=<?php echo urlencode($row["kode_singkat"]); ?>">Lihat Detail</a></td>
</tr>
<?php } ?>
</tbody>
</table>
</div>

<?php } else { foreach ($grup as $kode => $g) { ?>
<div class="kategori">
<h3><?php echo e($g["nama"]); ?></h3>
<p class="ket-kategori"><?php echo e(isset($ket[$kode]) ? $ket[$kode] : ""); ?></p>
<div class="grid">
<?php foreach ($g["item"] as $k) { ?>
<article>
<img src="<?php echo e(path_gambar($k["file_gambar"])); ?>" alt="<?php echo e($k["judul_koleksi"]); ?>">
<h4><?php echo e($k["judul_koleksi"]); ?></h4>
<p>Penemu: <?php echo e($k["penemu"]); ?><br>Famili: <?php echo e($k["famili"]); ?><br>Tahun perolehan: <?php echo e($k["tahun_perolehan"]); ?></p>
<a class="btn" href="detail.php?kode=<?php echo urlencode($k["kode_singkat"]); ?>">Lihat Metadata/Detail</a>
</article>
<?php } ?>
</div>
</div>
<?php } } ?>
<?php mysqli_stmt_close($stmt); ?>

<a class="btn btn-alt" href="index.php">&larr; Kembali ke Beranda</a>
</section>
</main>

<?php include "layout/footer.php"; ?>