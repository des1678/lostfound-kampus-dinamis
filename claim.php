
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_login();

if ($_SESSION['user']['role'] !== 'mahasiswa') {
    http_response_code(403);
    exit('Halaman ini khusus mahasiswa.');
}

$error = '';

$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    $bukti = trim($_POST['proof_description'] ?? '');

    if (!$itemId || $bukti === '') {
        $error = 'Silakan lengkapi bukti kepemilikan barang.';
    } else {
        try {
            $pdo->beginTransaction();

            // Mengunci data barang selama proses pengajuan.
            $stmt = $pdo->prepare(
                "SELECT id, item_name, status
                 FROM items
                 WHERE id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$itemId]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                throw new RuntimeException('Barang tidak ditemukan.');
            }

            if ($item['status'] !== 'tersedia') {
                throw new RuntimeException(
                    'Barang sudah tidak tersedia untuk diklaim.'
                );
            }

            // Mencegah pengajuan klaim aktif berulang.
            $stmt = $pdo->prepare(
                "SELECT id FROM claims
                 WHERE item_id = ?
                 AND status IN ('menunggu', 'disetujui')
                 LIMIT 1"
            );
            $stmt->execute([$itemId]);

            if ($stmt->fetch()) {
                throw new RuntimeException(
                    'Barang sudah memiliki pengajuan klaim aktif.'
                );
            }

            // Menyimpan pengajuan klaim mahasiswa.
            $stmt = $pdo->prepare(
                "INSERT INTO claims
                (item_id, student_id, proof_description, status, created_at)
                VALUES (?, ?, ?, 'menunggu', NOW())"
            );

            $stmt->execute([
                $itemId,
                $_SESSION['user']['id'],
                $bukti
            ]);

            $pdo->commit();

            header('Location: my_claims.php?submitted=1');
            exit;

        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = 'Terjadi kesalahan saat mengirim klaim. Silakan coba kembali.';
        }
    }
}

// Mengambil informasi barang.
if (!$itemId) {
    http_response_code(400);
    exit('ID barang tidak valid.');
}

$stmt = $pdo->prepare(
    "SELECT id, item_name, category, found_location,
            found_date, description_public, status
     FROM items
     WHERE id = ?"
);
$stmt->execute([$itemId]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    http_response_code(404);
    exit('Barang tidak ditemukan.');
}

if ($item['status'] !== 'tersedia') {
    $error = 'Barang ini sudah tidak tersedia untuk diklaim.';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Klaim | LOST & FOUND</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f3f6f5;
            color: #263640;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .container {
            max-width: 850px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .header {
            background: linear-gradient(115deg, #142d3e, #087f5b);
            color: white;
            padding: 30px;
            border-radius: 18px;
            margin-bottom: 22px;
        }

        .header small {
            color: #a9e5ca;
            letter-spacing: 2px;
            font-weight: bold;
        }

        .header h1 {
            margin: 12px 0 8px;
            font-size: 27px;
        }

        .header p {
            color: #d0e7dc;
            margin: 0;
            font-size: 13px;
        }

        .card {
            background: white;
            border: 1px solid #e8eeeb;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 6px 20px rgba(20,45,62,.04);
            margin-bottom: 20px;
        }

        .card h2 {
            color: #142d3e;
            font-size: 18px;
            margin-top: 0;
        }

        .item-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .info-label {
            display: block;
            color: #84918d;
            font-size: 11px;
            margin-bottom: 6px;
        }

        .info-value {
            color: #263640;
            font-size: 13px;
            font-weight: 600;
        }

        label {
            display: block;
            color: #263640;
            font-weight: 700;
            font-size: 13px;
            margin: 18px 0 8px;
        }

        textarea {
            width: 100%;
            min-height: 130px;
            padding: 13px;
            border: 1px solid #dce6e1;
            border-radius: 10px;
            resize: vertical;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        textarea:focus {
            border-color: #087f5b;
            box-shadow: 0 0 0 3px rgba(8,127,91,.08);
        }

        .hint {
            color: #84918d;
            font-size: 11px;
            line-height: 1.6;
            margin-top: 8px;
        }

        .button {
            display: inline-block;
            border: none;
            border-radius: 9px;
            padding: 12px 18px;
            font-weight: 700;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
            margin-top: 18px;
        }

        .submit {
            background: #087f5b;
            color: white;
        }

        .back {
            background: #edf3f0;
            color: #263640;
            margin-left: 7px;
        }

        .notice {
            padding: 13px 15px;
            border-radius: 9px;
            font-size: 12px;
            margin-bottom: 18px;
        }

        .error {
            background: #fff0f0;
            border: 1px solid #f5d0d0;
            color: #b91c1c;
        }

        @media (max-width: 600px) {
            .container {
                margin: 20px auto;
                padding: 0 14px;
            }

            .header, .card {
                padding: 21px;
            }

            .item-info {
                grid-template-columns: 1fr;
            }

            .button {
                width: 100%;
                text-align: center;
                margin-left: 0;
            }
        }
    </style>
</head>

<body>
<main class="container">

    <header class="header">
        <small>LOST & FOUND · CAMPUS SYSTEM</small>
        <h1>Ajukan Klaim Barang</h1>
        <p>Lengkapi informasi untuk membuktikan bahwa barang tersebut milik Anda.</p>
    </header>

    <section class="card">
        <h2>Informasi Barang</h2>

        <div class="item-info">
            <div>
                <span class="info-label">Nama Barang</span>
                <div class="info-value"><?= h($item['item_name']) ?></div>
            </div>

            <div>
                <span class="info-label">Kategori</span>
                <div class="info-value"><?= h($item['category']) ?></div>
            </div>

            <div>
                <span class="info-label">Lokasi Ditemukan</span>
                <div class="info-value"><?= h($item['found_location']) ?></div>
            </div>

            <div>
                <span class="info-label">Tanggal Ditemukan</span>
                <div class="info-value"><?= h($item['found_date']) ?></div>
            </div>
        </div>

        <?php if (!empty($item['description_public'])): ?>
            <p class="hint">
                Keterangan barang: <?= h($item['description_public']) ?>
            </p>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Bukti Kepemilikan</h2>

        <?php if ($error !== ''): ?>
            <div class="notice error"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if ($item['status'] === 'tersedia'): ?>
            <form method="post">
                <input type="hidden" name="item_id"
                       value="<?= (int) $item['id'] ?>">

                <label for="proof_description">
                    Jelaskan ciri khusus barang yang Anda klaim *
                </label>

                <textarea
                    id="proof_description"
                    name="proof_description"
                    required
                    maxlength="2000"
                    placeholder="Contoh: Barang tersebut memiliki gantungan kunci berwarna hitam dan terdapat stiker kecil di bagian belakang..."
                ></textarea>

                <p class="hint">
                    Jelaskan ciri yang hanya diketahui pemilik barang.
                    Petugas akan menggunakan informasi ini untuk memeriksa klaim Anda.
                </p>

                <button type="submit" class="button submit">
                    Kirim Pengajuan Klaim
                </button>

                <a href="search_items.php" class="button back">
                    Kembali
                </a>
            </form>
        <?php else: ?>
            <a href="search_items.php" class="button back">
                Kembali ke Pencarian
            </a>
        <?php endif; ?>
    </section>

</main>
</body>
</html>
