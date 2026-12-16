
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
    "SELECT c.id, c.proof_description, c.status,
            c.created_at, i.item_name
     FROM claims c
     JOIN items i ON i.id = c.item_id
     WHERE c.student_id = ?
     ORDER BY c.id DESC"
);
$stmt->execute([$user['id']]);
$claims = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = [
    'menunggu' => 'Menunggu Pemeriksaan',
    'disetujui' => 'Disetujui - Menunggu Serah Terima',
    'ditolak' => 'Ditolak',
    'selesai' => 'Selesai'
];

function warna_status_klaim(string $status): string
{
    $daftar = [
        'menunggu' => 'waiting',
        'disetujui' => 'approved',
        'ditolak' => 'rejected',
        'selesai' => 'completed'
    ];

    return $daftar[$status] ?? 'other';
}

$totalKlaim = count($claims);
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalSelesai = 0;
$totalDitolak = 0;

foreach ($claims as $claim) {
    switch ($claim['status']) {
        case 'menunggu':
            $totalMenunggu++;
            break;
        case 'disetujui':
            $totalDisetujui++;
            break;
        case 'selesai':
            $totalSelesai++;
            break;
        case 'ditolak':
            $totalDitolak++;
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Klaim Saya | Lost & Found Campus</title>

    <link rel="stylesheet" href="style.css">

    <style>
        :root {
            --navy: #142b45;
            --emerald: #159477;
            --background: #f5f7fa;
            --muted: #8290a2;
            --border: #e9edf2;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: #26364a;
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
            grid-template-columns: repeat(4, minmax(0, 1fr));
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

        .red {
            background: #fff0f0;
            color: #c65353;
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

        /* Main panel */

        .claim-panel {
            padding: 24px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            box-shadow: 0 5px 18px rgba(25,43,64,.035);
        }

        .panel-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .panel-heading h2 {
            margin: 0 0 7px;
            color: var(--navy);
            font-size: 18px;
        }

        .panel-heading p {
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

        /* Claim cards */

        .claim-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .claim-card {
            padding: 21px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: white;
            transition: .2s;
        }

        .claim-card:hover {
            border-color: #b8d9d0;
            box-shadow: 0 8px 22px rgba(25,43,64,.06);
            transform: translateY(-2px);
        }

        .claim-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 17px;
        }

        .claim-number {
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
        }

        .claim-card h3 {
            margin: 7px 0 0;
            color: var(--navy);
            font-size: 17px;
        }

        .status {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 800;
            line-height: 1.5;
        }

        .status.waiting {
            color: #a76a08;
            background: #fff4dc;
        }

        .status.approved {
            color: #315fba;
            background: #eaf1fc;
        }

        .status.rejected {
            color: #bd4242;
            background: #fff0f0;
        }

        .status.completed {
            color: #087b58;
            background: #e5f6ef;
        }

        .status.other {
            color: #64748b;
            background: #edf1f5;
        }

        .claim-divider {
            height: 1px;
            background: #edf0f3;
            margin: 15px 0;
        }

        .claim-info {
            margin-bottom: 14px;
        }

        .claim-info-label {
            margin-bottom: 6px;
            color: var(--muted);
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .claim-info-value {
            color: #46566a;
            font-size: 12px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .claim-date {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--muted);
            font-size: 10px;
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
            background: #e8f6f1;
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

        @media (max-width: 850px) {
            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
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

            .claim-panel {
                padding: 17px;
            }

            .panel-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .new-button {
                width: 100%;
            }

            .claim-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="topbar">
        <div class="brand">
            <div class="brand-icon">✓</div>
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
        <a href="my_reports.php">▤ Laporan Saya</a>
        <a href="my_claims.php" class="active">✓ Klaim Saya</a>
        <a href="logout.php">↪ Keluar</a>
    </nav>

    <section class="hero">
        <div class="hero-label">Student Service</div>

        <h1>Riwayat Klaim Barang</h1>

        <p>
            Pantau seluruh pengajuan klaim barang temuan yang telah kamu kirimkan.
            Periksa status pemeriksaan petugas dan informasi proses
            serah terima barang melalui halaman ini.
        </p>
    </section>

    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-icon blue">▤</div>
            <p>Total Klaim</p>
            <div class="summary-number">
                <?= number_format($totalKlaim) ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon orange">◷</div>
            <p>Menunggu Pemeriksaan</p>
            <div class="summary-number">
                <?= number_format($totalMenunggu) ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon green">✓</div>
            <p>Disetujui</p>
            <div class="summary-number">
                <?= number_format($totalDisetujui) ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon red">×</div>
            <p>Ditolak</p>
            <div class="summary-number">
                <?= number_format($totalDitolak) ?>
            </div>
        </div>

    </section>

    <section class="claim-panel">

        <div class="panel-heading">
            <div>
                <h2>Daftar Pengajuan Klaim</h2>
                <p>Seluruh klaim yang tercatat pada akun mahasiswa ini.</p>
            </div>

            <a href="search_items.php" class="new-button">
                ⌕ Cari Barang Temuan
            </a>
        </div>

        <?php if (isset($_GET['submitted'])): ?>

            <div class="success-message">
                <span class="success-icon">✓</span>
                <span>
                    Klaim berhasil dikirim dan sedang menunggu pemeriksaan petugas.
                    Pantau perkembangannya melalui halaman ini.
                </span>
            </div>

        <?php endif; ?>

        <?php if (!$claims): ?>

            <div class="empty-state">
                <div class="empty-icon">✓</div>

                <h3>Belum Ada Pengajuan Klaim</h3>

                <p>
                    Kamu belum mengajukan klaim barang temuan.
                    Silakan cari barang yang sesuai dengan milikmu
                    dan ajukan klaim jika barang tersebut ditemukan.
                </p>

                <a href="search_items.php" class="new-button">
                    ⌕ Cari Barang Temuan
                </a>
            </div>

        <?php else: ?>

            <div class="claim-grid">

                <?php foreach ($claims as $claim): ?>

                    <article class="claim-card">

                        <div class="claim-top">
                            <div>
                                <div class="claim-number">
                                    PENGAJUAN KLAIM #<?= (int) $claim['id'] ?>
                                </div>

                                <h3><?= h($claim['item_name']) ?></h3>
                            </div>

                            <span class="status <?= h(warna_status_klaim($claim['status'])) ?>">
                                <?= h($labels[$claim['status']] ?? $claim['status']) ?>
                            </span>
                        </div>

                        <div class="claim-divider"></div>

                        <div class="claim-info">
                            <div class="claim-info-label">
                                Ciri-ciri / Bukti Kepemilikan
                            </div>

                            <div class="claim-info-value">
                                <?= h($claim['proof_description']) ?>
                            </div>
                        </div>

                        <div class="claim-divider"></div>

                        <div class="claim-date">
                            ◷ Tanggal pengajuan:
                            <?= h($claim['created_at']) ?>
                        </div>

                    </article>

                <?php endforeach; ?>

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
