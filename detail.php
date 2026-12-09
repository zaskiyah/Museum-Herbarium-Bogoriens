<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "service/database.php";   // koneksi terpusat -> $koneksi

$sudah_login = isset($_SESSION["role"]);   // Boolean

// Kode koleksi dari URL (mendukung ?kode=ADAS; ?id= tetap diterima)
$kode = isset($_GET["kode"]) ? $_GET["kode"] : (isset($_GET["id"]) ? $_GET["id"] : "");

// Kueri teroptimasi: kolom eksplisit + JOIN PK-FK + WHERE + LIMIT
$sql = "SELECT tabel_koleksi.kode_singkat, tabel_koleksi.nomor_inventaris, tabel_koleksi.judul_koleksi,
               tabel_koleksi.nama_ilmiah, tabel_koleksi.penemu, tabel_koleksi.famili, tabel_koleksi.ordo,
               tabel_koleksi.genus, tabel_koleksi.spesies, tabel_koleksi.deskripsi, tabel_koleksi.file_gambar,
               tabel_koleksi.tahun_perolehan, kategori.nama_kategori
        FROM tabel_koleksi
        INNER JOIN kategori ON tabel_koleksi.id_kategori_fk = kategori.id_kategori
        WHERE tabel_koleksi.kode_singkat = ?
        LIMIT 1";
$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param($stmt, "s", $kode);
mysqli_stmt_execute($stmt);
$d = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// --- PENYESUAIAN METADATA GEOSPASIAL SEBARAN ADAS ---
if ($d && (stripos($d["kode_singkat"], "gis") !== false || stripos($d["judul_koleksi"], "Sebaran Adas") !== false)) {
    $d["nomor_inventaris"] = $d["nomor_inventaris"] ?: "BO-GIS-0001";
    $d["nama_kategori"]    = "Geospasial";
    $d["nama_ilmiah"]      = "Foeniculum vulgare Mill.";
    $d["ordo"]             = "Apiales";
    $d["famili"]           = "Apiaceae";
    $d["genus"]            = "Foeniculum";
    $d["spesies"]          = "Foeniculum vulgare";
    $d["penemu"]           = "Philip Miller";
    $d["tahun_perolehan"]  = $d["tahun_perolehan"] ?: "2020";
    $d["deskripsi"]        = "Pemetaan lokasi dan persebaran koleksi Adas (Foeniculum vulgare Mill.) yang tumbuh di habitat dataran tinggi dan pegunungan yang sejuk. Titik koleksi spesimen tercatat di area pegunungan Jawa Barat (sekitar Sumedang-Bandung, 6.80° S, 107.85° E) dan Jawa Timur (sekitar Tengger, Malang-Pasuruan, 7.98° S, 112.95° E).";
}

