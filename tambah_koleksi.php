<?php
/* ==========================================================
   tambah_koleksi.php - Formulir entri koleksi baru (Controller + Model)
   Alur: GET  -> tampilkan formulir
         POST -> validasi & sanitasi -> INSERT INTO tabel_koleksi -> redirect ke katalog.php
   ========================================================== */
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "service/database.php";   // menghasilkan $koneksi

/* ---------- 1. Pengamanan sesi: hanya pengurus yang boleh menambah koleksi ---------- */
$sudah_login    = isset($_SESSION["role"]);
$role_diizinkan = ["pengurus"];
$boleh          = $sudah_login && in_array($_SESSION["role"], $role_diizinkan, true);

if (!$sudah_login) {
    // Belum masuk: simpan tujuan, arahkan ke halaman masuk. Setelah login kembali ke sini.
    $_SESSION["tujuan"] = "tambah_koleksi.php";
    header("Location: layanan.php");
    exit;
}
if (!$boleh) {
    http_response_code(403);   // sudah masuk, tetapi bukan pengurus
}

if (empty($_SESSION["csrf"])) { $_SESSION["csrf"] = bin2hex(random_bytes(16)); }

/* ---------- 2. Data pendukung: daftar kategori untuk <select> ---------- */
$daftarKategori = [];
$rk = mysqli_query($koneksi, "SELECT id_kategori, nama_kategori FROM kategori ORDER BY id_kategori ASC");
while ($row = mysqli_fetch_assoc($rk)) { $daftarKategori[$row["id_kategori"]] = $row["nama_kategori"]; }

$errors = [];
$in = [
    "kode_singkat" => "", "nomor_inventaris" => "", "judul_koleksi" => "", "id_kategori_fk" => "",
    "nama_ilmiah" => "", "penemu" => "", "ordo" => "", "famili" => "", "genus" => "",
    "spesies" => "", "tahun_perolehan" => "", "deskripsi" => ""
];

/* ---------- 3. Tangkap masukan POST, sanitasi, validasi, lalu INSERT ---------- */
if ($boleh && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["simpan_koleksi"])) {

    // Sanitasi: trim + buang tag HTML dari setiap kolom
    foreach ($in as $f => $v) {
        $in[$f] = (isset($_POST[$f]) && is_string($_POST[$f])) ? bersihkan($_POST[$f]) : "";
    }

    // Validasi
    if (!hash_equals($_SESSION["csrf"], isset($_POST["csrf"]) && is_string($_POST["csrf"]) ? $_POST["csrf"] : "")) {
        $errors[] = "Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.";
    }
    if ($in["kode_singkat"] === "" || !preg_match('/^[A-Za-z0-9_-]{2,30}$/', $in["kode_singkat"])) {
        $errors[] = "Kode singkat wajib diisi (2-30 karakter: huruf, angka, - atau _).";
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

    // Kode singkat tidak boleh kembar
    if (!$errors) {
        $cek = mysqli_prepare($koneksi, "SELECT id_koleksi FROM tabel_koleksi WHERE kode_singkat = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $in["kode_singkat"]);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        if (mysqli_stmt_num_rows($cek) > 0) { $errors[] = "Kode singkat sudah dipakai koleksi lain."; }
        mysqli_stmt_close($cek);
    }

    // Unggah foto (opsional)
    $namaFile = null;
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
            $namaFile = strtolower($in["kode_singkat"]) . "_" . time() . "." . $ekst;
            if (!is_dir(__DIR__ . "/images")) { mkdir(__DIR__ . "/images", 0755, true); }
            if (!move_uploaded_file($fl["tmp_name"], __DIR__ . "/images/" . $namaFile)) {
                $errors[] = "Gambar tidak dapat disimpan ke folder images/.";
                $namaFile = null;
            }
        }
    }

    // INSERT INTO (prepared statement: nilai dikirim terpisah dari SQL)
    if (!$errors) {
        $nul = function ($v) { return $v === "" ? null : $v; };   // kolom opsional kosong -> NULL
        $inv = $nul($in["nomor_inventaris"]); $ilm = $nul($in["nama_ilmiah"]); $pen = $nul($in["penemu"]);
        $ord = $nul($in["ordo"]);             $fam = $nul($in["famili"]);      $gen = $nul($in["genus"]);
        $spe = $nul($in["spesies"]);          $thn = $nul($in["tahun_perolehan"]);
        $idk = (int)$in["id_kategori_fk"];

        $sqlIns = "INSERT INTO tabel_koleksi
                   (kode_singkat, nomor_inventaris, judul_koleksi, id_kategori_fk, nama_ilmiah, penemu,
                    ordo, famili, genus, spesies, tahun_perolehan, deskripsi, file_gambar)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stIns = mysqli_prepare($koneksi, $sqlIns);
        mysqli_stmt_bind_param($stIns, "sssisssssssss",
            $in["kode_singkat"], $inv, $in["judul_koleksi"], $idk, $ilm, $pen,
            $ord, $fam, $gen, $spe, $thn, $in["deskripsi"], $namaFile);

        if (mysqli_stmt_execute($stIns)) {
            mysqli_stmt_close($stIns);
            $_SESSION["csrf"] = bin2hex(random_bytes(16));
            header("Location: katalog.php?sukses=" . urlencode($in["kode_singkat"]));   // Post/Redirect/Get
            exit;
        }
        $errors[] = "Gagal menyimpan ke database: " . mysqli_stmt_error($stIns);
        mysqli_stmt_close($stIns);
        if ($namaFile !== null) { @unlink(__DIR__ . "/images/" . $namaFile); }   // batalkan foto yang terlanjur diunggah
    }
}

