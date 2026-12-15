<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
wajib_login();

$user_id = (int) $_SESSION["user_id"];
$id      = (int) ($_GET["id"] ?? 0);

$stmt = $conn->prepare(
    "SELECT t.id, t.total, t.tanggal, u.nama, u.email
     FROM transactions t
     JOIN users u ON u.id = t.user_id
     WHERE t.id = ? AND t.user_id = ? AND t.status = 'berhasil'"
);
$stmt->bind_param("ii", $id, $user_id);
$stmt->execute();
$nota = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$nota) {
    header("Location: riwayat.php");
    exit;
}

$stmt2 = $conn->prepare(
    "SELECT g.judul, ti.harga
     FROM transaction_items ti
     JOIN games g ON g.id = ti.game_id
     WHERE ti.transaction_id = ?
     ORDER BY ti.id"
);
$stmt2->bind_param("i", $id);
$stmt2->execute();
$daftar_game = [];
$res = $stmt2->get_result();
while ($row = $res->fetch_assoc()) {
    $daftar_game[] = $row;
}
$stmt2->close();


$bulan = [1 => "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
$waktu = strtotime($nota["tanggal"]);
$tanggal_teks = date("d", $waktu) . " " . $bulan[(int) date("n", $waktu)] . " " . date("Y, H:i", $waktu);
$no_nota = "GV-" . str_pad((string) $nota["id"], 6, "0", STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nota <?= htmlspecialchars($no_nota) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
  <style>
    .nota { position: relative; max-width: 540px; margin: 0 auto; padding: 28px 30px; border-radius: 14px;
            background: #fffdf7; color: #1c1a14; }
    .nota-kop { display: flex; justify-content: space-between; align-items: center; gap: 1rem;
                padding-bottom: 14px; margin-bottom: 14px; border-bottom: 2px dashed #d8c78b; }
    .nota-logo { font-family: var(--serif); font-size: 1.3rem; font-weight: 700; color: #8a6d1c; }
    .nota-judul { font-size: .8rem; font-weight: 600; letter-spacing: .12em; color: #7b7565; }
    .nota-info { display: grid; grid-template-columns: 110px 1fr; gap: 4px 12px; margin: 0 0 18px; font-size: .92rem; }
    .nota-info dt { font-weight: 400; color: #7b7565; }
    .nota-info dd { margin: 0; font-weight: 500; word-break: break-word; }
    .nota table { width: 100%; border-collapse: collapse; font-size: .95rem; }
    .nota th { padding: 8px 0; font-size: .78rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase;
               color: #7b7565; border-bottom: 1px solid #e6dcc0; }
    .nota td { padding: 10px 0; border-bottom: 1px solid #efe8d2; }
    .nota .kanan { text-align: right; white-space: nowrap; }
    .nota-total { display: flex; justify-content: space-between; align-items: center; margin-top: 14px; padding: 12px 14px;
                  border-radius: 10px; background: #faf4df; font-weight: 700; font-size: 1.1rem; }
    .nota-total span:last-child { color: #8a6d1c; }
    .nota-cap { position: absolute; right: 24px; top: 78px; transform: rotate(-12deg); padding: 2px 14px;
                border: 3px solid #16a34a; border-radius: 8px; color: #16a34a; font-weight: 700; letter-spacing: .15em; opacity: .85; }
    .nota-bawah { margin: 18px 0 0; text-align: center; font-size: .8rem; color: #7b7565; }
    @media (max-width: 576px) { .nota { padding: 22px 18px; } .nota-info { grid-template-columns: 90px 1fr; } }
    @media print {
      body::before { display: none !important; }
      html, body, body.bg-light { background: #fff !important; background-image: none !important; }
      .nota { max-width: none; padding: 0; border-radius: 0; box-shadow: none; }
    }
  </style>
</head>
<body class="bg-light">

<div class="d-print-none"><?php include "navbar.php"; ?></div>

<div class="container py-4">
  <div class="nota">
    <div class="nota-kop">
      <div class="nota-logo">◆ <?= htmlspecialchars($nama_situs) ?></div>
      <div class="nota-judul">NOTA PEMBAYARAN</div>
    </div>
    <div class="nota-cap">LUNAS</div>

    <dl class="nota-info">
      <dt>No. Nota</dt>    <dd><?= htmlspecialchars($no_nota) ?></dd>
      <dt>Tanggal</dt>     <dd><?= htmlspecialchars($tanggal_teks) ?></dd>
      <dt>Pembeli</dt>     <dd><?= htmlspecialchars($nota["nama"]) ?></dd>
      <dt>Email</dt>       <dd><?= htmlspecialchars($nota["email"]) ?></dd>
      <dt>Pembayaran</dt>  <dd>Saldo <?= htmlspecialchars($nama_situs) ?></dd>
    </dl>

    <table>
      <thead>
        <tr><th>Game</th><th class="kanan">Harga</th></tr>
      </thead>
      <tbody>
        <?php foreach ($daftar_game as $it): ?>
          <tr>
            <td><?= htmlspecialchars($it["judul"]) ?></td>
            <td class="kanan"><?= rupiah($it["harga"]) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="nota-total"><span>Total</span><span><?= rupiah($nota["total"]) ?></span></div>
    <p class="nota-bawah">Terima kasih sudah berbelanja di <?= htmlspecialchars($nama_situs) ?>.<br>Game sudah masuk ke Library kamu.</p>
  </div>

  <div class="text-center mt-4 d-print-none">
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="riwayat.php" class="btn btn-outline-secondary">Kembali ke Riwayat</a>
  </div>
</div>

</body>
</html>
