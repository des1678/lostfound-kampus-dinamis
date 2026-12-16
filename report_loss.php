
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_login();

if ($_SESSION['user']['role'] !== 'mahasiswa') {
    http_response_code(403);
    exit('Halaman ini khusus mahasiswa.');
}

$user = $_SESSION['user'];
$namaMahasiswa = $user['name'] ?? $user['email'] ?? 'Mahasiswa';

$error = '';

$nama = '';
$kategori = '';
$deskripsi = '';
$lokasi = '';
$tanggal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['item_name'] ?? '');
    $kategori = trim($_POST['category'] ?? '');
    $deskripsi = trim($_POST['description'] ?? '');
    $lokasi = trim($_POST['lost_location'] ?? '');
    $tanggal = $_POST['lost_date'] ?? '';

    if ($nama === '' || $kategori === '' || $lokasi === '' || $tanggal === '') {
        $error = 'Nama barang, kategori, lokasi, dan tanggal wajib diisi.';
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) ||
        !checkdate(
            (int) substr($tanggal, 5, 2),
            (int) substr($tanggal, 8, 2),
            (int) substr($tanggal, 0, 4)
        )
    ) {
        $error = 'Tanggal kehilangan tidak valid.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO loss_reports
            (student_id, item_name, category, description,
             lost_location, lost_date)
            VALUES (?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $user['id'],
            $nama,
            $kategori,
            $deskripsi,
            $lokasi,
            $tanggal
        ]);

        header('Location: my_reports.php?submitted=1');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporkan Barang Hilang | Lost & Found Campus</title>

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
            width: min(1100px, 94%);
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
            margin-bottom: 23px;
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
            max-width: 650px;
            margin: 0;
            color: #d1e3e4;
            font-size: 13px;
            line-height: 1.7;
        }

        /* Form */

        .form-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 290px;
            align-items: start;
            gap: 20px;
        }

        .form-card,
        .info-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            box-shadow: 0 5px 18px rgba(25,43,64,.035);
        }

        .form-card {
            padding: 27px;
        }

        .form-heading {
            padding-bottom: 19px;
            margin-bottom: 20px;
            border-bottom: 1px solid #f0f2f5;
        }

        .form-heading h2 {
            margin: 0 0 7px;
            color: var(--navy);
            font-size: 19px;
        }

        .form-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.6;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .form-group {
            min-width: 0;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--navy);
            font-size: 11px;
            font-weight: 800;
        }

        .required {
            color: #dc5555;
        }

        .form-control {
            width: 100%;
            min-height: 45px;
            padding: 11px 13px;
            border: 1px solid #e0e7ee;
            border-radius: 9px;
            background: #fafbfd;
            color: var(--text);
            font-family: inherit;
            font-size: 12px;
            outline: none;
            transition: .2s;
        }

        .form-control:focus {
            border-color: var(--emerald);
            background: white;
            box-shadow: 0 0 0 3px rgba(21,148,119,.1);
        }

        textarea.form-control {
            min-height: 115px;
            resize: vertical;
            line-height: 1.6;
        }

        .form-control::placeholder {
            color: #aab4c0;
        }

        .help-text {
            margin-top: 7px;
            color: #9aa5b2;
            font-size: 10px;
            line-height: 1.5;
        }

        .error-message {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            padding: 14px;
            margin-bottom: 20px;
            border: 1px solid #f3c5c5;
            border-radius: 10px;
            background: #fff1f1;
            color: #b42323;
            font-size: 11px;
            line-height: 1.6;
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #f0f2f5;
        }

        .submit-button,
        .cancel-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 44px;
            padding: 0 20px;
            border: 0;
            border-radius: 9px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 800;
            cursor: pointer;
            transition: .2s;
        }

        .submit-button {
            background: var(--emerald);
            color: white;
        }

        .submit-button:hover {
            background: #10775f;
            transform: translateY(-1px);
        }

        .cancel-button {
            background: #f0f3f6;
            color: #64748b;
        }

        .cancel-button:hover {
            background: #e4e9ef;
        }

        /* Info panel */

        .info-card {
            padding: 23px;
        }

        .info-icon {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            margin-bottom: 16px;
            border-radius: 14px;
            background: var(--emerald-light);
            color: var(--emerald);
            font-size: 22px;
        }

        .info-card h3 {
            margin: 0 0 9px;
            color: var(--navy);
            font-size: 15px;
        }

        .info-card > p {
            margin: 0 0 19px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
        }

        .info-list {
            display: grid;
            gap: 15px;
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            color: #64748b;
            font-size: 11px;
            line-height: 1.6;
        }

        .info-check {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--emerald-light);
            color: var(--emerald);
            font-weight: 900;
        }

        .info-divider {
            margin: 20px 0;
            border: 0;
            border-top: 1px solid #f0f2f5;
        }

        .history-link {
            display: block;
            padding: 12px;
            border: 1px solid #dcefe8;
            border-radius: 9px;
            color: var(--emerald);
            text-align: center;
            text-decoration: none;
            font-size: 11px;
            font-weight: 800;
            transition: .2s;
        }

        .history-link:hover {
            background: var(--emerald-light);
        }

        .footer {
            padding: 28px 0 5px;
            color: #9aa5b2;
            text-align: center;
            font-size: 10px;
            line-height: 1.8;
        }

        @media (max-width: 850px) {
            .form-layout {
                grid-template-columns: 1fr;
            }

            .info-card {
                order: 2;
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

            .navigation a {
                padding: 9px 11px;
                font-size: 10px;
            }

            .form-card {
                padding: 19px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .form-actions {
                flex-direction: column;
            }

            .submit-button,
            .cancel-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="topbar">
        <div class="brand">
            <div class="brand-icon">＋</div>
            <div>
                <div class="brand-name">LOST & FOUND</div>
                <div class="brand-subtitle">Campus Management System</div>
            </div>
        </div>

        <div class="user-chip">
            ● <?= h($namaMahasiswa) ?> · Mahasiswa
        </div>
    </header>

    <nav class="navigation">
        <a href="index.php">⌂ Dashboard</a>
        <a href="search_items.php">⌕ Cari Barang</a>
        <a href="report_loss.php" class="active">＋ Lapor Kehilangan</a>
        <a href="my_reports.php">▤ Laporan Saya</a>
        <a href="my_claims.php">✓ Klaim Saya</a>
        <a href="logout.php">↪ Keluar</a>
    </nav>

    <section class="hero">
        <div class="hero-label">Student Service</div>

        <h1>Laporkan Barang Hilang</h1>

        <p>
            Kehilangan barang di lingkungan kampus?
            Isi formulir laporan berikut dengan informasi yang jelas
            agar petugas dapat membantu proses pencarian.
        </p>
    </section>

    <div class="form-layout">

        <section class="form-card">

            <div class="form-heading">
                <h2>Formulir Laporan Kehilangan</h2>
                <p>
                    Lengkapi informasi barang yang hilang.
                    Kolom bertanda <span class="required">*</span> wajib diisi.
                </p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="error-message">
                    <strong>!</strong>
                    <span><?= h($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="report_loss.php">

                <div class="form-grid">

                    <div class="form-group">
                        <label for="item_name">
                            Nama Barang <span class="required">*</span>
                        </label>

                        <input
                            class="form-control"
                            type="text"
                            id="item_name"
                            name="item_name"
                            maxlength="150"
                            placeholder="Contoh: Dompet hitam"
                            value="<?= h($nama) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="category">
                            Kategori Barang <span class="required">*</span>
                        </label>

                        <select
                            class="form-control"
                            id="category"
                            name="category"
                            required
                        >
                            <option value="">-- Pilih kategori --</option>

                            <?php
                            $kategoriList = [
                                'Elektronik',
                                'Dompet dan Tas',
                                'Dokumen',
                                'Aksesori',
                                'Pakaian',
                                'Lainnya'
                            ];
                            ?>

                            <?php foreach ($kategoriList as $pilihan): ?>
                                <option
                                    value="<?= h($pilihan) ?>"
                                    <?= $kategori === $pilihan ? 'selected' : '' ?>
                                >
                                    <?= h($pilihan) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group full">
                        <label for="description">
                            Ciri-ciri dan Deskripsi Barang
                        </label>

                        <textarea
                            class="form-control"
                            id="description"
                            name="description"
                            rows="4"
                            placeholder="Tuliskan warna, merek, bentuk, atau ciri khusus barang..."
                        ><?= h($deskripsi) ?></textarea>

                        <div class="help-text">
                            Jangan mencantumkan PIN, kata sandi, atau informasi rahasia.
                        </div>
                    </div>

                    <div class="form-group full">
                        <label for="lost_location">
                            Lokasi Terakhir Terlihat <span class="required">*</span>
                        </label>

                        <input
                            class="form-control"
                            type="text"
                            id="lost_location"
                            name="lost_location"
                            maxlength="200"
                            placeholder="Contoh: Gedung B, lantai 2, ruang kelas 205"
                            value="<?= h($lokasi) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="lost_date">
                            Tanggal Kehilangan <span class="required">*</span>
                        </label>

                        <input
                            class="form-control"
                            type="date"
                            id="lost_date"
                            name="lost_date"
                            value="<?= h($tanggal) ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" class="submit-button">
                        Kirim Laporan →
                    </button>

                    <a href="index.php" class="cancel-button">
                        Kembali ke Dashboard
                    </a>

                </div>

            </form>

        </section>

        <aside class="info-card">

            <div class="info-icon">✦</div>

            <h3>Petunjuk Pelaporan</h3>

            <p>
                Pastikan informasi yang kamu masukkan benar
                agar petugas dapat memahami laporan kehilangan.
            </p>

            <div class="info-list">

                <div class="info-item">
                    <span class="info-check">✓</span>
                    <span>
                        Gunakan nama barang yang jelas dan mudah dikenali.
                    </span>
                </div>

                <div class="info-item">
                    <span class="info-check">✓</span>
                    <span>
                        Pilih kategori yang paling sesuai dengan barang.
                    </span>
                </div>

                <div class="info-item">
                    <span class="info-check">✓</span>
                    <span>
                        Jelaskan ciri-ciri barang secara detail.
                    </span>
                </div>

                <div class="info-item">
                    <span class="info-check">✓</span>
                    <span>
                        Masukkan lokasi dan tanggal kehilangan dengan benar.
                    </span>
                </div>

            </div>

            <hr class="info-divider">

            <a href="my_reports.php" class="history-link">
                Lihat Riwayat Laporan →
            </a>

        </aside>

    </div>

    <footer class="footer">
        <strong>LOST & FOUND CAMPUS</strong>
        <br>
        Sistem Informasi Pengelolaan Barang Hilang dan Temuan
    </footer>

</div>

</body>
</html>
