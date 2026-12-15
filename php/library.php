<?php
require "koneksi.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare(
    "SELECT g.judul, g.deskripsi, g.gambar, l.tanggal_beli
     FROM library l
     JOIN games g ON g.id = l.game_id
     WHERE l.user_id = ?
     ORDER BY l.tanggal_beli DESC"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$hasil = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Library</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">

<?php include "navbar.php"; ?>

<div class="container py-4">
  <h4 class="mb-3">Library Saya</h4>

  <?php if ($hasil->num_rows === 0): ?>
    <div class="alert alert-info">Kamu belum punya game. <a href="index.php">Cari game</a></div>
  <?php else: ?>
    <div class="row g-3">
      <?php while ($g = $hasil->fetch_assoc()): ?>
        <div class="col-md-4">
          <div class="card h-100 shadow-sm">
            <?php if (!empty($g["gambar"])): ?>
              <img src="../uploads/<?= htmlspecialchars($g["gambar"]) ?>"
                   class="card-img-top" style="height:180px; object-fit:cover;" alt=""
                   onerror="this.outerHTML='<div class=&quot;cover-kosong&quot;>🎮</div>'">
            <?php else: ?>
            <div class="cover-kosong">🎮</div>
            <?php endif; ?>
            <div class="card-body">
              <h5 class="card-title"><?= htmlspecialchars($g["judul"]) ?></h5>
              <p class="card-text text-muted"><?= htmlspecialchars($g["deskripsi"]) ?></p>
            </div>
            <div class="card-footer bg-white text-muted small">
              Dibeli: <?= date("d M Y H:i", strtotime($g["tanggal_beli"])) ?>
            </div>
          </div>
        </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>
</div>
</body>
</html>