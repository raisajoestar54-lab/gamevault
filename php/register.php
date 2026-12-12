<?php
require "koneksi.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama     = trim($_POST["nama"]);
    $email    = trim($_POST["email"]);
    $password = $_POST["password"];

    if ($nama === "" || $email === "" || strlen($password) < 6) {
        $error = "Semua kolom wajib diisi, password minimal 6 karakter.";
    } else {
        
        $cek = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $cek->bind_param("s", $email);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = "Email sudah terdaftar.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $saldo_awal = 200000; // saldo percobaan
            $stmt = $conn->prepare("INSERT INTO users (nama, email, password, saldo) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $nama, $email, $hash, $saldo_awal);
            $stmt->execute();
            header("Location: login.php?daftar=berhasil");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 440px;">
  <div class="auth-box">
  <div class="auth-brand"><?= htmlspecialchars($nama_situs) ?></div>
  <h5 class="mb-4 text-center text-muted fw-normal">Daftar Akun</h5>
  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Nama</label>
      <input type="text" name="nama" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Email</label>
      <input type="email" name="email" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Password</label>
      <input type="password" name="password" class="form-control" required>
    </div>
    <button class="btn btn-primary w-100">Daftar</button>
  </form>
  <p class="mt-3">Sudah punya akun? <a href="login.php">Login</a></p>
  </div>
</div>
</body>
</html>