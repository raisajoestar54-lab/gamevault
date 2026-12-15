<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION["user_id"])) {
    $_SESSION["return_to"] = "checkout.php";
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

if (!isset($_SESSION["cart"]) || empty($_SESSION["cart"])) {
    $_SESSION["flash_index"] = ["tipe" => "info", "pesan" => "Keranjang kosong."];
    header("Location: index.php");
    exit;
}

$cart_ids = array_map('intval', $_SESSION["cart"]);
$placeholders = implode(",", array_fill(0, count($cart_ids), "?"));
$types = str_repeat("i", count($cart_ids));

$stmt = $conn->prepare("SELECT id, judul, harga, gambar FROM games WHERE id IN ($placeholders)");
$stmt->bind_param($types, ...$cart_ids);
$stmt->execute();
$cart_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$owned_ids = [];
$stmt = $conn->prepare("SELECT game_id FROM library WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$owned = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
foreach ($owned as $o) {
    $owned_ids[] = (int) $o["game_id"];
}

$total = 0;
$checkout_items = [];
foreach ($cart_items as $item) {
    if (in_array((int) $item["id"], $owned_ids, true)) {
        continue;
    }
    $checkout_items[] = $item;
    $total += (int) $item["harga"];
}

$sukses = false;
$pesan = "";
$transaction_id = 0;
$dilewati = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_cek();

    if (empty($checkout_items)) {
        $pesan = "Semua game di keranjang sudah kamu miliki.";
    } else {
        $stmt = $conn->prepare("SELECT saldo FROM users WHERE id = ? FOR UPDATE");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $saldo = (int) $stmt->get_result()->fetch_assoc()["saldo"];

        if ($saldo < $total) {
            $pesan = "Saldo tidak cukup. Total Rp " . number_format($total, 0, ",", ".") . ", saldo kamu Rp " . number_format($saldo, 0, ",", ".") . ".";
        } else {
            try {
                $conn->begin_transaction();

                $stmt = $conn->prepare("UPDATE users SET saldo = saldo - ? WHERE id = ?");
                $stmt->bind_param("ii", $total, $user_id);
                $stmt->execute();

                $stmt = $conn->prepare("INSERT INTO transactions (user_id, total, status) VALUES (?, ?, 'berhasil')");
                $stmt->bind_param("ii", $user_id, $total);
                $stmt->execute();
                $transaction_id = $conn->insert_id;

                $stmt_item = $conn->prepare("INSERT INTO transaction_items (transaction_id, game_id, harga) VALUES (?, ?, ?)");
                $stmt_lib = $conn->prepare("INSERT INTO library (user_id, game_id) VALUES (?, ?)");
                $stmt_wish = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND game_id = ?");

                foreach ($checkout_items as $item) {
                    $gid = (int) $item["id"];
                    $harga = (int) $item["harga"];

                    $stmt_item->bind_param("iii", $transaction_id, $gid, $harga);
                    $stmt_item->execute();

                    $stmt_lib->bind_param("ii", $user_id, $gid);
                    $stmt_lib->execute();

                    $stmt_wish->bind_param("ii", $user_id, $gid);
                    $stmt_wish->execute();
                }

                $conn->commit();
                $sukses = true;
                $pesan = "Pembelian " . count($checkout_items) . " game berhasil.";

                $_SESSION["cart"] = [];
            } catch (mysqli_sql_exception $e) {
                $conn->rollback();
                $pesan = "Terjadi kesalahan sistem, transaksi dibatalkan. Coba lagi.";
            } catch (Exception $e) {
                $conn->rollback();
                $pesan = htmlspecialchars($e->getMessage());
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
  <title>Checkout - Game Vault</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">
<?php include "navbar.php"; ?>

<div class="container py-5" style="max-width: 900px;">
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-body">
          <h5 class="card-title mb-3">Keranjang</h5>
          <?php if (empty($checkout_items)): ?>
            <p class="text-muted">Keranjang kosong atau semua game sudah kamu miliki.</p>
          <?php else: ?>
            <div class="list-group list-group-flush mb-3">
              <?php foreach ($checkout_items as $item): ?>
                <div class="list-group-item d-flex align-items-center gap-3">
                  <?php if (!empty($item["gambar"])): ?>
                    <img src="../uploads/<?= htmlspecialchars($item["gambar"]) ?>" width="60" height="80" style="object-fit:cover; border-radius:6px;" alt="">
                  <?php else: ?>
                    <div class="cover-kosong" style="width:60px;height:80px;font-size:2rem;">🎮</div>
                  <?php endif; ?>
                  <div class="flex-fill">
                    <div class="fw-bold"><?= htmlspecialchars($item["judul"]) ?></div>
                    <div class="text-muted small"><?= rupiah($item["harga"]) ?></div>
                  </div>
                  <span class="fw-bold"><?= rupiah($item["harga"]) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3 border-top pt-2">
              <span class="fw-bold">Total</span>
              <span class="fw-bold text-primary">Rp <?= number_format($total, 0, ",", ".") ?></span>
            </div>
            <form method="post">
              <?= csrf_field() ?>
              <button class="btn btn-primary w-100">Checkout Sekarang</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <h5 class="card-title mb-3">Ringkasan</h5>
          <table class="table table-borderless small mb-3">
            <tr><td>Jumlah Game</td><td class="text-end"><?= count($checkout_items) ?></td></tr>
            <tr><td>Total</td><td class="text-end fw-bold"><?= rupiah($total) ?></td></tr>
            <tr><td>Metode Pembayaran</td><td class="text-end">Saldo Game Vault</td></tr>
          </table>
          <?php if (!empty($dilewati)): ?>
            <div class="alert alert-info small">
              Dilewati (sudah dimiliki): <?= htmlspecialchars(implode(", ", $dilewati)) ?>
            </div>
          <?php endif; ?>
          <a href="index.php" class="btn btn-outline-secondary w-100">Kembali ke Toko</a>
        </div>
      </div>
    </div>
  </div>

  <?php if ($pesan): ?>
    <div class="alert <?= $sukses ? 'alert-success' : 'alert-danger' ?> mt-4">
      <?= $sukses ? '✅ ' : '⚠️ ' ?><?= $pesan ?>
    </div>
    <?php if ($sukses): ?>
      <a href="nota.php?id=<?= (int) $transaction_id ?>" class="btn btn-success">Lihat Nota</a>
      <a href="library.php" class="btn btn-primary">Lihat Library</a>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
