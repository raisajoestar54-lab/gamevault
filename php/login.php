<?php
require "koneksi.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT id, nama, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["nama"]    = $user["nama"];
        $_SESSION["role"]    = $user["role"];

        $kembali = $_SESSION["return_to"] ?? "index.php";
        unset($_SESSION["return_to"]);
        header("Location: " . $kembali);
        exit;
    } else {
        $error = "Email atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Game Vault</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="style.css" rel="stylesheet">
  <script src="app.js" defer></script>
</head>
<body class="login-page">
  <div class="login-row">
    <div class="login-bg-col">
      <img src="../uploads/login-bg.jpg" class="login-bg-img" alt="">
      <a href="index.php" class="login-logo">
        <img src="../uploads/logo.svg" class="login-logo-img" alt="Game Vault">
        Game Vault
      </a>
    </div>
    <div class="login-form-col">
      <a href="index.php" class="login-close">×</a>
      <div class="login-box">
        <h2 class="login-title">Welcome back</h2>
        <p class="login-footer">Belum punya akun? <a href="register.php">Daftar</a></p>
        <?php if (isset($_GET["daftar"])): ?>
          <div class="login-alert login-alert-success">Pendaftaran berhasil, silakan login.</div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="login-alert login-alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post" class="login-form">
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <button class="btn btn-login w-100">Log in</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>
