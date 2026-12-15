<?php
require "koneksi.php";

$user_id = $_SESSION["user_id"] ?? null;
$id = (int) ($_GET["id"] ?? 0);


$has_new_cols = false;
$check = $conn->query("SELECT COUNT(*) AS cnt FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='games' AND column_name='developer'");
if ($check && (int) $check->fetch_assoc()["cnt"] > 0) {
    $has_new_cols = true;
}

if ($has_new_cols) {
    $stmt = $conn->prepare("SELECT id, judul, deskripsi, harga, gambar, genre, developer, publisher, tanggal_rilis, spek_min, spek_rekomendasi FROM games WHERE id = ?");
} else {
    $stmt = $conn->prepare("SELECT id, judul, deskripsi, harga, gambar, genre, NULL AS developer, NULL AS publisher, NULL AS tanggal_rilis, NULL AS spek_min, NULL AS spek_rekomendasi FROM games WHERE id = ?");
}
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

$cover_klein = !empty($game["gambar"]) ? "../uploads/" . htmlspecialchars($game["gambar"]) : "";

$screenshots = [];
for ($i = 1; $i <= 6; $i++) {
    $s_path = __DIR__ . "/../uploads/screenshots/" . $judul_slug . "-" . $i . ".jpg";
    if ($judul_slug !== "" && file_exists($s_path)) {
        $screenshots[] = "../uploads/screenshots/" . $judul_slug . "-" . $i . ".jpg";
    }
}


$stmt = $conn->prepare("SELECT id, judul, harga, gambar FROM games WHERE id != ? ORDER BY id DESC LIMIT 4");
$stmt->bind_param("i", $id);
$stmt->execute();
$game_lain = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);