$judul_halaman = $d ? $d["judul_koleksi"] : "Detail Koleksi";
$tanpa_breadcrumb = true;   // breadcrumb ditulis sendiri di halaman ini
include "layout/header.php";
?>
<?php if (!$sudah_login) { ?>
<style>
/* Pengunjung yang belum masuk tidak mendapat hasil cetak (Ctrl+P) */
@media print {
  main { display: none !important; }
  body::before { content: "Cetak dan unduh PDF hanya tersedia untuk anggota yang sudah masuk."; display: block; padding: 40px; font-size: 16pt; }
}
</style>
<?php } ?>
<main>
<section>
<?php if (!$d) { ?>
<h2>Koleksi tidak ditemukan</h2>
<p>Koleksi dengan kode tersebut tidak ada di repositori.</p>
<a class="btn btn-alt" href="katalog.php">&larr; Kembali ke Katalog</a>
<?php } else {
  $meta = [
    "Nomor Inventaris" => $d["nomor_inventaris"],
    "Kategori Koleksi" => $d["nama_kategori"],
    "Nama Ilmiah"      => $d["nama_ilmiah"],
    "Kerajaan"         => "Plantae",
    "Ordo"             => $d["ordo"],
    "Famili"           => $d["famili"],
    "Genus"            => $d["genus"],
    "Spesies"          => $d["spesies"],
    "Penemu"           => $d["penemu"],
    "Tahun Perolehan"  => $d["tahun_perolehan"]
  ];
?>
<?php if (isset($_SESSION["role"]) && $_SESSION["role"] === "pengurus") {
  if (empty($_SESSION["csrf"])) { $_SESSION["csrf"] = bin2hex(random_bytes(16)); } ?>
<form class="form-hapus" method="POST" action="hapus_koleksi.php"
      onsubmit="return confirm('Hapus koleksi ini secara permanen?');">
<input type="hidden" name="csrf" value="<?php echo e($_SESSION["csrf"]); ?>">
<input type="hidden" name="kode" value="<?php echo e($d["kode_singkat"]); ?>">
<button type="submit" class="btn-hapus-ikon" title="Hapus koleksi" aria-label="Hapus koleksi">
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
</button>
</form>
<?php } ?>
<?php if (isset($_SESSION["role"]) && $_SESSION["role"] === "pengurus") { ?>
<a class="link-edit-ikon" href="edit_koleksi.php?kode=<?php echo urlencode($d["kode_singkat"]); ?>" title="Edit koleksi" aria-label="Edit koleksi">
<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
</a>
<?php } ?>
<p class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; <span><?php echo e($d["nama_kategori"]); ?></span> &gt; <span><?php echo e($d["judul_koleksi"]); ?></span></p>
<?php if (isset($_GET["diedit"]) && isset($_SESSION["role"]) && $_SESSION["role"] === "pengurus") { ?>
<div class="alert alert-sukses">Perubahan koleksi berhasil disimpan.</div>
<?php } ?>
<h2><?php echo e($d["judul_koleksi"]); ?></h2>
<p class="penemu">Penemu: <?php echo e($d["penemu"]); ?></p>

<div class="detail-atas">
<figure>
<img class="detail-img" src="<?php echo e(path_gambar($d["file_gambar"])); ?>" alt="<?php echo e($d["judul_koleksi"]); ?>">
<figcaption><?php echo e($d["judul_koleksi"]); ?></figcaption>
</figure>
<table>
<caption>Tabel Metadata Taksonomi</caption>
<tbody>
<?php foreach ($meta as $label => $nilai) { if ($nilai !== null && $nilai !== "") { ?>
<tr><th><?php echo e($label); ?></th><td><?php echo e($nilai); ?></td></tr>
<?php } } ?>
</tbody>
</table>
</div>

<h3>Deskripsi Singkat</h3>
<p><?php echo e($d["deskripsi"]); ?></p>

<div class="aksi">
<a class="btn" href="layanan.php?fitur=pdf&amp;id=<?php echo urlencode($d["kode_singkat"]); ?>">Unduh PDF Metadata</a>
<a class="btn" href="layanan.php?fitur=unduh&amp;id=<?php echo urlencode($d["kode_singkat"]); ?>">Download Foto</a>
<button type="button" class="btn" onclick="bagikan()">Bagikan</button>
</div>
<div id="panelBagikan" class="panel-bagikan" style="display:none">
<label for="linkBagikan">Link koleksi ini:</label>
<div class="baris-link">
<input type="text" id="linkBagikan" readonly onclick="this.select()">
<button type="button" onclick="salinLink()">Salin Link</button>
</div>
<div class="sosial">
<a id="shWa" class="btn btn-alt" href="#" target="_blank" rel="noopener">WhatsApp</a>
<a id="shTg" class="btn btn-alt" href="#" target="_blank" rel="noopener">Telegram</a>
</div>
<p id="infoSalin" class="info-salin"></p>
</div>
<div class="aksi">
<a class="btn btn-alt" href="katalog.php">&larr; Kembali ke Katalog</a>
<a class="btn btn-alt" href="index.php">Kembali ke Beranda</a>
</div>
<?php } ?>
</section>
</main>

<?php if ($d) { ?>
<script>
var judulKoleksi = <?php echo json_encode($d["judul_koleksi"]); ?>;
function bagikan(){
 var u = location.href;
 var t = encodeURIComponent("Koleksi Herbarium Bogoriense: " + judulKoleksi);
 var eu = encodeURIComponent(u);
 document.getElementById("linkBagikan").value = u;
 document.getElementById("shWa").href = "https://wa.me/?text=" + t + "%20" + eu;
 document.getElementById("shTg").href = "https://t.me/share/url?url=" + eu + "&text=" + t;
 var p = document.getElementById("panelBagikan");
 p.style.display = (p.style.display === "none") ? "block" : "none";
}
function salinLink(){
 var i = document.getElementById("linkBagikan");
 i.select();
 var info = document.getElementById("infoSalin");
 if (navigator.clipboard) {
  navigator.clipboard.writeText(i.value).then(function(){ info.textContent = "Link berhasil disalin."; });
 } else {
  document.execCommand("copy");
  info.textContent = "Link berhasil disalin.";
 }
}
</script>
<?php } ?>

<?php include "layout/footer.php"; ?>