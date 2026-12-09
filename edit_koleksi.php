<?php
/* ==========================================================
   edit_koleksi.php - Formulir ubah koleksi (Controller + Model)
   Alur: GET  ?kode=XXX -> ambil data lama -> tampilkan formulir terisi
         POST           -> validasi & sanitasi -> UPDATE tabel_koleksi -> redirect ke detail.php
   ========================================================== */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "service/database.php";   // menghasilkan $koneksi

/* ---------- 1. Pengamanan sesi: hanya pengurus ---------- */
if (!isset($_SESSION["role"])) {
    $_SESSION["tujuan"] = "katalog.php";
    header("Location: layanan.php");
    exit;
}
$boleh = ($_SESSION["role"] === "pengurus");
if (!$boleh) { http_response_code(403); }
if (empty($_SESSION["csrf"])) { $_SESSION["csrf"] = bin2hex(random_bytes(16)); }

/* ---------- 2. Ambil koleksi yang akan diedit ---------- */
$kode = (isset($_GET["kode"]) && is_string($_GET["kode"])) ? bersihkan($_GET["kode"]) : "";
$lama = null;
if ($boleh && $kode !== "" && preg_match('/^[A-Za-z0-9_-]{2,30}$/', $kode)) {
    $q = mysqli_prepare($koneksi, "SELECT kode_singkat, nomor_inventaris, judul_koleksi, id_kategori_fk, nama_ilmiah,
            penemu, ordo, famili, genus, spesies, tahun_perolehan, deskripsi, file_gambar
            FROM tabel_koleksi WHERE kode_singkat = ? LIMIT 1");
    mysqli_stmt_bind_param($q, "s", $kode);
    mysqli_stmt_execute($q);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($q));
    mysqli_stmt_close($q);
}

$daftarKategori = [];
$rk = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori ASC");
while ($row = mysqli_fetch_assoc($rk)) { $daftarKategori[$row["id_kategori"]] = $row["nama_kategori"]; }

$errors = [];
$kolom = ["nomor_inventaris", "judul_koleksi", "id_kategori_fk", "nama_ilmiah", "penemu",
          "ordo", "famili", "genus", "spesies", "tahun_perolehan", "deskripsi"];
$in = [];
foreach ($kolom as $f) { $in[$f] = ($lama && $lama[$f] !== null) ? (string)$lama[$f] : ""; }

