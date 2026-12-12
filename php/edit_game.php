<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
wajib_admin();

$id = (int) ($_GET["id"] ?? 0);

$stmt = $conn->prepare("SELECT id, judul, deskripsi, harga, gambar, genre FROM games WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    $_SESSION["flash_index"] = ["tipe" => "danger", "pesan" => "Game tidak ditemukan."];
    header("Location: index.php");
    exit;
}

$error = "";


$judul     = $game["judul"];
$deskripsi = $game["deskripsi"];
$harga     = $game["harga"];
$genre     = $game["genre"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_cek();

    $judul     = trim($_POST["judul"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $harga_in  = filter_var($_POST["harga"] ?? "", FILTER_VALIDATE_INT);
    $harga     = $_POST["harga"] ?? "";
    $genre     = genre_valid($_POST["genre"] ?? []);

    if ($judul === "" || $deskripsi === "") {
        $error = "Judul dan deskripsi wajib diisi.";
    } elseif ($harga_in === false || $harga_in < 0) {
        $error = "Harga harus berupa angka bulat, minimal 0.";
    } else {
        $up = simpan_gambar($_FILES["gambar"] ?? null);
        if ($up["error"] !== "") {
            $error = $up["error"];
        } else {
            
            $gambar_baru = $up["nama"] ?? $game["gambar"];

            try {
                $stmt = $conn->prepare("UPDATE games SET judul = ?, deskripsi = ?, harga = ?, gambar = ?, genre = ? WHERE id = ?");
                $stmt->bind_param("ssissi", $judul, $deskripsi, $harga_in, $gambar_baru, $genre, $id);
                $stmt->execute();
            } catch (mysqli_sql_exception $e) {
                hapus_gambar($up["nama"]); 
                $error = "Terjadi kesalahan sistem, perubahan tidak disimpan.";
            }

            if ($error === "") {
                if ($up["nama"] !== null) {
                    hapus_gambar($game["gambar"]); 
                }
                $_SESSION["flash_index"] = ["tipe" => "success", "pesan" => "Game \"" . $judul . "\" berhasil diperbarui."];
                header("Location: index.php");
                exit;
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
  <title>Edit Game</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 600px;">
  <a href="index.php" class="btn btn-link px-0">&larr; Kembali</a>
  <h4 class="mb-3">Edit Game</h4>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="panel">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label">Judul</label>
      <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($judul) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Deskripsi</label>
      <textarea name="deskripsi" class="form-control" rows="4" required><?= htmlspecialchars($deskripsi) ?></textarea>
    </div>
    <div class="mb-3">
      <label class="form-label">Harga (Rp)</label>
      <input type="number" name="harga" class="form-control" min="0" value="<?= htmlspecialchars((string) $harga) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Genre <span class="text-muted small">(boleh lebih dari satu; kosong = Lainnya)</span></label>
      <?= kotak_genre($genre) ?>
    </div>
    <div class="mb-3">
      <label class="form-label">Gambar (kosongkan kalau tidak mau mengganti)</label>
      <?php if (!empty($game["gambar"])): ?>
        <div class="mb-2">
          <img src="../uploads/<?= htmlspecialchars($game["gambar"]) ?>" alt="" style="max-height:120px; border-radius:6px;">
        </div>
      <?php endif; ?>
      <input type="file" name="gambar" class="form-control" accept="image/jpeg,image/png,image/webp">
      <div class="form-text">JPG, PNG, atau WEBP, maks 2 MB.</div>
    </div>
    <button class="btn btn-primary">Simpan Perubahan</button>
    <a href="index.php" class="btn btn-outline-secondary">Batal</a>
  </form>
</div>
</body>
</html>
