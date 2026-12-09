<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$judul_halaman = "Beranda";
include "service/database.php";   // koneksi terpusat -> $koneksi
include "layout/header.php";

// Koleksi unggulan: 3 koleksi pertama dari database (kolom eksplisit + JOIN + ORDER BY + LIMIT)
$sqlUnggulan = "SELECT tabel_koleksi.kode_singkat, tabel_koleksi.judul_koleksi, tabel_koleksi.deskripsi,
                       tabel_koleksi.file_gambar, kategori.nama_kategori
                FROM tabel_koleksi
                INNER JOIN kategori ON tabel_koleksi.id_kategori_fk = kategori.id_kategori
                ORDER BY tabel_koleksi.id_koleksi ASC
                LIMIT 3";
$unggulan = mysqli_query($koneksi, $sqlUnggulan);

// Statistik dinamis (dihitung langsung dari database)
$jumlahKoleksi  = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(id_koleksi) FROM tabel_koleksi"))[0];
$jumlahKategori = mysqli_fetch_row(mysqli_query($koneksi, "SELECT COUNT(id_kategori) FROM kategori"))[0];
?>

<main>
<section class="hero">
<h2>Selamat Datang di Repositori Digital Herbarium Bogoriense - BRIN</h2>
<p class="hero-sub">Repositori Keanekaragaman Hayati &amp; Taksonomi Flora Nusantara</p>
<div class="hero-isi">
<img src="images/foto gedung.JPG" alt="Foto gedung Herbarium Bogoriense">
<div>
<h3>Sejarah Museum</h3>
<p>Didirikan pada tahun 1844 oleh botanikus Justus Karl Hasskarl, Herbarium Bogoriense merupakan museum dan arsip spesimen botani terbesar di Asia Tenggara serta tertua ke-3 di dunia. Kami menyimpan <em>type specimens</em> dan dokumentasi sejarah eksplorasi botani sejak abad ke-19.</p>
<h3>Visi</h3>
<p>Menjadikan platform digital Herbarium Bogoriense sebagai ruang repositori keanekaragaman hayati, kumpulan narasi di balik eksplorasi flora bersejarah, dan menyuarakan kembali kekayaan taksonomi tumbuhan Nusantara ke dalam peradaban dan penelitian global.</p>
</div>
</div>
</section>

<div class="stats">
<div class="stat"><strong>2+ Juta</strong><span>Spesimen Botani</span></div>
<div class="stat"><strong><?php echo (int)$jumlahKoleksi; ?></strong><span>Koleksi Terdigitalisasi</span></div>
<div class="stat"><strong><?php echo (int)$jumlahKategori; ?></strong><span>Kategori Utama</span></div>
</div>

<section id="koleksi">
<h2>Koleksi Unggulan</h2>
<p>Arahkan kursor ke foto untuk melihat penjelasan singkat.</p>
<div class="grid grid-3">
<?php while ($u = mysqli_fetch_assoc($unggulan)) { ?>
<article>
<div class="foto-hover">
<img src="<?php echo e(path_gambar($u["file_gambar"])); ?>" alt="<?php echo e($u["judul_koleksi"]); ?>">
<span class="deskripsi"><?php echo e(mb_strimwidth((string)$u["deskripsi"], 0, 160, "...")); ?></span>
</div>
<h4><?php echo e($u["judul_koleksi"]); ?></h4>
<a class="btn" href="detail.php?kode=<?php echo urlencode($u["kode_singkat"]); ?>">Lihat Detail</a>
</article>
<?php } ?>
</div>
<a class="btn btn-alt" href="katalog.php">Lihat Semua Katalog &rarr;</a>
</section>

<section id="kontak">
<h2>Lokasi &amp; Informasi Layanan</h2>
<address>
<strong>Herbarium Bogoriense - BRIN</strong><br>
Kawasan Sains K.H. Ramli (Cibinong Science Center)<br>
Jl. Raya Jakarta-Bogor Km. 46, Cibinong, Bogor, Jawa Barat, Indonesia
</address>
<iframe src="https://maps.google.com/maps?q=Herbarium+Bogoriense+Cibinong&amp;t=&amp;z=15&amp;ie=UTF8&amp;iwloc=&amp;output=embed" width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
</section>
</main>

<?php include "layout/footer.php"; ?>