
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_login();

if ($_SESSION['user']['role'] !== 'mahasiswa') {
    http_response_code(403);
    exit('Halaman ini khusus mahasiswa.');
}

$user = $_SESSION['user'];
$nama = $user['name'] ?? $user['email'] ?? 'Mahasiswa';

$keyword = trim($_GET['q'] ?? '');

$sql = "SELECT id, item_name, category, description_public,
               found_location, found_date, status
        FROM items
        WHERE status IN ('tersedia', 'diklaim')";

$params = [];

if ($keyword !== '') {
    $sql .= " AND (
        item_name LIKE ?
        OR category LIKE ?
        OR found_location LIKE ?
    )";

    $term = '%' . $keyword . '%';
    $params = [$term, $term, $term];
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalHasil = count($items);

function badgeStatus($status): string
{
    return $status === 'tersedia' ? 'available' : 'claimed';
}

function labelStatus($status): string
{
    return $status === 'tersedia' ? 'Tersedia' : 'Sedang Diklaim';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Barang Temuan | Lost & Found Campus</title>

    <link rel="stylesheet" href="style.css">

    <style>
        :root {
            --navy: #142b45;
            --navy-dark: #0d1e32;
            --emerald: #159477;
            --emerald-light: #e8f6f1;
            --background: #f5f7fa;
            --text: #26364a;
            --muted: #8290a2;
            --border: #e9edf2;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
        }

        .container {
            width: min(1200px, 94%);
            margin: auto;
            padding: 28px 0 50px;
        }

        /* Header */

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand-icon {
            width: 45px;
            height: 45px;
            display: grid;
            place-items: center;
            background: var(--navy);
            color: white;
            border-radius: 13px;
            font-size: 22px;
        }

        .brand-name {
            color: var(--navy);
            font-size: 16px;
            font-weight: 900;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            margin-top: 4px;
            color: var(--muted);
            font-size: 10px;
        }

        .user-chip {
            padding: 10px 15px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 30px;
            color: var(--navy);
            font-size: 11px;
            font-weight: 700;
        }

        /* Navigation */

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 25px;
        }

        .navigation a {
            padding: 11px 15px;
            border: 1px solid var(--border);
            border-radius: 9px;
            background: white;
            color: #64748b;
            text-decoration: none;
            font-size: 11px;
            font-weight: 700;
            transition: .2s;
        }

        .navigation a:hover,
        .navigation a.active {
            background: var(--navy);
            border-color: var(--navy);
            color: white;
        }

        /* Hero */

        .hero {
            position: relative;
            overflow: hidden;
            padding: 32px;
            border-radius: 20px;
            color: white;
            background: linear-gradient(
                115deg,
                #10243b,
                #174e55 75%,
                #159477
            );
            box-shadow: 0 10px 28px rgba(20,43,69,.12);
            margin-bottom: 22px;
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 230px;
            height: 230px;
            right: -60px;
            top: -115px;
            border: 1px solid rgba(255,255,255,.14);
            border-radius: 50%;
            box-shadow:
                0 0 0 30px rgba(255,255,255,.035),
                0 0 0 60px rgba(255,255,255,.025);
        }

        .hero-label {
            color: #a8e4d2;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .hero h1 {
            margin: 12px 0 9px;
            color: white;
            font-size: clamp(24px, 3vw, 32px);
        }

        .hero p {
            max-width: 620px;
            margin: 0;
            color: #d1e3e4;
            font-size: 13px;
            line-height: 1.7;
        }

        /* Search */

        .search-panel {
            padding: 23px;
            margin-bottom: 25px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            box-shadow: 0 5px 18px rgba(25,43,64,.035);
        }

        .search-title {
            margin: 0 0 7px;
            color: var(--navy);
            font-size: 16px;
        }

        .search-description {
            margin: 0 0 18px;
            color: var(--muted);
            font-size: 12px;
        }

        .search-form {
            display: flex;
            gap: 10px;
        }

        .search-input-wrap {
            position: relative;
            flex: 1;
        }

        .search-input {
            width: 100%;
            height: 48px;
            padding: 0 15px 0 43px;
            border: 1px solid #e0e7ee;
            border-radius: 10px;
            background: #fafbfd;
            outline: none;
            color: var(--text);
            font-size: 13px;
            transition: .2s;
        }

        .search-input:focus {
            border-color: var(--emerald);
            box-shadow: 0 0 0 3px rgba(21,148,119,.1);
        }

        .search-symbol {
            position: absolute;
            left: 15px;
            top: 13px;
            color: var(--muted);
            font-size: 17px;
        }

        .search-button {
            height: 48px;
            padding: 0 24px;
            border: 0;
            border-radius: 10px;
            background: var(--emerald);
            color: white;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            transition: .2s;
        }

        .search-button:hover {
            background: #10775f;
            transform: translateY(-1px);
        }

        .reset-link {
            display: inline-block;
            margin-top: 15px;
            color: var(--emerald);
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
        }

        .reset-link:hover {
            text-decoration: underline;
        }

        /* Results */

        .result-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin: 28px 0 16px;
        }

        .result-heading h2 {
            margin: 0;
            color: var(--navy);
            font-size: 19px;
        }

        .result-heading p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 11px;
        }

        .result-count {
            padding: 8px 13px;
            border-radius: 30px;
            background: var(--emerald-light);
            color: var(--emerald);
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
        }

        .item-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
        }

        .item-card {
            position: relative;
            display: flex;
            flex-direction: column;
            padding: 21px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: 0 5px 17px rgba(25,43,64,.035);
            transition: .22s;
            min-width: 0;
        }

        .item-card:hover {
            transform: translateY(-4px);
            border-color: #a8d9ca;
            box-shadow: 0 12px 25px rgba(20,43,69,.08);
        }

        .item-card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 17px;
        }

        .item-icon {
            width: 44px;
            height: 44px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: #e8f6f1;
            color: var(--emerald);
            font-size: 21px;
        }

        .status {
            padding: 7px 10px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 800;
        }

        .status.available {
            color: #087b58;
            background: #e5f6ef;
        }

        .status.claimed {
            color: #a76a08;
            background: #fff4dc;
        }

        .item-card h3 {
            margin: 0 0 8px;
            color: var(--navy);
            font-size: 17px;
            overflow-wrap: anywhere;
        }

        .item-category {
            display: inline-block;
            margin-bottom: 14px;
            color: var(--emerald);
            font-size: 11px;
            font-weight: 700;
        }

        .item-description {
            min-height: 38px;
            margin: 0 0 17px;
            color: #7c8998;
            font-size: 11px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .item-details {
            display: grid;
            gap: 11px;
            padding: 15px 0;
            border-top: 1px solid #f0f2f5;
            border-bottom: 1px solid #f0f2f5;
        }

        .detail-row {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            color: #64748b;
            font-size: 11px;
            line-height: 1.5;
        }

        .detail-icon {
            width: 17px;
            flex-shrink: 0;
            color: var(--emerald);
            text-align: center;
        }

        .item-footer {
            margin-top: auto;
            padding-top: 17px;
        }

        .claim-button {
            display: block;
            width: 100%;
            padding: 12px;
            border-radius: 9px;
            background: var(--emerald);
            color: white;
            text-align: center;
            text-decoration: none;
            font-size: 11px;
            font-weight: 800;
            transition: .2s;
        }

        .claim-button:hover {
            background: #10775f;
        }

        .claimed-note {
            padding: 11px;
            border-radius: 9px;
            background: #fff7e8;
            color: #a76a08;
            text-align: center;
            font-size: 10px;
            font-weight: 700;
        }

        /* Empty state */

        .empty-state {
            padding: 55px 20px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            text-align: center;
        }

        .empty-icon {
            width: 65px;
            height: 65px;
            display: grid;
            place-items: center;
            margin: 0 auto 17px;
            border-radius: 20px;
            background: var(--emerald-light);
            color: var(--emerald);
            font-size: 28px;
        }

        .empty-state h3 {
            margin: 0 0 8px;
            color: var(--navy);
            font-size: 17px;
        }

        .empty-state p {
            margin: 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.6;
        }

        .footer {
            padding: 28px 0 5px;
            text-align: center;
            color: #9aa5b2;
            font-size: 10px;
            line-height: 1.8;
        }

        @media (max-width: 950px) {
            .item-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .container {
                width: 92%;
                padding-top: 18px;
            }

            .user-chip {
                display: none;
            }

            .hero {
                padding: 25px 21px;
            }

            .search-panel {
                padding: 18px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-button {
                width: 100%;
            }

            .item-grid {
                grid-template-columns: 1fr;
            }

            .result-heading {
                align-items: flex-start;
            }

            .navigation a {
                padding: 9px 11px;
                font-size: 10px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="topbar">
        <div class="brand">
            <div class="brand-icon">⌕</div>
            <div>
                <div class="brand-name">LOST & FOUND</div>
                <div class="brand-subtitle">Campus Management System</div>
            </div>
        </div>

        <div class="user-chip">
            ● <?= h($nama) ?> · Mahasiswa
        </div>
    </header>

    <nav class="navigation">
        <a href="index.php">⌂ Dashboard</a>
        <a href="search_items.php" class="active">⌕ Cari Barang</a>
        <a href="report_loss.php">＋ Lapor Kehilangan</a>
        <a href="my_reports.php">▤ Laporan Saya</a>
        <a href="my_claims.php">✓ Klaim Saya</a>
        <a href="logout.php">↪ Keluar</a>
    </nav>

    <section class="hero">
        <div class="hero-label">Student Service</div>
        <h1>Temukan Barang Anda</h1>
        <p>
            Cari barang yang ditemukan di lingkungan kampus.
            Gunakan pencarian untuk menemukan barang berdasarkan
            nama, kategori, atau lokasi penemuan.
        </p>
    </section>

    <section class="search-panel">
        <h2 class="search-title">Cari Barang Temuan</h2>
        <p class="search-description">
            Masukkan kata kunci untuk menemukan barang yang kamu cari.
        </p>

        <form method="get" action="search_items.php" class="search-form">
            <div class="search-input-wrap">
                <span class="search-symbol">⌕</span>
                <input
                    type="search"
                    name="q"
                    class="search-input"
                    value="<?= h($keyword) ?>"
                    placeholder="Contoh: dompet, dokumen, perpustakaan..."
                    autocomplete="off"
                >
            </div>

            <button type="submit" class="search-button">
                Cari Barang
            </button>
        </form>

        <?php if ($keyword !== ''): ?>
            <a href="search_items.php" class="reset-link">
                ✕ Hapus pencarian
            </a>
        <?php endif; ?>
    </section>

    <div class="result-heading">
        <div>
            <h2>Hasil Pencarian</h2>
            <p>
                <?= $keyword !== ''
                    ? 'Hasil untuk kata kunci: "' . h($keyword) . '"'
                    : 'Daftar barang temuan yang tercatat di sistem.' ?>
            </p>
        </div>

        <div class="result-count">
            <?= number_format($totalHasil) ?> Barang
        </div>
    </div>

    <?php if (!$items): ?>

        <section class="empty-state">
            <div class="empty-icon">⌕</div>

            <h3>
                <?= $keyword !== ''
                    ? 'Barang Tidak Ditemukan'
                    : 'Belum Ada Barang Temuan' ?>
            </h3>

            <p>
                <?= $keyword !== ''
                    ? 'Maaf, belum ada barang yang sesuai dengan kata kunci tersebut. Coba gunakan kata kunci lain.'
                    : 'Saat ini belum ada barang temuan yang tersedia untuk ditampilkan.' ?>
            </p>
        </section>

    <?php else: ?>

        <section class="item-grid">

            <?php foreach ($items as $item): ?>

                <article class="item-card">

                    <div class="item-card-top">
                        <div class="item-icon">▣</div>

                        <span class="status <?= badgeStatus($item['status']) ?>">
                            <?= h(labelStatus($item['status'])) ?>
                        </span>
                    </div>

                    <h3><?= h($item['item_name']) ?></h3>

                    <span class="item-category">
                        <?= h($item['category']) ?>
                    </span>

                    <p class="item-description">
                        <?= h($item['description_public'] ?: 'Tidak ada deskripsi tambahan.') ?>
                    </p>

                    <div class="item-details">

                        <div class="detail-row">
                            <span class="detail-icon">⌖</span>
                            <span><?= h($item['found_location']) ?></span>
                        </div>

                        <div class="detail-row">
                            <span class="detail-icon">▦</span>
                            <span><?= h($item['found_date']) ?></span>
                        </div>

                    </div>

                    <div class="item-footer">

                        <?php if ($item['status'] === 'tersedia'): ?>

                            <a
                                class="claim-button"
                                href="claim.php?id=<?= (int) $item['id'] ?>"
                            >
                                Ajukan Klaim →
                            </a>

                        <?php else: ?>

                            <div class="claimed-note">
                                Barang sedang dalam proses klaim
                            </div>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

    <?php endif; ?>

    <footer class="footer">
        <strong>LOST & FOUND CAMPUS</strong>
        <br>
        Sistem Informasi Pengelolaan Barang Hilang dan Temuan
    </footer>

</div>
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_login();

if ($_SESSION['user']['role'] !== 'mahasiswa') {
    http_response_code(403);
    exit('Halaman ini khusus mahasiswa.');
}

$user = $_SESSION['user'];
$itemId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $itemId = filter_input(INPUT_POST, 'item_id', FILTER_VALIDATE_INT);
    $bukti = trim($_POST['proof_description'] ?? '');

    if (!$itemId || $bukti === '') {
        $error = 'Bukti kepemilikan wajib diisi.';
    } else {
        try {
            $pdo->beginTransaction();

            // Kunci data barang agar tidak diklaim bersamaan.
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

            // Cegah mahasiswa mengajukan klaim berulang
            // untuk barang yang sama ketika klaim sebelumnya masih aktif.
            $stmt = $pdo->prepare(
                "SELECT id FROM claims
                 WHERE item_id = ?
                 AND student_id = ?
                 AND status IN ('menunggu', 'disetujui')
                 LIMIT 1"
            );
            $stmt->execute([$itemId, $user['id']]);

            if ($stmt->fetch()) {
                throw new RuntimeException(
                    'Kamu sudah memiliki pengajuan klaim aktif untuk barang ini.'
                );
            }

            $stmt = $pdo->prepare(
                "INSERT INTO claims
                 (item_id, student_id, proof_description, status, created_at)
                 VALUES (?, ?, ?, 'menunggu', NOW())"
            );

            $stmt->execute([
                $itemId,
                $user['id'],
                $bukti
            ]);

            $pdo->commit();

            header('Location: my_claims.php?submitted=1');
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Terjadi kesalahan saat mengirim klaim. Silakan coba kembali.';
        }
    }
}

// Ambil informasi barang.
$stmt = $pdo->prepare(
    "SELECT id, item_name, category, description_public,
            found_location, found_date, status
     FROM items
     WHERE id = ?"
);
$stmt->execute([$itemId ?: 0]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item) {
    http_response_code(404);
    exit('Barang tidak ditemukan.');
}

if ($item['status'] !== 'tersedia') {
    $error = 'Barang ini sudah tidak tersedia untuk diajukan klaim.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajukan Klaim | LOST & FOUND</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f6f5;
            color: #263640;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .container {
            width: min(760px, 92%);
            margin: 35px auto;
        }

        .header {
            padding: 30px;
            border-radius: 18px;
            color: white;
            background: linear-gradient(115deg, #142d3e, #087f5b);
            margin-bottom: 22px;
        }

        .header small {
            color: #a9e5ca;
            font-weight: bold;
            letter-spacing: 2px;
        }

        .header h1 {
            margin: 12px 0 7px;
            font-size: 27px;
        }

        .header p {
            margin: 0;
            color: #d0e7dc;
            font-size: 13px;
        }

        .card {
            padding: 27px;
            background: white;
            border: 1px solid #e8eeeb;
            border-radius: 16px;
            box-shadow: 0 5px 18px rgba(20,45,62,.04);
        }

        .item-info {
            padding: 18px;
            background: #f5faf7;
            border: 1px solid #e4f0e9;
            border-radius: 12px;
            margin-bottom: 23px;
        }

        .item-info h2 {
            margin: 0 0 12px;
            color: #142d3e;
            font-size: 20px;
        }

        .item-info p {
            margin: 7px 0;
            color: #64748b;
            font-size: 13px;
        }

        label {
            display: block;
            margin: 17px 0 8px;
            color: #263640;
            font-size: 13px;
            font-weight: 700;
        }

        textarea {
            width: 100%;
            min-height: 125px;
            padding: 13px;
            border: 1px solid #dce6e0;
            border-radius: 10px;
            font: inherit;
            font-size: 13px;
            resize: vertical;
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
        }

        .notice {
            padding: 13px 15px;
            border-radius: 9px;
            margin-bottom: 17px;
            font-size: 13px;
        }

        .error {
            background: #fff0f0;
            color: #b91c1c;
            border: 1px solid #f5d0d0;
        }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
        }

        .button {
            display: inline-block;
            padding: 12px 18px;
            border: 0;
            border-radius: 9px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .submit {
            background: #087f5b;
            color: white;
        }

        .back {
            background: #edf2ef;
            color: #344650;
        }

        @media (max-width: 550px) {
            .header, .card { padding: 21px; }
            .header h1 { font-size: 23px; }
            .actions { flex-direction: column; }
            .button { text-align: center; }
        }
    </style>
</head>
<body>

<main class="container">

    <header class="header">
        <small>LOST & FOUND · STUDENT SERVICE</small>
        <h1>Ajukan Klaim Barang</h1>
        <p>Lengkapi bukti kepemilikan agar petugas dapat memeriksa pengajuanmu.</p>
    </header>

    <section class="card">

        <?php if (!empty($error)): ?>
            <div class="notice error">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <div class="item-info">
            <h2><?= h($item['item_name']) ?></h2>
            <p><strong>Kategori:</strong> <?= h($item['category']) ?></p>
            <p><strong>Lokasi ditemukan:</strong> <?= h($item['found_location']) ?></p>
            <p><strong>Tanggal ditemukan:</strong> <?= h($item['found_date']) ?></p>
            <p><strong>Deskripsi:</strong> <?= h($item['description_public'] ?: '-') ?></p>
        </div>

        <?php if ($item['status'] === 'tersedia'): ?>

            <form method="post">
                <input type="hidden" name="item_id"
                       value="<?= (int) $item['id'] ?>">

                <label for="proof_description">
                    Bukti / Ciri Khusus Kepemilikan *
                </label>

                <textarea
                    id="proof_description"
                    name="proof_description"
                    required
                    maxlength="2000"
                    placeholder="Contoh: Barang tersebut milik saya. Terdapat gantungan kunci berwarna biru dan goresan kecil di bagian belakang."
                ><?= h($_POST['proof_description'] ?? '') ?></textarea>

                <p class="hint">
                    Jelaskan ciri khusus barang yang hanya diketahui pemilik.
                    Jangan menuliskan PIN, kata sandi, atau informasi rahasia.
                </p>

                <div class="actions">
                    <button type="submit" class="button submit">
                        Kirim Pengajuan Klaim
                    </button>

                    <a href="search_items.php" class="button back">
                        Kembali
                    </a>
                </div>
            </form>

        <?php else: ?>

            <div class="actions">
                <a href="search_items.php" class="button back">
                    Kembali ke Pencarian
                </a>
            </div>

        <?php endif; ?>

    </section>

</main>

</body>
</html>


</body>
</html>
