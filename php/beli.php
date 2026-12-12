<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

csrf_cek();

$user_id = $_SESSION["user_id"];
$game_id = (int) ($_POST["game_id"] ?? 0);
$sukses  = false;
$pesan   = "";
$transaction_id = 0;

try {
    $conn->begin_transaction();

   
    $stmt = $conn->prepare("SELECT id, judul, harga FROM games WHERE id = ? LOCK IN SHARE MODE");
    $stmt->bind_param("i", $game_id);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    if (!$game) {
        throw new Exception("Game tidak ditemukan.");
    }
    $harga = (int) $game["harga"];

    
    $stmt = $conn->prepare("SELECT saldo FROM users WHERE id = ? FOR UPDATE");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $saldo = (int) $stmt->get_result()->fetch_assoc()["saldo"];

   
    $stmt = $conn->prepare("SELECT id FROM library WHERE user_id = ? AND game_id = ?");
    $stmt->bind_param("ii", $user_id, $game_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("Kamu sudah memiliki game ini.");
    }

    
    if ($saldo < $harga) {
        throw new Exception("Saldo tidak cukup. Saldo kamu Rp " . number_format($saldo, 0, ",", ".") . ".");
    }

   
    $stmt = $conn->prepare("UPDATE users SET saldo = saldo - ? WHERE id = ?");
    $stmt->bind_param("ii", $harga, $user_id);
    $stmt->execute();

  
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, total, status) VALUES (?, ?, 'berhasil')");
    $stmt->bind_param("ii", $user_id, $harga);
    $stmt->execute();
    $transaction_id = $conn->insert_id;

    
    $stmt = $conn->prepare("INSERT INTO transaction_items (transaction_id, game_id, harga) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $transaction_id, $game_id, $harga);
    $stmt->execute();

   
    $stmt = $conn->prepare("INSERT INTO library (user_id, game_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $game_id);
    $stmt->execute();


    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND game_id = ?");
    $stmt->bind_param("ii", $user_id, $game_id);
    $stmt->execute();

    
    $conn->commit();
    $sukses = true;
    $pesan  = "Pembelian <b>" . htmlspecialchars($game["judul"]) . "</b> berhasil.";

} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    $pesan = "Terjadi kesalahan sistem, transaksi dibatalkan. Coba lagi.";
} catch (Exception $e) {
    $conn->rollback();
    $pesan = htmlspecialchars($e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hasil Transaksi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 500px;">
  <div class="panel">
  <div class="alert <?= $sukses ? 'alert-success' : 'alert-danger' ?>">
    <?= $sukses ? '✅ ' : '⚠️ ' ?><?= $pesan ?>
  </div>
  <?php if ($sukses): ?>
    <a href="nota.php?id=<?= (int) $transaction_id ?>" class="btn btn-success">Lihat Nota</a>
    <a href="library.php" class="btn btn-primary">Lihat Library</a>
  <?php endif; ?>
  <a href="index.php" class="btn btn-outline-secondary">Kembali ke Toko</a>
  </div>
</div>
</body>
</html>