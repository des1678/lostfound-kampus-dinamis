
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

$stmt = $pdo->prepare(
    'SELECT id, item_name, category, lost_location,
            lost_date, status
     FROM loss_reports
     WHERE student_id = ?
     ORDER BY id DESC'
);
$stmt->execute([$user['id']]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

function status_laporan(string $status): string
{
    $daftar = [
        'dilaporkan' => 'Dilaporkan',
        'diverifikasi' => 'Diverifikasi',
        'selesai' => 'Selesai'
    ];

    return $daftar[$status] ?? $status;
}

function warna_status_laporan(string $status): string
{
    $daftar = [
        'dilaporkan' => 'reported',
        'diverifikasi' => 'verified',
        'selesai' => 'completed'
    ];

    return $daftar[$status] ?? 'other';
}

$totalLaporan = count($reports);
$totalSelesai = 0;
$totalProses = 0;

foreach ($reports as $report) {
    if ($report['status'] === 'selesai') {
        $totalSelesai++;
    } else {
        $totalProses++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Saya | Lost & Found Campus</title>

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

        /* Summary */

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 15px;
            margin-bottom: 24px;
        }

        .summary-card {
            padding: 20px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            box-shadow: 0 5px 16px rgba(25,43,64,.03);
        }

        .summary-icon {
            width: 40px;
            height: 40px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            font-size: 18px;
        }

        .blue {
            background: #eaf1fc;
            color: #3768b1;
        }

        .orange {
            background: #fff3e6;
            color: #c47b24;
        }

        .green {
            background: #e6f6ef;
            color: #159477;
        }

        .summary-card p {
            margin: 14px 0 5px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 600;
        }

        .summary-number {
            color: var(--navy);
            font-size: 27px;
            font-weight: 900;
        }

        /* Report section */

        .report-panel {
            padding: 24px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            box-shadow: 0 5px 18px rgba(25,43,64,.035);
        }

        .report-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .report-heading h2 {
            margin: 0 0 7px;
            color: var(--navy);
            font-size: 18px;
        }

        .report-heading p {
            margin: 0;
            color: var(--muted);
            font-size: 11px;
        }

        .new-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 7px;
            padding: 12px 17px;
            border-radius: 9px;
            background: var(--emerald);
            color: white;
            text-decoration: none;
            font-size: 11px;
            font-weight: 800;
            white-space: nowrap;
            transition: .2s;
        }

        .new-button:hover {
            background: #10775f;
            transform: translateY(-1px);
        }

        /* Success message */

        .success-message {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 16px;
            margin-bottom: 20px;
            border: 1px solid #bce8d4;
            border-radius: 10px;
            background: #eaf8f0;
            color: #087b58;
            font-size: 11px;
            line-height: 1.6;
        }

        .success-icon {
            width: 24px;
            height: 24px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
            border-radius: 50%;
            background: #d1f0df;
            font-weight: 900;
        }

        /* Table */

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }

        th {
            padding: 15px 13px;
            background: #f7f9fb;
            color: #64748b;
            text-align: left;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .5px;
            white-space: nowrap;
        }

        th:first-child {
            border-radius: 8px 0 0 8px;
        }

        th:last-child {
            border-radius: 0 8px 8px 0;
        }

        td {
            padding: 16px 13px;
            border-bottom: 1px solid #f0f2f5;
            color: #64748b;
            font-size: 11px;
            line-height: 1.6;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fbfdfd;
        }

        tbody tr:last-child td {
            border-bottom: 0;
        }

        .item-name {
            color: var(--navy);
            font-size: 12px;
            font-weight: 800;
        }

        .item-category {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            background: #f0f5f4;
            color: var(--emerald);
            font-size: 10px;
            font-weight: 700;
        }

        .status {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 800;
            white-space: nowrap;
        }

        .status.reported {
            color: #a76a08;
            background: #fff4dc;
        }

        .status.verified {
            color: #315fba;
            background: #eaf1fc;
        }

        .status.completed {
            color: #087b58;
            background: #e5f6ef;
        }

        .status.other {
            color: #64748b;
            background: #edf1f5;
        }

        /* Empty state */

        .empty-state {
            padding: 55px 20px;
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
            margin: 0 auto 19px;
            max-width: 390px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .footer {
            padding: 28px 0 5px;
            color: #9aa5b2;
            text-align: center;
            font-size: 10px;
            line-height: 1.8;
        }

        @media (max-width: 700px) {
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

            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .summary-card {
                padding: 15px;
            }

            .summary-number {
                font-size: 24px;
            }

            .report-panel {
                padding: 17px;
            }

            .report-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .new-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="topbar">
        <div class="brand">
            <div class="brand-icon">▤</div>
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
        <a href="report_loss.php">＋ Lapor Kehilangan</a>
        <a href="my_reports.php" class="active">▤ Laporan Saya</a>
        <a href="my_claims.php">✓ Klaim Saya</a>
        <a href="logout.php">↪ Keluar</a>
    </nav>

    <section class="hero">
        <div class="hero-label">Student Service</div>

        <h1>Riwayat Laporan Saya</h1>

        <p>
            Pantau seluruh laporan kehilangan yang telah kamu kirimkan.
            Periksa informasi barang dan perkembangan status laporan
            melalui halaman ini.
        </p>
    </section>

    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-icon blue">▤</div>
            <p>Total Laporan</p>
            <div class="summary-number">
                <?= number_format($totalLaporan) ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon orange">◷</div>
            <p>Dalam Proses</p>
            <div class="summary-number">
                <?= number_format($totalProses) ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon green">✓</div>
            <p>Laporan Selesai</p>
            <div class="summary-number">
                <?= number_format($totalSelesai) ?>
            </div>
        </div>

    </section>

    <section class="report-panel">

        <div class="report-heading">
            <div>
                <h2>Daftar Laporan Kehilangan</h2>
                <p>Data laporan yang tercatat atas akun mahasiswa ini.</p>
            </div>

            <a href="report_loss.php" class="new-button">
                ＋ Buat Laporan Baru
            </a>
        </div>

        <?php if (isset($_GET['submitted'])): ?>

            <div class="success-message">
                <span class="success-icon">✓</span>
                <span>
                    Laporan kehilangan berhasil disimpan.
                    Kamu dapat memantau perkembangannya melalui daftar ini.
                </span>
            </div>

        <?php endif; ?>

        <?php if (!$reports): ?>

            <div class="empty-state">
                <div class="empty-icon">▤</div>

                <h3>Belum Ada Laporan</h3>

                <p>
                    Kamu belum membuat laporan kehilangan.
                    Silakan buat laporan baru jika ada barang yang hilang
                    di lingkungan kampus.
                </p>

                <a href="report_loss.php" class="new-button">
                    ＋ Buat Laporan Pertama
                </a>
            </div>

        <?php else: ?>

            <div class="table-wrap">
                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Lokasi Kehilangan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($reports as $index => $report): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <span class="item-name">
                                        <?= h($report['item_name']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="item-category">
                                        <?= h($report['category']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= h($report['lost_location']) ?>
                                </td>

                                <td>
                                    <?= h($report['lost_date']) ?>
                                </td>

                                <td>
                                    <span class="status <?= h(warna_status_laporan($report['status'])) ?>">
                                        <?= h(status_laporan($report['status'])) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>
            </div>

        <?php endif; ?>

    </section>

    <footer class="footer">
        <strong>LOST & FOUND CAMPUS</strong>
        <br>
        Sistem Informasi Pengelolaan Barang Hilang dan Temuan
    </footer>

</div>

</body>
</html>
