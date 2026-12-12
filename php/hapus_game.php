<?php
require "koneksi.php";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
wajib_admin();


if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}
csrf_cek();

function selesai(string $tipe, string $pesan): void
{
    $_SESSION["flash_index"] = ["tipe" => $tipe, "pesan" => $pesan];
    header("Location: index.php");
    exit;
}

$id = (int) ($_POST["id"] ?? 0);

try {
    pastikan_tabel_refunds($conn); 
    $conn->begin_transaction();

    
    $stmt = $conn->prepare("SELECT id, judul, gambar, harga FROM games WHERE id = ? FOR UPDATE");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    if (!$game) {
        $conn->rollback();
        selesai("danger", "Game tidak ditemukan.");
    }
    $harga_sekarang = (int) $game["harga"];

    
    $stmt = $conn->prepare(
        "SELECT l.user_id,
                COALESCE(
                    (SELECT ti.harga
                       FROM transaction_items ti
                       JOIN transactions t ON t.id = ti.transaction_id
                      WHERE t.user_id = l.user_id AND ti.game_id = l.game_id
                      ORDER BY ti.id DESC LIMIT 1),
                    ?
                ) AS jumlah
           FROM library l
          WHERE l.game_id = ?
          ORDER BY l.user_id" 
    );
    $stmt->bind_param("ii", $harga_sekarang, $id);
    $stmt->execute();
    $pemilik = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

   
    $tambah_saldo = $conn->prepare("UPDATE users SET saldo = saldo + ? WHERE id = ?");
    $catat_refund = $conn->prepare("INSERT INTO refunds (user_id, judul_game, jumlah) VALUES (?, ?, ?)");
    $total_refund = 0;
    $penerima     = 0; 
    foreach ($pemilik as $p) {
        $uid    = (int) $p["user_id"];
        $jumlah = (int) $p["jumlah"];

       
        if ($jumlah <= 0) {
            continue;
        }

        $tambah_saldo->bind_param("ii", $jumlah, $uid);
        $tambah_saldo->execute();

        $catat_refund->bind_param("isi", $uid, $game["judul"], $jumlah);
        $catat_refund->execute();

        $total_refund += $jumlah;
        $penerima++;
    }

    
    $stmt = $conn->prepare("SELECT id, transaction_id, harga FROM transaction_items WHERE game_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $item_game = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $hapus_item = $conn->prepare("DELETE FROM transaction_items WHERE id = ?");
    $hitung_sisa = $conn->prepare("SELECT COUNT(*) AS n FROM transaction_items WHERE transaction_id = ?");
    $hapus_trx  = $conn->prepare("DELETE FROM transactions WHERE id = ?");
    $kurangi_total = $conn->prepare("UPDATE transactions SET total = GREATEST(total - ?, 0) WHERE id = ?");
    foreach ($item_game as $it) {
        $item_id = (int) $it["id"];
        $trx_id  = (int) $it["transaction_id"];
        $harga_item = (int) $it["harga"];

        $hapus_item->bind_param("i", $item_id);
        $hapus_item->execute();

        $hitung_sisa->bind_param("i", $trx_id);
        $hitung_sisa->execute();
        $sisa = (int) $hitung_sisa->get_result()->fetch_assoc()["n"];

        if ($sisa === 0) {
            
            $hapus_trx->bind_param("i", $trx_id);
            $hapus_trx->execute();
        } else {
            
            $kurangi_total->bind_param("ii", $harga_item, $trx_id);
            $kurangi_total->execute();
        }
    }

    $stmt = $conn->prepare("DELETE FROM library WHERE game_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $stmt = $conn->prepare("DELETE FROM wishlist WHERE game_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $stmt = $conn->prepare("DELETE FROM games WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $conn->commit();

    
    hapus_gambar($game["gambar"]);

    $pesan = "Game \"" . $game["judul"] . "\" berhasil dihapus.";
    if ($penerima > 0) {
        $pesan .= " $penerima user yang sudah membeli mendapat refund, total " . rupiah($total_refund) . ".";
    }
    selesai("success", $pesan);
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    
    selesai("danger", "Terjadi kesalahan sistem. Game tidak dihapus dan tidak ada saldo yang berubah. (Detail: " . $e->getMessage() . ")");
}
