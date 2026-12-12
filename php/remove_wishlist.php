<?php
require "koneksi.php";
wajib_login();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: wishlist.php");
    exit;
}

csrf_cek();

$user_id = (int) $_SESSION["user_id"];
$game_id = (int) ($_POST["game_id"] ?? 0);

$stmt = $conn->prepare(
    "DELETE FROM wishlist WHERE user_id = ? AND game_id = ?"
);

$stmt->bind_param("ii", $user_id, $game_id);
$stmt->execute();

$_SESSION["flash_index"] = [
    "tipe" => "success",
    "pesan" => "Game berhasil dihapus dari Wishlist."
];

header("Location: wishlist.php");
exit;
