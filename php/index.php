<?php
require "koneksi.php";

$user_id  = $_SESSION["user_id"] ?? null;
$is_admin = ($_SESSION["role"] ?? "") === "admin";


$flash = $_SESSION["flash_index"] ?? null;
unset($_SESSION["flash_index"]);


$notif_refund = ambil_notifikasi_refund($conn, (int) $user_id);


$q    = trim((string) ($_GET["q"] ?? ""));
$urut = (string) ($_GET["urut"] ?? "terbaru");


$urutan_sql = [
    "terbaru"  => "id DESC",
    "termurah" => "harga ASC, id DESC",
    "termahal" => "harga DESC, id DESC",
    "judul"    => "judul ASC",
];
if (!isset($urutan_sql[$urut])) {
    $urut = "terbaru";
}


$genre_pilih = [];
foreach ((array) ($_GET["genre"] ?? []) as $g) {
    if (is_string($g) && in_array($g, daftar_genre(), true) && !in_array($g, $genre_pilih, true)) {
        $genre_pilih[] = $g;
    }
}


$sql    = "SELECT id, judul, deskripsi, harga, gambar, genre,
                  (SELECT COUNT(*) FROM library l WHERE l.game_id = games.id) AS pemilik
           FROM games";
$tipe   = "";
$param  = [];
$syarat = []; 
$kata = array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 5);
foreach ($kata as $k) {
  
    $like     = "%" . addcslashes($k, "%_\\") . "%";
    $syarat[] = "(judul LIKE ? OR deskripsi LIKE ? OR genre LIKE ?)";
    $tipe    .= "sss";
    array_push($param, $like, $like, $like);
}

foreach ($genre_pilih as $g) {
    $syarat[] = "FIND_IN_SET(?, genre)";
    $tipe    .= "s";
    $param[]  = $g;
}
if ($syarat) {
    $sql .= " WHERE " . implode(" AND ", $syarat);
}
$sql .= " ORDER BY " . $urutan_sql[$urut];

$stmt = $conn->prepare($sql);
if ($tipe !== "") {
    $stmt->bind_param($tipe, ...$param);
}
$stmt->execute();
$games = $stmt->get_result();


