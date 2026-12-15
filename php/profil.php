<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
wajib_login();
pastikan_tabel_topups($conn);

$user_id = (int) $_SESSION["user_id"];
$error   = "";
$sukses  = $_SESSION["flash_profil"] ?? "";
unset($_SESSION["flash_profil"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_cek();

    $lama  = (string) ($_POST["password_lama"] ?? "");
    $baru  = (string) ($_POST["password_baru"] ?? "");
    $ulang = (string) ($_POST["password_ulang"] ?? "");

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $hash_lama = $stmt->get_result()->fetch_assoc()["password"] ?? "";

    if ($hash_lama === "" || !password_verify($lama, $hash_lama)) {
        $error = "Password lama salah.";
    } elseif (strlen($baru) < 6) {
        $error = "Password baru minimal 6 karakter.";
    } elseif ($baru !== $ulang) {
        $error = "Konfirmasi password baru tidak sama.";
    } elseif ($baru === $lama) {
        $error = "Password baru harus berbeda dari password lama.";
    } else {
        $hash_baru = password_hash($baru, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash_baru, $user_id);
        $stmt->execute();

        session_regenerate_id(true);
        $_SESSION["flash_profil"] = "Password berhasil diganti.";
        header("Location: profil.php");
        exit;
    }
}

$stmt = $conn->prepare("SELECT nama, email, role, saldo FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$akun = $stmt->get_result()->fetch_assoc();

if (!$akun) {
    header("Location: logout.php");
    exit;
}

$angka = function (string $sql) use ($conn, $user_id): int {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
};

$ringkasan = [
    ["Game dimiliki", number_format($angka("SELECT COUNT(*) FROM library WHERE user_id = ?"), 0, ",", ".")],
    ["Wishlist",      number_format($angka("SELECT COUNT(*) FROM wishlist WHERE user_id = ?"), 0, ",", ".")],
    ["Total belanja", rupiah($angka("SELECT COALESCE(SUM(total), 0) FROM transactions WHERE user_id = ? AND status = 'berhasil'"))],
    ["Total top-up",  rupiah($angka("SELECT COALESCE(SUM(jumlah), 0) FROM topups WHERE user_id = ?"))],
];

$inisial = mb_strtoupper(mb_substr($akun["nama"], 0, 1, "UTF-8"), "UTF-8");
$is_admin = $akun["role"] === "admin";
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profil Saya</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
  <style>
    .profil-kepala { display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem; }
    .avatar { width: 64px; height: 64px; flex: none; display: grid; place-items: center; border-radius: 50%;
              background: var(--gold-grad); color: var(--on-gold); font-family: var(--serif); font-size: 1.8rem; font-weight: 700; }
    .profil-nama { margin: 0; font-size: 1.2rem; font-weight: 600; overflow-wrap: anywhere; }
    .profil-email { color: var(--muted); font-size: .9rem; overflow-wrap: anywhere; }
    .info-akun { display: grid; grid-template-columns: 90px 1fr; gap: .5rem 1rem; margin: 0 0 1.25rem; font-size: .92rem; }
    .info-akun dt { font-weight: 400; color: var(--muted); }
    .info-akun dd { margin: 0; font-weight: 500; }
    .ringkas { padding: .7rem .9rem; border: 1px solid var(--line); border-radius: 12px; background: rgba(255, 255, 255, .03); }
    .ringkas .stat-angka { font-size: 1.15rem; }
  </style>
</head>
<body class="bg-light">

<?php include "navbar.php"; ?>

<div class="container py-4">
  <h4 class="mb-3">Profil Saya</h4>

  <?php if ($sukses): ?>
    <div class="alert alert-success"><?= htmlspecialchars($sukses) ?></div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-lg-6">
      <div class="profile-info mb-4">
        <div class="profil-kepala">
          <div class="avatar"><?= htmlspecialchars($inisial) ?></div>
          <div>
            <p class="profil-nama"><?= htmlspecialchars($akun["nama"]) ?></p>
            <div class="profil-email"><?= htmlspecialchars($akun["email"]) ?></div>
          </div>
        </div>

        <dl class="info-akun">
          <dt>Peran</dt>
          <dd><span class="badge text-bg-secondary"><?= $is_admin ? "Admin" : "User" ?></span></dd>
          <dt>Saldo</dt>
          <dd><?= rupiah($akun["saldo"]) ?></dd>
        </dl>

        <div class="row g-2">
          <?php foreach ($ringkasan as [$label, $nilai]): ?>
            <div class="col-6">
              <div class="ringkas">
                <div class="stat-label"><?= htmlspecialchars($label) ?></div>
                <div class="stat-angka"><?= htmlspecialchars($nilai) ?></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="mb-3">Ganti password</h5>
          <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>
          <form method="post" autocomplete="off">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Password lama</label>
              <input type="password" name="password_lama" class="form-control" autocomplete="current-password" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Password baru</label>
              <input type="password" name="password_baru" class="form-control" minlength="6" autocomplete="new-password" required>
              <div class="form-text text-muted">Minimal 6 karakter.</div>
            </div>
            <div class="mb-3">
              <label class="form-label">Ulangi password baru</label>
              <input type="password" name="password_ulang" class="form-control" minlength="6" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary w-100">Simpan Password</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

</body>
</html>
