<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
wajib_admin();

pastikan_tabel_topups($conn);
pastikan_tabel_refunds($conn);

$total_game   = (int) $conn->query("SELECT COUNT(*) AS n FROM games")->fetch_assoc()["n"];
$total_user   = (int) $conn->query("SELECT COUNT(*) AS n FROM users WHERE role = 'user'")->fetch_assoc()["n"];
$trx          = $conn->query("SELECT COUNT(*) AS n, COALESCE(SUM(total), 0) AS omzet FROM transactions WHERE status = 'berhasil'")->fetch_assoc();
$total_topup  = (int) $conn->query("SELECT COALESCE(SUM(jumlah), 0) AS n FROM topups")->fetch_assoc()["n"];
$total_refund = (int) $conn->query("SELECT COALESCE(SUM(jumlah), 0) AS n FROM refunds")->fetch_assoc()["n"];

$terlaris = $conn->query(
    "SELECT g.id, g.judul, COUNT(*) AS terjual, SUM(ti.harga) AS omzet
     FROM transaction_items ti
     JOIN transactions t ON t.id = ti.transaction_id AND t.status = 'berhasil'
     JOIN games g ON g.id = ti.game_id
     GROUP BY g.id, g.judul
     ORDER BY terjual DESC, omzet DESC, g.judul ASC
     LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);
$maks_terjual = $terlaris ? max(1, (int) $terlaris[0]["terjual"]) : 1;

$terbaru = $conn->query(
    "SELECT t.id, t.tanggal, t.total, u.nama,
            GROUP_CONCAT(g.judul ORDER BY ti.id SEPARATOR ', ') AS game
     FROM transactions t
     JOIN users u ON u.id = t.user_id
     JOIN transaction_items ti ON ti.transaction_id = t.id
     JOIN games g ON g.id = ti.game_id
     WHERE t.status = 'berhasil'
     GROUP BY t.id, t.tanggal, t.total, u.nama
     ORDER BY t.tanggal DESC, t.id DESC
     LIMIT 5"
)->fetch_all(MYSQLI_ASSOC);

$statistik = [
    ["Total game",     number_format($total_game, 0, ",", ".")],
    ["Total user",     number_format($total_user, 0, ",", ".")],
    ["Total transaksi", number_format((int) $trx["n"], 0, ",", ".")],
    ["Pendapatan",     rupiah($trx["omzet"])],
    ["Total top-up",   rupiah($total_topup)],
    ["Total refund",   rupiah($total_refund)],
];
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
  <style>
    .stat-label { color: var(--muted); font-size: .82rem; }
    .stat-angka { margin-top: .15rem; font-size: 1.55rem; font-weight: 700; line-height: 1.25; color: var(--gold-soft); }
    .urutan { display: flex; align-items: center; gap: .85rem; padding: .75rem 0; border-bottom: 1px solid var(--line); }
    .urutan:last-child { border-bottom: 0; padding-bottom: 0; }
    .urutan-no { width: 1.9rem; height: 1.9rem; flex: none; display: grid; place-items: center; border-radius: 50%;
                 border: 1px solid rgba(212, 175, 55, .4); color: var(--gold-soft); font-size: .85rem; font-weight: 600; }
    .urutan:first-child .urutan-no { background: var(--gold-grad); border: 0; color: var(--on-gold); }
    .urutan-isi { flex: 1; min-width: 0; }
    .urutan-judul { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
                    color: var(--text); font-weight: 500; text-decoration: none; }
    .urutan-judul:hover { color: var(--gold-soft); }
    .urutan-info { color: var(--muted); font-size: .78rem; }
    .bar { height: 6px; margin-top: .4rem; border-radius: 6px; background: rgba(255, 255, 255, .07); overflow: hidden; }
    .bar span { display: block; height: 100%; border-radius: 6px; background: var(--gold-grad); animation: isi .8s ease backwards; }
    @keyframes isi { from { width: 0; } }
    @media (max-width: 576px) { .stat-angka { font-size: 1.2rem; } }
  </style>
</head>
<body class="bg-light">

<?php include "navbar.php"; ?>

<div class="container py-4">
  <h4 class="mb-3">Dashboard Admin</h4>

  <div class="row g-3 mb-4">
    <?php foreach ($statistik as [$label, $angka]): ?>
      <div class="col-6 col-md-4">
        <div class="stat-card">
          <div class="stat-label"><?= htmlspecialchars($label) ?></div>
          <div class="stat-angka"><?= htmlspecialchars($angka) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="row g-3">
    <div class="col-lg-5">
      <div class="card shadow-sm h-auto">
        <div class="card-body">
          <h5 class="mb-2">Game terlaris</h5>
          <?php if (!$terlaris): ?>
            <p class="text-muted mb-0">Belum ada game yang terjual.</p>
          <?php else: ?>
            <?php foreach ($terlaris as $i => $t): ?>
              <div class="urutan">
                <div class="urutan-no"><?= $i + 1 ?></div>
                <div class="urutan-isi">
                  <a href="detail.php?id=<?= (int) $t["id"] ?>" class="urutan-judul"><?= htmlspecialchars($t["judul"]) ?></a>
                  <div class="urutan-info"><?= (int) $t["terjual"] ?> terjual &middot; <?= rupiah($t["omzet"]) ?></div>
                  <div class="bar"><span style="width: <?= round((int) $t["terjual"] / $maks_terjual * 100) ?>%"></span></div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card shadow-sm h-auto">
        <div class="card-body pb-2">
          <h5 class="mb-2">Transaksi terbaru</h5>
        </div>
        <?php if (!$terbaru): ?>
          <p class="text-muted px-3 pb-3 mb-0">Belum ada transaksi.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Tanggal</th>
                  <th>Pembeli</th>
                  <th>Game</th>
                  <th class="text-end">Total</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($terbaru as $r): ?>
                  <tr>
                    <td class="text-nowrap"><?= date("d M Y H:i", strtotime($r["tanggal"])) ?></td>
                    <td><?= htmlspecialchars($r["nama"]) ?></td>
                    <td><?= htmlspecialchars($r["game"]) ?></td>
                    <td class="text-end text-nowrap fw-bold"><?= rupiah($r["total"]) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

</body>
</html>