/* ---------- 4. Tampilan (View) ---------- */
$judul_halaman = "Tambah Koleksi";
$tanpa_breadcrumb = true;   // breadcrumb ditulis sendiri di halaman ini
include "layout/header.php";
?>
<main>
<section>
<p class="breadcrumb"><a href="index.php">Beranda</a> &gt; <a href="katalog.php">Katalog Koleksi</a> &gt; <span>Tambah Koleksi</span></p>

<?php if (!$boleh) { ?>
<h2>Akses Ditolak</h2>
<address class="pesan-gagal">
<strong>Akses Ditolak: Fitur Khusus Pengurus</strong>
</address>
<p>Menambah koleksi hanya dapat dilakukan oleh akun dengan peran pengurus. Anda masuk sebagai <strong><?php echo e($_SESSION["nama"] ?? ""); ?></strong> (<?php echo e($_SESSION["role"]); ?>).</p>
<div class="aksi">
<a class="btn" href="katalog.php">&larr; Kembali ke Katalog</a>
<a class="btn btn-alt" href="layanan.php?aksi=keluar">Keluar &amp; Ganti Akun</a>
</div>

<?php } else { ?>
<h2>Tambah Koleksi Baru</h2>
<p>Isi formulir berikut. Kolom bertanda <span class="tanda-wajib">*</span> wajib diisi. Data yang tersimpan akan langsung tampil di halaman katalog.</p>

<?php if ($errors) { ?>
<div class="alert alert-error">
<strong>Data belum tersimpan:</strong>
<ul>
<?php foreach ($errors as $er) { echo "<li>" . e($er) . "</li>"; } ?>
</ul>
</div>
<?php } ?>

<form class="formulir" action="tambah_koleksi.php" method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?php echo e($_SESSION["csrf"]); ?>">
<input type="hidden" name="simpan_koleksi" value="1">

<fieldset>
<legend><strong>Identitas Koleksi</strong></legend>
<div class="field">
<label for="kode_singkat">Kode Singkat <span class="tanda-wajib">*</span></label>
<input type="text" id="kode_singkat" name="kode_singkat" required maxlength="30" pattern="[A-Za-z0-9_\-]{2,30}" value="<?php echo e($in["kode_singkat"]); ?>" placeholder="Contoh: ADAS" title="Huruf, angka, - atau _ (2-30 karakter)">
</div>
<div class="field">
<label for="nomor_inventaris">Nomor Inventaris</label>
<input type="text" id="nomor_inventaris" name="nomor_inventaris" maxlength="50" value="<?php echo e($in["nomor_inventaris"]); ?>" placeholder="Contoh: BO-0001">
</div>
<div class="field">
<label for="judul_koleksi">Judul Koleksi <span class="tanda-wajib">*</span></label>
<input type="text" id="judul_koleksi" name="judul_koleksi" required maxlength="150" value="<?php echo e($in["judul_koleksi"]); ?>" placeholder="Contoh: Spesimen Herbarium Adas">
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
<div class="field">
<label for="nama_ilmiah">Nama Ilmiah</label>
<input type="text" id="nama_ilmiah" name="nama_ilmiah" maxlength="150" value="<?php echo e($in["nama_ilmiah"]); ?>" placeholder="Contoh: Foeniculum vulgare Mill.">
</div>
<div class="field">
<label for="ordo">Ordo</label>
<input type="text" id="ordo" name="ordo" maxlength="80" value="<?php echo e($in["ordo"]); ?>" placeholder="Contoh: Apiales">
</div>
<div class="field">
<label for="famili">Famili</label>
<input type="text" id="famili" name="famili" maxlength="80" value="<?php echo e($in["famili"]); ?>" placeholder="Contoh: Apiaceae">
</div>
<div class="field">
<label for="genus">Genus</label>
<input type="text" id="genus" name="genus" maxlength="80" value="<?php echo e($in["genus"]); ?>" placeholder="Contoh: Foeniculum">
</div>
<div class="field">
<label for="spesies">Spesies</label>
<input type="text" id="spesies" name="spesies" maxlength="120" value="<?php echo e($in["spesies"]); ?>" placeholder="Contoh: Foeniculum vulgare">
</div>
<div class="field">
<label for="penemu">Penemu</label>
<input type="text" id="penemu" name="penemu" maxlength="120" value="<?php echo e($in["penemu"]); ?>" placeholder="Contoh: Philip Miller">
</div>
<div class="field">
<label for="tahun_perolehan">Tahun Perolehan</label>
<input type="number" id="tahun_perolehan" name="tahun_perolehan" min="1500" max="<?php echo date("Y"); ?>" value="<?php echo e($in["tahun_perolehan"]); ?>" placeholder="Contoh: 2020">
</div>
</fieldset>

<fieldset>
<legend><strong>Deskripsi &amp; Gambar</strong></legend>
<div class="field">
<label for="deskripsi">Deskripsi Singkat <span class="tanda-wajib">*</span></label>
<textarea id="deskripsi" name="deskripsi" rows="5" required placeholder="Uraian singkat tentang koleksi ini"><?php echo e($in["deskripsi"]); ?></textarea>
</div>
<div class="field">
<label for="file_gambar">Foto Koleksi (JPG/PNG/WEBP, maks. 2 MB)</label>
<input type="file" id="file_gambar" name="file_gambar" accept="image/jpeg,image/png,image/webp">
</div>
</fieldset>

<button type="submit">Simpan Koleksi</button>
<a class="btn btn-alt" href="katalog.php">Batal</a>
</form>
<?php } ?>
</section>
</main>

<?php include "layout/footer.php"; ?>