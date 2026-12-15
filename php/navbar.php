<?php
$nav_halaman = basename($_SERVER["SCRIPT_NAME"]);
$nav_logged  = isset($_SESSION["user_id"]);
$nav_admin   = ($nav_logged && ($_SESSION["role"] ?? "") === "admin");

$nav_saldo = 0;
if ($nav_logged) {
    $stmt_nav = $conn->prepare("SELECT saldo FROM users WHERE id = ?");
    $uid_nav  = (int) $_SESSION["user_id"];
    $stmt_nav->bind_param("i", $uid_nav);
    $stmt_nav->execute();
    $nav_saldo = (int) ($stmt_nav->get_result()->fetch_assoc()["saldo"] ?? 0);
}

$nav_menu = [];
if ($nav_logged) {
    if ($nav_admin) {
        $nav_menu["dashboard.php"] = "Dashboard";
    }
    $nav_menu += [
        "index.php"    => "Toko",
        "library.php"  => "Library",
        "wishlist.php" => "Wishlist",
        "riwayat.php"  => "Riwayat",
    ];
}

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}
$cart_count = count($_SESSION["cart"]);

$cart_items = [];
$cart_total = 0;
if ($cart_count > 0) {
    $cart_ids = array_map('intval', $_SESSION["cart"]);
    $placeholders = implode(",", array_fill(0, $cart_count, "?"));
    $types = str_repeat("i", $cart_count);
    $stmt_cart = $conn->prepare("SELECT id, judul, harga, gambar FROM games WHERE id IN ($placeholders)");
    if ($stmt_cart) {
        $stmt_cart->bind_param($types, ...$cart_ids);
        $stmt_cart->execute();
        $res = $stmt_cart->get_result();
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $cart_items[] = $row;
                $cart_total += (int) $row["harga"];
            }
        } else {
            error_log("Navbar cart query error: " . $conn->error);
        }
    } else {
        error_log("Navbar cart prepare error: " . $conn->error);
    }
}
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">Game Vault</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if ($nav_logged): ?>
          <?php foreach ($nav_menu as $file => $label): ?>
            <li class="nav-item">
              <a class="nav-link<?= $nav_halaman === $file ? " active" : "" ?>" href="<?= $file ?>"><?= htmlspecialchars($label) ?></a>
            </li>
          <?php endforeach; ?>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link<?= $nav_halaman === "index.php" ? " active" : "" ?>" href="index.php">Toko</a>
          </li>
        <?php endif; ?>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-outline-light position-relative" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" aria-label="Keranjang">
          🛒 <span class="cart-badge position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $cart_count ?></span>
        </button>
        <?php if ($nav_logged): ?>
          <a href="profil.php" class="nav-nama<?= $nav_halaman === "profil.php" ? " active" : "" ?>"><?= htmlspecialchars($_SESSION["nama"] ?? "") ?></a>
          <span class="saldo-pill"><?= rupiah($nav_saldo) ?></span>
          <a href="topup.php" class="btn btn-sm btn-success">+ Top Up</a>
          <?php if ($nav_admin): ?>
            <a href="tambah_game.php" class="btn btn-sm btn-warning">+ Tambah Game</a>
          <?php endif; ?>
          <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
        <?php else: ?>
          <a href="login.php" class="btn btn-sm btn-outline-light">Login</a>
          <a href="register.php" class="btn btn-sm btn-primary">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title" id="cartOffcanvasLabel">Keranjang</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body">
    <?php if ($cart_count === 0): ?>
      <p class="text-muted text-center py-4">Keranjang kosong.</p>
    <?php else: ?>
      <?php foreach ($cart_items as $item): ?>
        <div class="cart-item d-flex align-items-center gap-2 mb-3 border-bottom pb-2">
          <?php if (!empty($item["gambar"])): ?>
            <img src="../uploads/<?= htmlspecialchars($item["gambar"]) ?>" class="cart-cover" alt="">
          <?php else: ?>
            <div class="cart-cover cover-kosong" style="height:60px;width:60px;font-size:2rem;">🎮</div>
          <?php endif; ?>
          <div class="flex-fill">
            <div class="fw-bold"><?= htmlspecialchars($item["judul"]) ?></div>
            <div class="text-muted small">Rp <?= number_format($item["harga"], 0, ",", ".") ?></div>
          </div>
          <form method="post" action="keranjang.php" class="m-0">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="hapus">
            <input type="hidden" name="id" value="<?= (int) $item["id"] ?>">
            <button class="btn btn-sm btn-outline-danger">Hapus</button>
          </form>
        </div>
      <?php endforeach; ?>
      <div class="d-flex justify-content-between align-items-center mb-3 border-top pt-2">
        <span class="fw-bold">Total</span>
        <span class="fw-bold text-primary">Rp <?= number_format($cart_total, 0, ",", ".") ?></span>
      </div>
      <a href="checkout.php" class="btn btn-primary w-100">Checkout</a>
    <?php endif; ?>
  </div>
</div>
