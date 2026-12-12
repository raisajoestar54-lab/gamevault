<?php
require "koneksi.php";
wajib_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

csrf_cek();

$user_id = (int) $_SESSION["user_id"];
$game_id = (int) ($_POST["game_id"] ?? 0);

if ($game_id <= 0) {
    $_SESSION["flash_index"] = [
        "tipe" => "danger",
        "pesan" => "Game tidak valid."
    ];
    header("Location: index.php");
    exit;
}


$stmt = $conn->prepare("SELECT id FROM games WHERE id = ?");
$stmt->bind_param("i", $game_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_assoc()) {
    $_SESSION["flash_index"] = ["tipe" => "danger", "pesan" => "Game tidak ditemukan."];
    header("Location: index.php");
    exit;
}


$stmt = $conn->prepare(
    "INSERT IGNORE INTO wishlist (user_id, game_id)
     VALUES (?, ?)"
);

$stmt->bind_param("ii", $user_id, $game_id);
$stmt->execute();

if ($stmt->affected_rows > 0) {
    $_SESSION["flash_index"] = [
        "tipe" => "success",
        "pesan" => "Game berhasil ditambahkan ke Wishlist!"
    ];
} else {
    $_SESSION["flash_index"] = [
        "tipe" => "success",
        "pesan" => "Game sudah ada di Wishlist kamu."
    ];
}

header("Location: index.php");
exit;
