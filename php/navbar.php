<?php
$nav_halaman = basename($_SERVER["SCRIPT_NAME"]);
$nav_admin   = ($_SESSION["role"] ?? "") === "admin";

$stmt_nav = $conn->prepare("SELECT saldo FROM users WHERE id = ?");
$uid_nav  = (int) $_SESSION["user_id"];
$stmt_nav->bind_param("i", $uid_nav);
$stmt_nav->execute();
$nav_saldo = (int) ($stmt_nav->get_result()->fetch_assoc()["saldo"] ?? 0);

$nav_menu = [];
if ($nav_admin) {
    $nav_menu["dashboard.php"] = "Dashboard";
}
$nav_menu += [
    "index.php"    => "Toko",
    "library.php"  => "Library",
    "wishlist.php" => "Wishlist",
    "riwayat.php"  => "Riwayat",
];
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">Game Vault</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navMenu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php foreach ($nav_menu as $file => $label): ?>
          <li class="nav-item">
            <a class="nav-link<?= $nav_halaman === $file ? " active" : "" ?>" href="<?= $file ?>"><?= htmlspecialchars($label) ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="d-flex align-items-center gap-2">
        <a href="profil.php" class="nav-nama<?= $nav_halaman === "profil.php" ? " active" : "" ?>"><?= htmlspecialchars($_SESSION["nama"] ?? "") ?></a>
        <span class="saldo-pill"><?= rupiah($nav_saldo) ?></span>
        <a href="topup.php" class="btn btn-sm btn-success">+ Top Up</a>
        <?php if ($nav_admin): ?>
          <a href="tambah_game.php" class="btn btn-sm btn-warning">+ Tambah Game</a>
        <?php endif; ?>
        <a href="logout.php" class="btn btn-sm btn-outline-light">Logout</a>
      </div>
    </div>
  </div>
</nav>