$dimiliki = [];
$wishlist_ids = [];
if ($user_id !== null) {
    $stmt = $conn->prepare("SELECT game_id FROM library WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $dimiliki = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), "game_id");

    $stmt = $conn->prepare(
        "SELECT game_id FROM wishlist WHERE user_id = ?"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $wishlist_ids = array_map(
        "intval",
        array_column(
            $stmt->get_result()->fetch_all(MYSQLI_ASSOC),
            "game_id"
        )
    );
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Game Vault</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">

<?php include "navbar.php"; ?>

<div class="container py-4">
  <?php foreach ($notif_refund as $r): ?>
    <div class="alert alert-info">
      Game "<?= htmlspecialchars($r["judul_game"]) ?>" dihapus oleh admin.
      <?= rupiah($r["jumlah"]) ?> sudah dikembalikan ke saldo kamu.
    </div>
  <?php endforeach; ?>

  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash["tipe"] === "danger" ? "danger" : "success" ?>" <?= $flash["tipe"] === "danger" ? "" : "data-hilang" ?>>
      <?= htmlspecialchars($flash["pesan"]) ?>
    </div>
  <?php endif; ?>

  <?php
    $flash_cart = $_SESSION["flash_cart"] ?? null;
    unset($_SESSION["flash_cart"]);
  ?>
  <?php if ($flash_cart): ?>
    <div class="alert alert-<?= $flash_cart["tipe"] ?>" data-hilang>
      <?= htmlspecialchars($flash_cart["pesan"]) ?>
    </div>
  <?php endif; ?>

  <?php
   
    $total_game = (int) $conn->query("SELECT COUNT(*) AS n FROM games")->fetch_assoc()["n"];
    $game_baru  = $conn->query("SELECT id, judul, harga, gambar FROM games ORDER BY id DESC LIMIT 1")->fetch_assoc();
  ?>

  <div class="hero mb-4 position-relative">
    <?php if ($game_baru): ?>
      <?php if (!empty($game_baru["gambar"])): ?>
        <div class="hero-bg-blur" style="background-image:url('../uploads/<?= htmlspecialchars($game_baru["gambar"]) ?>')"></div>
        <img src="../uploads/<?= htmlspecialchars($game_baru["gambar"]) ?>" alt="" class="hero-img">
      <?php else: ?>
        <div class="cover-kosong hero-cover">🎮</div>
      <?php endif; ?>
      <div class="hero-overlay"></div>
      <div class="hero-content">
        <span class="hero-label">Game Terbaru</span>
        <h2><?= htmlspecialchars($game_baru["judul"]) ?></h2>
        <p>Beli dan mainkan sekarang.</p>
        <a href="detail.php?id=<?= (int) $game_baru["id"] ?>" class="btn btn-primary">Beli Sekarang</a>
        <?php if (!empty($game_baru["gambar"])): ?>
          <span><?= rupiah($game_baru["harga"]) ?></span>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="hero-stats">
      <div><b><?= $total_game ?></b><span>Game</span></div>
      <div><b><?= count($dimiliki) ?></b><span>Koleksimu</span></div>
      <div><b><?= count($wishlist_ids) ?></b><span>Wishlist</span></div>
    </div>
  </div>

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Bestsellers</h4>
    <a href="index.php" class="btn btn-sm btn-outline-secondary">View all</a>
  </div>

  <form method="get" class="mb-4">
    <div class="d-flex flex-wrap gap-2 mb-3">
      <input type="search" name="q" value="<?= htmlspecialchars($q) ?>"
             class="form-control form-control-sm" placeholder="Cari judul atau genre, mis. horror adventure"
             style="max-width: 340px;">
      <select name="urut" class="form-select form-select-sm" style="width: auto;">
        <option value="terbaru"  <?= $urut === "terbaru"  ? "selected" : "" ?>>Terbaru</option>
        <option value="termurah" <?= $urut === "termurah" ? "selected" : "" ?>>Termurah</option>
        <option value="termahal" <?= $urut === "termahal" ? "selected" : "" ?>>Termahal</option>
        <option value="judul"    <?= $urut === "judul"    ? "selected" : "" ?>>Judul A-Z</option>
      </select>
      <button class="btn btn-sm btn-primary">Cari</button>
      <?php if ($q !== "" || $genre_pilih || $urut !== "terbaru"): ?>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </div>
    <?= kotak_genre($genre_pilih, true) ?>
  </form>

  <?php if ($games->num_rows === 0): ?>
    <div class="alert alert-info">
      <?php if ($q !== ""): ?>
        Tidak ada game yang cocok dengan "<?= htmlspecialchars($q) ?>"<?= $genre_pilih ? " di genre " . htmlspecialchars(implode(" + ", $genre_pilih)) : "" ?>.
      <?php elseif ($genre_pilih): ?>
        Belum ada game dengan genre <?= htmlspecialchars(implode(" + ", $genre_pilih)) ?>.
      <?php else: ?>
        Belum ada game di toko.
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="row row-cols-2 row-cols-lg-5 g-3">
    <?php while ($g = $games->fetch_assoc()): ?>
      <div class="col">
        <div class="card h-100 shadow-sm">
          <?php if (!empty($g["gambar"])): ?>
            <img src="../uploads/<?= htmlspecialchars($g["gambar"]) ?>"
                 class="card-img-top" alt=""
                 onerror="this.outerHTML='<div class=&quot;cover-kosong&quot;>🎮</div>'">
          <?php else: ?>
          <div class="cover-kosong">🎮</div>
          <?php endif; ?>
          <div class="card-body">
            <?= badge_genre($g["genre"]) ?>
            <h5 class="card-title"><a href="detail.php?id=<?= (int) $g["id"] ?>" class="stretched-link"><?= htmlspecialchars($g["judul"]) ?></a></h5>
            <p class="fw-bold"><?= rupiah($g["harga"]) ?></p>
          </div>
          <div class="card-footer bg-white d-flex flex-wrap gap-2 align-items-center">
            <?php if (in_array((int) $g["id"], array_map("intval", $dimiliki), true)): ?>
              <span class="badge bg-success">Sudah dimiliki</span>
            <?php else: ?>
              <?php if (in_array((int) $g["id"], $wishlist_ids, true)): ?>
                <a href="wishlist.php" class="btn btn-success btn-sm">♥ Sudah Disimpan</a>
              <?php else: ?>
                <form method="post" action="add_wishlist.php" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="game_id" value="<?= (int) $g["id"] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm">♡ Wishlist</button>
                </form>
              <?php endif; ?>

            <?php if (!in_array((int) $g["id"], $_SESSION["cart"] ?? [], true)): ?>
              <a href="keranjang.php?action=tambah&id=<?= (int) $g["id"] ?>" class="btn btn-sm btn-outline-primary">+ Keranjang</a>
            <?php else: ?>
              <span class="badge bg-info text-dark">Di Keranjang</span>
            <?php endif; ?>
          <?php endif; ?>

            <?php if ($is_admin): ?>
              <span class="ms-auto d-flex gap-1">
                <a href="edit_game.php?id=<?= (int) $g["id"] ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                <?php
                  $n_pemilik = (int) $g["pemilik"];
                  $pesan_hapus = $n_pemilik > 0
                      ? "Game ini sudah dimiliki $n_pemilik user. Kalau dihapus, uang yang dulu mereka bayar akan dikembalikan ke saldo masing-masing. Lanjut hapus?"
                      : "Hapus game ini? Tindakan ini tidak bisa dibatalkan.";
                ?>
                <form method="post" action="hapus_game.php" class="m-0"
                      data-pesan="<?= htmlspecialchars($pesan_hapus) ?>"
                      onsubmit="return confirm(this.dataset.pesan)">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $g["id"] ?>">
                  <button class="btn btn-outline-danger btn-sm">Hapus</button>
                </form>
              </span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
</div>

</body>
</html>
