<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
wajib_admin(); 

$error = "";
$sukses = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_cek();

    $judul     = trim($_POST["judul"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $harga     = filter_var($_POST["harga"] ?? "", FILTER_VALIDATE_INT);
    $genre     = genre_valid($_POST["genre"] ?? []);

    if ($judul === "" || $deskripsi === "") {
        $error = "Judul dan deskripsi wajib diisi.";
    } elseif ($harga === false || $harga < 0) {
        $error = "Harga harus berupa angka bulat, minimal 0.";
    } else {
        
        $up = simpan_gambar($_FILES["gambar"] ?? null);
        if ($up["error"] !== "") {
            $error = $up["error"];
        } else {
            try {
                $stmt = $conn->prepare("INSERT INTO games (judul, deskripsi, harga, gambar, genre) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("ssiss", $judul, $deskripsi, $harga, $up["nama"], $genre);
                $stmt->execute();
                $sukses = "Game \"" . htmlspecialchars($judul) . "\" berhasil ditambahkan.";
            } catch (mysqli_sql_exception $e) {
                hapus_gambar($up["nama"]); 
                $error = "Terjadi kesalahan sistem, game tidak disimpan.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tambah Game</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 600px;">
  <a href="index.php" class="btn btn-link px-0">&larr; Kembali</a>
  <h4 class="mb-3">Tambah Game Baru</h4>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($sukses): ?>
    <div class="alert alert-success"><?= $sukses ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="panel">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label">Judul</label>
      <input type="text" name="judul" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Deskripsi</label>
      <textarea name="deskripsi" class="form-control" rows="4" required></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Harga (Rp)</label>
      <input type="number" name="harga" class="form-control" min="0" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Genre <span class="text-muted small">(boleh lebih dari satu; kosong = Lainnya)</span></label>
      <?= kotak_genre([]) ?>
    </div>
    <div class="mb-3">
      <label class="form-label">Gambar (opsional, JPG/PNG/WEBP, maks 2 MB)</label>
      <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>
    <button class="btn btn-primary">Simpan Game</button>
  </form>
</div>
</body>
</html>