<?php
require "koneksi.php";
wajib_login();

$user_id = (int) $_SESSION["user_id"];

$flash = $_SESSION["flash_index"] ?? null;
unset($_SESSION["flash_index"]);

// Ambil daftar game wishlist menggunakan JOIN
$stmt = $conn->prepare("
    SELECT games.id, games.judul, games.harga,
           games.gambar, games.genre
    FROM wishlist
    JOIN games ON wishlist.game_id = games.id
    WHERE wishlist.user_id = ?
    ORDER BY wishlist.created_at DESC
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$games = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Wishlist - Game Vault</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link href="style.css" rel="stylesheet">
    <script src="app.js" defer></script>
</head>

<body class="bg-light">

<?php include "navbar.php"; ?>

<div class="container py-4">

    <h3 class="mb-4">♥ Wishlist Saya</h3>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash["tipe"] === "danger" ? "danger" : "success" ?>" <?= $flash["tipe"] === "danger" ? "" : "data-hilang" ?>>
            <?= htmlspecialchars($flash["pesan"]) ?>
        </div>
    <?php endif; ?>

    <?php if ($games->num_rows === 0): ?>

        <div class="alert alert-info">
            Wishlist kamu masih kosong.
        </div>

    <?php else: ?>

        <div class="row g-3">

            <?php while ($g = $games->fetch_assoc()): ?>

                <div class="col-md-4">
                    <div class="card h-100 shadow-sm">

                        <?php if (!empty($g["gambar"])): ?>
                            <img src="../uploads/<?= htmlspecialchars($g["gambar"]) ?>"
                                 class="card-img-top"
                                 style="height:180px;object-fit:cover;"
                                 alt=""
                                 onerror="this.outerHTML='<div class=&quot;cover-kosong&quot;>🎮</div>'">
                        <?php else: ?>
                        <div class="cover-kosong">🎮</div>
                        <?php endif; ?>

                        <div class="card-body">
                            <?= badge_genre($g["genre"]) ?>

                            <h5 class="mt-2 card-title"><a href="detail.php?id=<?= (int) $g["id"] ?>" class="stretched-link"><?= htmlspecialchars($g["judul"]) ?></a></h5>

                            <p class="fw-bold">
                                <?= rupiah($g["harga"]) ?>
                            </p>

                            <form method="post"
                                  action="remove_wishlist.php"
                                  class="d-inline">
                                <?= csrf_field() ?>

                                <input type="hidden"
                                       name="game_id"
                                       value="<?= (int) $g["id"] ?>">

                                <button type="submit"
                                        class="btn btn-outline-danger btn-sm">
                                    Hapus
                                </button>
                            </form>
                        </div>

                    </div>
                </div>

            <?php endwhile; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
