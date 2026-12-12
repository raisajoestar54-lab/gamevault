<?php
require "koneksi.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

pastikan_tabel_topups($conn);


$stmt = $conn->prepare(
    "SELECT t.tanggal AS tanggal, 'Pembelian' AS jenis, g.judul AS keterangan, ti.harga AS jumlah, t.id AS nota_id
     FROM transactions t
     JOIN transaction_items ti ON ti.transaction_id = t.id
     JOIN games g ON g.id = ti.game_id
     WHERE t.user_id = ? AND t.status = 'berhasil'
     UNION ALL
     SELECT tanggal, 'Top-up', 'Top-up saldo', jumlah, NULL
     FROM topups
     WHERE user_id = ?
     ORDER BY tanggal DESC"
);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

pastikan_tabel_refunds($conn);
$stmt = $conn->prepare("SELECT tanggal, judul_game, jumlah FROM refunds WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $rf) {
    $rows[] = [
        "tanggal"    => $rf["tanggal"],
        "jenis"      => "Refund",
        "keterangan" => "Refund: " . $rf["judul_game"],
        "jumlah"     => $rf["jumlah"],
        "nota_id"    => null,
    ];
}
usort($rows, fn($a, $b) => strcmp($b["tanggal"], $a["tanggal"]));
$total_topup   = 0;
$total_belanja = 0;
foreach ($rows as $r) {
    if ($r["jenis"] === "Top-up") {
        $total_topup += (int) $r["jumlah"];
    } elseif ($r["jenis"] === "Pembelian") {
        $total_belanja += (int) $r["jumlah"];
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Riwayat Transaksi</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">

<?php include "navbar.php"; ?>

<div class="container py-4">
  <h4 class="mb-3">Riwayat Transaksi</h4>

  <div class="row g-3 mb-4">
    <div class="col-sm-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Total top-up</div>
          <div class="fs-5 fw-bold text-success">Rp <?= number_format($total_topup, 0, ",", ".") ?></div>
        </div>
      </div>
    </div>
    <div class="col-sm-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="text-muted small">Total belanja game</div>
          <div class="fs-5 fw-bold text-danger">Rp <?= number_format($total_belanja, 0, ",", ".") ?></div>
        </div>
      </div>
    </div>
  </div>

  <?php if (!$rows): ?>
    <div class="alert alert-info">
      Belum ada transaksi. <a href="topup.php">Top up saldo</a> atau <a href="index.php">cari game</a>.
    </div>
  <?php else: ?>
    <div class="card shadow-sm">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Tanggal</th>
              <th>Jenis</th>
              <th>Keterangan</th>
              <th class="text-end">Jumlah</th>
              <th class="text-center">Nota</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <?php $masuk = in_array($r["jenis"], ["Top-up", "Refund"], true); ?>
              <tr>
                <td class="text-nowrap"><?= date("d M Y H:i", strtotime($r["tanggal"])) ?></td>
                <td>
                  <span class="badge <?= $masuk ? "bg-success" : "bg-secondary" ?>">
                    <?= htmlspecialchars($r["jenis"]) ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($r["keterangan"]) ?></td>
                <td class="text-end text-nowrap fw-bold <?= $masuk ? "text-success" : "text-danger" ?>">
                  <?= $masuk ? "+" : "-" ?>Rp <?= number_format($r["jumlah"], 0, ",", ".") ?>
                </td>
                <td class="text-center">
                  <?php if ($r["nota_id"]): ?>
                    <a href="nota.php?id=<?= (int) $r["nota_id"] ?>" class="btn btn-sm btn-outline-light">Nota</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

</body>
</html>