/* ---------- 3. Proses POST: sanitasi, validasi, UPDATE ---------- */
if ($boleh && $lama && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ubah_koleksi"])) {

    foreach ($kolom as $f) {
        $in[$f] = (isset($_POST[$f]) && is_string($_POST[$f])) ? bersihkan($_POST[$f]) : "";
    }

    if (!hash_equals($_SESSION["csrf"], isset($_POST["csrf"]) && is_string($_POST["csrf"]) ? $_POST["csrf"] : "")) {
        $errors[] = "Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.";
    }
    if ($in["judul_koleksi"] === "" || mb_strlen($in["judul_koleksi"]) > 150) {
        $errors[] = "Judul koleksi wajib diisi (maksimal 150 karakter).";
    }
    if (!isset($daftarKategori[$in["id_kategori_fk"]])) {
        $errors[] = "Pilih kategori koleksi yang valid.";
    }
    if ($in["tahun_perolehan"] !== "" && (!ctype_digit($in["tahun_perolehan"]) || (int)$in["tahun_perolehan"] < 1500 || (int)$in["tahun_perolehan"] > (int)date("Y"))) {
        $errors[] = "Tahun perolehan harus berupa tahun yang valid (1500 - " . date("Y") . ").";
    }
    if ($in["deskripsi"] === "") {
        $errors[] = "Deskripsi singkat wajib diisi.";
    }

    // Foto baru (opsional). Bila kosong, foto lama dipertahankan.
    $fotoLama = $lama["file_gambar"];
    $namaFile = $fotoLama;
    $fotoBaru = false;
    if (!$errors && isset($_FILES["file_gambar"]) && $_FILES["file_gambar"]["error"] !== UPLOAD_ERR_NO_FILE) {
        $fl = $_FILES["file_gambar"];
        $ekstOk = ["jpg" => "image/jpeg", "jpeg" => "image/jpeg", "png" => "image/png", "webp" => "image/webp"];
        $ekst = strtolower(pathinfo($fl["name"], PATHINFO_EXTENSION));
        if ($fl["error"] !== UPLOAD_ERR_OK) {
            $errors[] = "Gagal mengunggah gambar (kode error " . (int)$fl["error"] . ").";
        } elseif ($fl["size"] > 2 * 1024 * 1024) {
            $errors[] = "Ukuran gambar maksimal 2 MB.";
        } elseif (!isset($ekstOk[$ekst]) || @getimagesize($fl["tmp_name"]) === false
                  || (new finfo(FILEINFO_MIME_TYPE))->file($fl["tmp_name"]) !== $ekstOk[$ekst]) {
            $errors[] = "Gambar harus berformat JPG, PNG, atau WEBP yang valid.";
        } else {
            $namaBaru = strtolower($lama["kode_singkat"]) . "_" . time() . "." . $ekst;
            if (!is_dir(__DIR__ . "/images")) { mkdir(__DIR__ . "/images", 0755, true); }
            if (move_uploaded_file($fl["tmp_name"], __DIR__ . "/images/" . $namaBaru)) {
                $namaFile = $namaBaru;
                $fotoBaru = true;
            } else {
                $errors[] = "Gambar tidak dapat disimpan ke folder images/.";
            }
        }
    }

    if (!$errors) {
        $nul = function ($v) { return $v === "" ? null : $v; };
        $inv = $nul($in["nomor_inventaris"]); $ilm = $nul($in["nama_ilmiah"]); $pen = $nul($in["penemu"]);
        $ord = $nul($in["ordo"]);             $fam = $nul($in["famili"]);      $gen = $nul($in["genus"]);
        $spe = $nul($in["spesies"]);          $thn = $nul($in["tahun_perolehan"]);
        $idk = (int)$in["id_kategori_fk"];

        $sqlUp = "UPDATE tabel_koleksi
                  SET nomor_inventaris = ?, judul_koleksi = ?, id_kategori_fk = ?, nama_ilmiah = ?, penemu = ?,
                      ordo = ?, famili = ?, genus = ?, spesies = ?, tahun_perolehan = ?, deskripsi = ?, file_gambar = ?
                  WHERE kode_singkat = ? LIMIT 1";
        $stUp = mysqli_prepare($koneksi, $sqlUp);
        mysqli_stmt_bind_param($stUp, "ssissssssssss",
            $inv, $in["judul_koleksi"], $idk, $ilm, $pen, $ord, $fam, $gen, $spe, $thn,
            $in["deskripsi"], $namaFile, $lama["kode_singkat"]);

        if (mysqli_stmt_execute($stUp)) {
            mysqli_stmt_close($stUp);

            // Hapus foto lama hanya bila hasil unggahan koleksi ini dan tidak dipakai koleksi lain
            if ($fotoBaru && $fotoLama) {
                $nama = basename($fotoLama);
                if (strpos($nama, strtolower($lama["kode_singkat"]) . "_") === 0) {
                    $cek = mysqli_prepare($koneksi, "SELECT COUNT(id_koleksi) FROM tabel_koleksi WHERE file_gambar = ?");
                    mysqli_stmt_bind_param($cek, "s", $fotoLama);
                    mysqli_stmt_execute($cek);
                    $dipakai = mysqli_fetch_row(mysqli_stmt_get_result($cek))[0];
                    mysqli_stmt_close($cek);
                    $jalur = __DIR__ . "/images/" . $nama;
                    if ((int)$dipakai === 0 && is_file($jalur)) { @unlink($jalur); }
                }
            }

            $_SESSION["csrf"] = bin2hex(random_bytes(16));
            header("Location: detail.php?kode=" . urlencode($lama["kode_singkat"]) . "&diedit=1");   // Post/Redirect/Get
            exit;
        }
        $errors[] = "Gagal memperbarui database: " . mysqli_stmt_error($stUp);
        mysqli_stmt_close($stUp);
        if ($fotoBaru) { @unlink(__DIR__ . "/images/" . $namaFile); }   // batalkan foto baru
    }
}

/* ---------- 4. Tampilan (View) ---------- */
$judul_halaman = "Edit Koleksi";
$tanpa_breadcrumb = true;
include "layout/header.php";
?>
<main>
<section>
<p class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; <span>Edit Koleksi</span></p>