$stmt = $conn->prepare("SELECT id FROM library WHERE user_id = ? AND game_id = ?");
if ($user_id !== null) {
    $stmt->bind_param("ii", $user_id, $id);
    $stmt->execute();
    $sudah_punya = $stmt->get_result()->num_rows > 0;
} else {
    $sudah_punya = false;
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($game["judul"]) ?> - Game Vault</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">
<?php include "navbar.php"; ?>

<div class="container py-4">
  <!-- Banner lebar -->
  <?php if ($cover_banner): ?>
  <div class="banner mb-4">
    <img src="<?= $cover_banner ?>" class="banner-img" alt="">
  </div>
  <?php endif; ?>

  <div class="row g-4">
    <!-- Kiri: cover kecil + judul + developer + deskripsi -->
    <div class="col-lg-8">
      <div class="game-info mb-4">
        <div class="d-flex align-items-start gap-3">
          <?php if ($cover_klein): ?>
            <img src="<?= $cover_klein ?>" class="cover-klein" alt="">
          <?php endif; ?>
          <div>
            <?php if (!empty($game["developer"])): ?>
              <span class="badge bg-secondary text-uppercase small"><?= htmlspecialchars($game["developer"]) ?></span>
            <?php endif; ?>
            <h1><?= htmlspecialchars($game["judul"]) ?></h1>
            <?php if (!empty($game["publisher"])): ?>
              <p class="text-muted small">Publisher: <?= htmlspecialchars($game["publisher"]) ?></p>
            <?php endif; ?>
            <?php if (!empty($game["tanggal_rilis"])): ?>
              <p class="text-muted small">Rilis: <?= htmlspecialchars($game["tanggal_rilis"]) ?></p>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <?php if (!empty($game["deskripsi"])): ?>
      <div class="section-box mb-4">
        <h5 class="section-title mb-2">Deskripsi</h5>
        <hr class="section-divider">
        <div class="section-content" id="deskripsiBox">
          <?= nl2br(htmlspecialchars($game["deskripsi"])) ?>
          <?php if (strlen($game["deskripsi"]) > 300): ?>
            <span class="deskripsi-sembunyi" id="deskripsiSembunyi" style="display:none;"><?= nl2br(htmlspecialchars($game["deskripsi"])) ?></span>
            <a href="#" class="btn-readmore" id="btnReadMore" onclick="toggleDeskripsi(); return false;">Baca selengkapnya</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if (!empty($screenshots)): ?>
      <div class="section-box mb-4">
        <h5 class="section-title mb-2">Screenshot</h5>
        <hr class="section-divider">
        <div class="section-content" id="carouselScreenshots" class="carousel slide" data-bs-ride="carousel">
          <div class="carousel-inner">
            <?php foreach ($screenshots as $idx => $ss): ?>
              <div class="carousel-item<?= $idx === 0 ? " active" : "" ?>">
                <img src="<?= $ss ?>" class="d-block w-100 screenshot-img" alt="Screenshot <?= $idx + 1 ?>">
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($screenshots) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#carouselScreenshots" data-bs-slide="prev">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Sebelumnya</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#carouselScreenshots" data-bs-slide="next">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Selanjutnya</span>
            </button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Kanan: harga + beli + Details + System requirements -->
    <div class="col-lg-4">
      <div class="sticky-top" style="top: 70px;">
        <!-- Kotak harga -->
        <div class="card mb-4">
          <div class="card-body">
            <h5 class="card-title mb-2">Harga</h5>
            <h3 class="text-primary mb-3">Rp <?= number_format($game["harga"], 0, ",", ".") ?></h3>
            <?php if ($sudah_punya): ?>
              <div class="alert alert-success mb-0">Kamu sudah memiliki game ini.</div>
            <?php else: ?>
              <form method="post" action="beli.php"
                    onsubmit="return confirm('Yakin mau beli game ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="game_id" value="<?= $game["id"] ?>">
                <button class="btn btn-success w-100">Beli Sekarang</button>
              </form>
              <?php if (!in_array($game["id"], $_SESSION["cart"] ?? [], true)): ?>
                <a href="keranjang.php?action=tambah&id=<?= $game["id"] ?>" class="btn btn-outline-primary w-100 mt-2">+ Tambah ke Keranjang</a>
              <?php else: ?>
                <span class="badge bg-info text-dark w-100 d-block">Di Keranjang</span>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>

        <!-- Details -->
        <?php if (!empty($game["developer"]) || !empty($game["publisher"]) || !empty($game["tanggal_rilis"]) || !empty($game["genre"])): ?>
        <div class="section-box mb-4">
          <h5 class="section-title mb-2">Details</h5>
          <hr class="section-divider">
          <div class="section-content">
            <table class="table table-borderless small">
              <?php if (!empty($game["developer"])): ?>
                <tr><td>Developer</td><td class="text-end"><?= htmlspecialchars($game["developer"]) ?></td></tr>
              <?php endif; ?>
              <?php if (!empty($game["publisher"])): ?>
                <tr><td>Publisher</td><td class="text-end"><?= htmlspecialchars($game["publisher"]) ?></td></tr>
              <?php endif; ?>
              <?php if (!empty($game["tanggal_rilis"])): ?>
                <tr><td>Tanggal Rilis</td><td class="text-end"><?= htmlspecialchars($game["tanggal_rilis"]) ?></td></tr>
              <?php endif; ?>
              <?php if (!empty($game["genre"])): ?>
                <tr><td>Genre</td><td class="text-end"><?= htmlspecialchars($game["genre"]) ?></td></tr>
              <?php endif; ?>
            </table>
          </div>
        </div>
        <?php endif; ?>

        <!-- System requirements -->
        <?php if (!empty($game["spek_min"]) || !empty($game["spek_rekomendasi"])): ?>
        <div class="section-box mb-4">
          <h5 class="section-title mb-2">System Requirements</h5>
          <hr class="section-divider">
          <div class="section-content">
            <ul class="nav nav-tabs" id="spekTab" role="tablist">
              <?php if (!empty($game["spek_min"])): ?>
                <li class="nav-item" role="presentation">
                  <button class="nav-link<?= empty($game["spek_rekomendasi"]) ? " active" : "" ?>" id="tab-min" data-bs-toggle="tab" data-bs-target="#spek-min" type="button">Minimum</button>
                </li>
              <?php endif; ?>
              <?php if (!empty($game["spek_rekomendasi"])): ?>
                <li class="nav-item" role="presentation">
                  <button class="nav-link<?= empty($game["spek_min"]) ? " active" : "" ?>" id="tab-rec" data-bs-toggle="tab" data-bs-target="#spek-rec" type="button">Recommended</button>
                </li>
              <?php endif; ?>
            </ul>
            <div class="tab-content mt-3">
              <?php if (!empty($game["spek_min"])): ?>
                <div class="tab-pane fade<?= empty($game["spek_rekomendasi"]) ? " show active" : "" ?>" id="spek-min">
                  <?= nl2br(htmlspecialchars($game["spek_min"])) ?>
                </div>
              <?php endif; ?>
              <?php if (!empty($game["spek_rekomendasi"])): ?>
                <div class="tab-pane fade<?= empty($game["spek_min"]) ? " show active" : "" ?>" id="spek-rec">
                  <?= nl2br(htmlspecialchars($game["spek_rekomendasi"])) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Game lain -->
  <?php if (!empty($game_lain)): ?>
  <div class="row g-3 mb-5">
    <div class="col-12">
      <h4 class="mb-3">Game Lainnya</h4>
    </div>
    <?php foreach ($game_lain as $gl): ?>
      <div class="col-6 col-lg-3">
        <div class="card h-100 shadow-sm">
          <?php if (!empty($gl["gambar"])): ?>
            <img src="../uploads/<?= htmlspecialchars($gl["gambar"]) ?>"
                 class="card-img-top" alt=""
                 onerror="this.outerHTML='<div class=&quot;cover-kosong&quot;>🎮</div>'">
          <?php else: ?>
          <div class="cover-kosong">🎮</div>
          <?php endif; ?>
          <div class="card-body">
            <h5 class="card-title"><a href="detail.php?id=<?= (int) $gl["id"] ?>" class="stretched-link"><?= htmlspecialchars($gl["judul"]) ?></a></h5>
            <p class="fw-bold"><?= rupiah($gl["harga"]) ?></p>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<footer class="bg-dark text-center py-4 mb-0">
  <p class="text-muted mb-0">&copy; 2026 Game Vault. All rights reserved.</p>
</footer>

<script>
function toggleDeskripsi() {
  const sembunyi = document.getElementById('deskripsiSembunyi');
  const btn = document.getElementById('btnReadMore');
  if (sembunyi && btn) {
    if (sembunyi.style.display === 'none') {
      sembunyi.style.display = 'inline';
      btn.textContent = 'Baca lebih sedikit';
    } else {
      sembunyi.style.display = 'none';
      btn.textContent = 'Baca selengkapnya';
    }
  }
}
</script>
</body>
</html>
