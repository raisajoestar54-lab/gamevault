<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
wajib_login();

$user_id = (int) $_SESSION["user_id"];

const TOPUP_MIN = 10000;
const TOPUP_MAX = 1000000;
const SALDO_MAKS = 2000000000; 

$error  = "";
$sukses = $_SESSION["flash_topup"] ?? "";
unset($_SESSION["flash_topup"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_cek();

   
    $mentah = ($_POST["pilihan"] ?? "") === "lain" ? ($_POST["nominal"] ?? "") : ($_POST["pilihan"] ?? "");
    $jumlah = filter_var($mentah, FILTER_VALIDATE_INT);

    if ($jumlah === false) {
        $error = "Nominal harus berupa angka bulat.";
    } elseif ($jumlah < TOPUP_MIN || $jumlah > TOPUP_MAX) {
        $error = "Nominal top up harus antara " . rupiah(TOPUP_MIN) . " sampai " . rupiah(TOPUP_MAX) . ".";
    } else {
        try {
            pastikan_tabel_topups($conn);   
            $conn->begin_transaction();

            $stmt = $conn->prepare("SELECT saldo FROM users WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if (!$row) {
                throw new Exception("Akun tidak ditemukan.");
            }
            if ((int) $row["saldo"] + $jumlah > SALDO_MAKS) {
                throw new Exception("Saldo melebihi batas maksimum.");
            }

            $stmt = $conn->prepare("UPDATE users SET saldo = saldo + ? WHERE id = ?");
            $stmt->bind_param("ii", $jumlah, $user_id);
            $stmt->execute();

            
            $stmt = $conn->prepare("INSERT INTO topups (user_id, jumlah, tanggal) VALUES (?, ?, NOW())");
            $stmt->bind_param("ii", $user_id, $jumlah);
            $stmt->execute();

            $conn->commit();
            
            $_SESSION["flash_topup"] = "Top up " . rupiah($jumlah) . " berhasil.";
            header("Location: topup.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $error = "Terjadi kesalahan sistem, top up dibatalkan. Coba lagi.";
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }
    }
}


$stmt = $conn->prepare("SELECT saldo FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$saldo = (int) $stmt->get_result()->fetch_assoc()["saldo"];

$pilihan_cepat = [50000, 100000, 200000, 500000];
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Top Up Saldo</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">

<?php include "navbar.php"; ?>

<div class="container py-4" style="max-width: 500px;">
  <h4 class="mb-1">Top Up Saldo</h4>
  <p class="text-muted">Saldo kamu sekarang: <b><?= rupiah($saldo) ?></b></p>

  <?php if ($sukses): ?>
    <div class="alert alert-success" data-hilang><?= htmlspecialchars($sukses) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="post" class="panel">
    <?= csrf_field() ?>

    <div class="mb-3">
      <?php foreach ($pilihan_cepat as $i => $nominal): ?>
        <div class="form-check">
          <input class="form-check-input" type="radio" name="pilihan"
                 id="p<?= $i ?>" value="<?= $nominal ?>" <?= $i === 0 ? "checked" : "" ?>>
          <label class="form-check-label" for="p<?= $i ?>"><?= rupiah($nominal) ?></label>
        </div>
      <?php endforeach; ?>
      <div class="form-check">
        <input class="form-check-input" type="radio" name="pilihan" id="plain" value="lain">
        <label class="form-check-label" for="plain">Nominal lain</label>
      </div>
    </div>

    <div class="mb-3">
      <input type="number" name="nominal" class="form-control" placeholder="Contoh: 75000"
             min="<?= TOPUP_MIN ?>" max="<?= TOPUP_MAX ?>"
             onfocus="document.getElementById('plain').checked = true;">
      <div class="form-text">Minimal <?= rupiah(TOPUP_MIN) ?>, maksimal <?= rupiah(TOPUP_MAX) ?> per top up.</div>
    </div>

    <button class="btn btn-success w-100">Top Up</button>
  </form>

  <p class="text-muted small mt-3 mb-0">Catatan: ini saldo simulasi, belum terhubung ke pembayaran sungguhan.</p>
</div>
</body>
</html>
