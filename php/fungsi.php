<?php

function csrf_token(): string
{
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}


function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . htmlspecialchars(csrf_token()) . '">';
}


function csrf_cek(): void
{
    $kirim = $_POST["csrf"] ?? "";
    if (!is_string($kirim) || !hash_equals($_SESSION["csrf"] ?? "", $kirim)) {
        http_response_code(403);
        die("Permintaan tidak valid (token CSRF salah). Kembali lalu muat ulang halaman.");
    }
}


function wajib_login(): void
{
    if (!isset($_SESSION["user_id"])) {
        header("Location: login.php");
        exit;
    }
}

function wajib_admin(): void
{
    if (!isset($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
        header("Location: index.php");
        exit;
    }
}



function rupiah($angka): string
{
    return "Rp " . number_format((int) $angka, 0, ",", ".");
}




function simpan_gambar(?array $f): array
{
    if (!$f || $f["error"] === UPLOAD_ERR_NO_FILE) {
        return ["nama" => null, "error" => ""];
    }

    $boleh = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];

    if ($f["error"] !== UPLOAD_ERR_OK) {
        return ["nama" => null, "error" => "Upload gambar gagal. Coba file lain."];
    }
    if ($f["size"] > 2 * 1024 * 1024) {
        return ["nama" => null, "error" => "Ukuran gambar maksimal 2 MB."];
    }

    $info = @getimagesize($f["tmp_name"]);
    if ($info === false || !isset($boleh[$info["mime"]])) {
        return ["nama" => null, "error" => "File harus berupa gambar JPG, PNG, atau WEBP."];
    }

    // nama acak, jangan pakai nama asli dari user
    $nama = bin2hex(random_bytes(8)) . "." . $boleh[$info["mime"]];
    if (!move_uploaded_file($f["tmp_name"], __DIR__ . "/uploads/" . $nama)) {
        return ["nama" => null, "error" => "Gagal menyimpan gambar. Pastikan folder uploads ada."];
    }
    return ["nama" => $nama, "error" => ""];
}


function hapus_gambar(?string $nama): void
{
    if (!$nama) {
        return;
    }
    $nama = basename($nama);
    $path = __DIR__ . "/uploads/" . $nama;
    if (is_file($path)) {
        @unlink($path);
    }
}


function pastikan_tabel_refunds(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS refunds (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            judul_game VARCHAR(150) NOT NULL,
            jumlah INT NOT NULL,
            dibaca TINYINT(1) NOT NULL DEFAULT 0,
            tanggal TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_dibaca (user_id, dibaca)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}


function pastikan_tabel_topups(mysqli $conn): void
{
    $conn->query(
        "CREATE TABLE IF NOT EXISTS topups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            jumlah INT NOT NULL,
            tanggal TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_topup_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}


function ambil_notifikasi_refund(mysqli $conn, int $user_id): array
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $stmt = $conn->prepare("SELECT id, judul_game, jumlah FROM refunds WHERE user_id = ? AND dibaca = 0 ORDER BY id");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $baris = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        return []; // tabel refunds belum ada = belum pernah ada refund
    }

    if ($baris) {
        $ids = implode(",", array_map("intval", array_column($baris, "id")));
        $conn->query("UPDATE refunds SET dibaca = 1 WHERE id IN ($ids)");
    }
    return $baris;
}




function daftar_genre(): array
{
    return ["Action", "Adventure", "RPG", "Shooter", "Racing", "Sports", "Strategy", "Simulation", "Sandbox", "Puzzle", "Horror", "Lainnya"];
}


function genre_ke_array($teks): array
{
    return ($teks === null || $teks === "") ? [] : explode(",", (string) $teks);
}

function genre_valid($genre): string
{
    $dipilih = is_array($genre) ? $genre : genre_ke_array($genre);
    $hasil   = array_values(array_filter(daftar_genre(), function ($g) use ($dipilih) {
        return in_array($g, $dipilih, true);
    }));
    return $hasil ? implode(",", $hasil) : "Lainnya";
}


function kotak_genre($terpilih = [], bool $kirim_otomatis = false): string
{
    $terpilih = is_array($terpilih) ? $terpilih : genre_ke_array($terpilih);
    $oto      = $kirim_otomatis ? ' onchange="this.form.submit()"' : "";
    $html     = '<div class="d-flex flex-wrap gap-2">';
    foreach (daftar_genre() as $g) {
        $id    = htmlspecialchars("genre_" . $g);
        $cek   = in_array($g, $terpilih, true) ? " checked" : "";
        $html .= '<input type="checkbox" class="btn-check" name="genre[]" id="' . $id . '" value="'
               . htmlspecialchars($g) . '" autocomplete="off"' . $cek . $oto . '>'
               . '<label class="btn btn-outline-primary btn-sm rounded-pill" for="' . $id . '">'
               . htmlspecialchars($g) . '</label>';
    }
    return $html . '</div>';
}


function badge_genre($teks): string
{
    $html = "";
    foreach (genre_ke_array($teks) as $g) {
        $html .= '<span class="badge text-bg-secondary me-1 mb-2">' . htmlspecialchars($g) . '</span>';
    }
    return $html;
}
