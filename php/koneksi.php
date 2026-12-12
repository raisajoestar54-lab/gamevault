<?php
session_start();
$nama_situs = "Game Vault";

$conn = new mysqli("localhost", "root", "", "toko_game2");

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

require __DIR__ . "/fungsi.php";