<?php if (!$boleh) { ?>
<h2>Akses Ditolak</h2>
<address class="pesan-gagal"><strong>Akses Ditolak: Fitur Khusus Pengurus</strong></address>
<p>Mengedit koleksi hanya dapat dilakukan oleh akun dengan peran pengurus.</p>
<div class="aksi"><a class="btn" href="katalog.php">&larr; Kembali ke Katalog</a></div>

<?php } elseif (!$lama) { ?>
<h2>Koleksi tidak ditemukan</h2>
<p>Koleksi dengan kode tersebut tidak ada di repositori.</p>
<div class="aksi"><a class="btn" href="katalog.php">&larr; Kembali ke Katalog</a></div>

<?php } else { ?>
<h2>Edit Koleksi: <?php echo e($lama["kode_singkat"]); ?></h2>
<p>Ubah data yang diperlukan. Kolom bertanda <span class="tanda-wajib">*</span> wajib diisi.</p>

<?php if ($errors) { ?>
<div class="alert alert-error">
<strong>Perubahan belum tersimpan:</strong>
<ul>
<?php foreach ($errors as $er) { echo "<li>" . e($er) . "</li>"; } ?>
</ul>
</div>
<?php } ?>

<form class="formulir" action="edit_koleksi.php?kode=<?php echo urlencode($lama["kode_singkat"]); ?>" method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?php echo e($_SESSION["csrf"]); ?>">
<input type="hidden" name="ubah_koleksi" value="1">

<fieldset>
<legend><strong>Identitas Koleksi</strong></legend>
<div class="field">
<label for="kode_singkat">Kode Singkat (tidak dapat diubah)</label>
<input type="text" id="kode_singkat" value="<?php echo e($lama["kode_singkat"]); ?>" readonly disabled>
</div>
<div class="field">
<label for="nomor_inventaris">Nomor Inventaris</label>
<input type="text" id="nomor_inventaris" name="nomor_inventaris" maxlength="50" value="<?php echo e($in["nomor_inventaris"]); ?>">
</div>
<div class="field">
<label for="judul_koleksi">Judul Koleksi <span class="tanda-wajib">*</span></label>
<input type="text" id="judul_koleksi" name="judul_koleksi" required maxlength="150" value="<?php echo e($in["judul_koleksi"]); ?>">
</div>
<div class="field">
<label for="id_kategori_fk">Kategori Koleksi <span class="tanda-wajib">*</span></label>
<select id="id_kategori_fk" name="id_kategori_fk" required>
<option value="">-- Pilih Kategori --</option>
<?php foreach ($daftarKategori as $id => $nama) { ?>
<option value="<?php echo (int)$id; ?>" <?php if ((string)$in["id_kategori_fk"] === (string)$id) echo "selected"; ?>><?php echo e($nama); ?></option>
<?php } ?>
</select>
</div>
</fieldset>

<fieldset>
<legend><strong>Taksonomi</strong></legend>
<div class="field"><label for="nama_ilmiah">Nama Ilmiah</label>
<input type="text" id="nama_ilmiah" name="nama_ilmiah" maxlength="150" value="<?php echo e($in["nama_ilmiah"]); ?>"></div>
<div class="field"><label for="ordo">Ordo</label>
<input type="text" id="ordo" name="ordo" maxlength="80" value="<?php echo e($in["ordo"]); ?>"></div>
<div class="field"><label for="famili">Famili</label>
<input type="text" id="famili" name="famili" maxlength="80" value="<?php echo e($in["famili"]); ?>"></div>
<div class="field"><label for="genus">Genus</label>
<input type="text" id="genus" name="genus" maxlength="80" value="<?php echo e($in["genus"]); ?>"></div>
<div class="field"><label for="spesies">Spesies</label>
<input type="text" id="spesies" name="spesies" maxlength="120" value="<?php echo e($in["spesies"]); ?>"></div>
<div class="field"><label for="penemu">Penemu</label>
<input type="text" id="penemu" name="penemu" maxlength="120" value="<?php echo e($in["penemu"]); ?>"></div>
<div class="field"><label for="tahun_perolehan">Tahun Perolehan</label>
<input type="number" id="tahun_perolehan" name="tahun_perolehan" min="1500" max="<?php echo date("Y"); ?>" value="<?php echo e($in["tahun_perolehan"]); ?>"></div>
</fieldset>

<fieldset>
<legend><strong>Deskripsi &amp; Gambar</strong></legend>
<div class="field">
<label for="deskripsi">Deskripsi Singkat <span class="tanda-wajib">*</span></label>
<textarea id="deskripsi" name="deskripsi" rows="5" required><?php echo e($in["deskripsi"]); ?></textarea>
</div>
<?php if (!empty($lama["file_gambar"])) { ?>
<div class="field">
<label>Foto saat ini</label>
<img class="detail-img" style="max-width:220px" src="<?php echo e(path_gambar($lama["file_gambar"])); ?>" alt="<?php echo e($lama["judul_koleksi"]); ?>">
</div>
<?php } ?>
<div class="field">
<label for="file_gambar">Ganti Foto (opsional, JPG/PNG/WEBP, maks. 2 MB)</label>
<input type="file" id="file_gambar" name="file_gambar" accept="image/jpeg,image/png,image/webp">
</div>
</fieldset>

<button type="submit">Simpan Perubahan</button>
<a class="btn btn-alt" href="detail.php?kode=<?php echo urlencode($lama["kode_singkat"]); ?>">Batal</a>
</form>
<?php } ?>
</section>
</main>

<?php include "layout/footer.php"; ?>