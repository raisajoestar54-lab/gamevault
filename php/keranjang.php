<?php
require "koneksi.php";

$action = $_POST["action"] ?? $_GET["action"] ?? "";
$id     = (int) ($_POST["id"] ?? $_GET["id"] ?? 0);

if (!isset($_SESSION["cart"])) {
    $_SESSION["cart"] = [];
}

if ($action === "tambah" && $id > 0) {
    if (!in_array($id, $_SESSION["cart"], true)) {
        $_SESSION["cart"][] = $id;
    }
    $_SESSION["flash_cart"] = ["tipe" => "success", "pesan" => "Game ditambahkan ke keranjang."];
} elseif ($action === "hapus" && $id > 0) {
    $_SESSION["cart"] = array_values(array_filter($_SESSION["cart"], function ($gid) use ($id) {
        return $gid !== $id;
    }));
    $_SESSION["flash_cart"] = ["tipe" => "success", "pesan" => "Game dihapus dari keranjang."];
}

header("Location: " . ($_SERVER["HTTP_REFERER"] ?? "index.php"));
exit;
