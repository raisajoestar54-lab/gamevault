<?php
require "koneksi.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$id = (int) ($_GET["id"] ?? 0);


$stmt = $conn->prepare("SELECT id, judul, deskripsi, harga, gambar, genre FROM games WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    die("Game tidak ditemukan.");
}


$judul_slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower((string) $game["judul"])), '-');
$slug_path = __DIR__ . "/../uploads/" . $judul_slug . ".jpg";
if ($judul_slug !== "" && file_exists($slug_path)) {
    $cover_banner = "../uploads/" . $judul_slug . ".jpg";
} else {
    $cover_banner = !empty($game["gambar"]) ? "../uploads/" . htmlspecialchars($game["gambar"]) : "";
}


$stmt = $conn->prepare("SELECT id FROM library WHERE user_id = ? AND game_id = ?");
$stmt->bind_param("ii", $user_id, $id);
$stmt->execute();
$sudah_punya = $stmt->get_result()->num_rows > 0;
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($game["judul"]) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">
<?php include "navbar.php"; ?>
<div class="container py-4" style="max-width: 700px;">
  <a href="index.php" class="btn btn-link px-0">&larr; Kembali</a>

  <div class="card shadow-sm mt-2">
    <?php if ($cover_banner): ?>
  <img src="<?= $cover_banner ?>"
       class="card-img-top" style="aspect-ratio:460/215; object-fit:cover;" alt="">
<?php endif; ?>
    <div class="card-body">
      <div><?= badge_genre($game["genre"]) ?></div>
      <h3><?= htmlspecialchars($game["judul"]) ?></h3>
      <p class="text-muted"><?= nl2br(htmlspecialchars($game["deskripsi"])) ?></p>
      <h4 class="mb-3 harga">Rp <?= number_format($game["harga"], 0, ",", ".") ?></h4>

      <?php if ($sudah_punya): ?>
        <div class="alert alert-success mb-0">Kamu sudah memiliki game ini.</div>
      <?php else: ?>
        <form method="post" action="beli.php"
              onsubmit="return confirm('Yakin mau beli game ini?')">
          <?= csrf_field() ?>
          <input type="hidden" name="game_id" value="<?= $game["id"] ?>">
          <button class="btn btn-success">Beli Sekarang</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>