
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_petugas();

// Menghitung jumlah data pada setiap tabel.
$totalBarang = (int) $pdo
    ->query('SELECT COUNT(*) FROM items')
    ->fetchColumn();

$totalKehilangan = (int) $pdo
    ->query('SELECT COUNT(*) FROM loss_reports')
    ->fetchColumn();

$totalKlaim = (int) $pdo
    ->query('SELECT COUNT(*) FROM claims')
    ->fetchColumn();

$totalSerahTerima = (int) $pdo
    ->query('SELECT COUNT(*) FROM handovers')
    ->fetchColumn();

// Rekapitulasi status barang.
$rekapBarang = $pdo->query(
    'SELECT status, COUNT(*) AS jumlah
     FROM items
     GROUP BY status
     ORDER BY status'
)->fetchAll(PDO::FETCH_ASSOC);

// Rekapitulasi status klaim.
$rekapKlaim = $pdo->query(
    'SELECT status, COUNT(*) AS jumlah
     FROM claims
     GROUP BY status
     ORDER BY status'
)->fetchAll(PDO::FETCH_ASSOC);

// Laporan barang temuan terbaru.
$barangTerbaru = $pdo->query(
    'SELECT i.item_name, i.category, i.found_location,
            i.found_date, i.status, u.name AS staff_name
     FROM items i
     LEFT JOIN users u ON u.id = i.created_by
     ORDER BY i.id DESC
     LIMIT 10'
)->fetchAll(PDO::FETCH_ASSOC);

// Laporan kehilangan terbaru.
$kehilanganTerbaru = $pdo->query(
    'SELECT l.item_name, l.category, l.lost_location,
            l.lost_date, l.status, u.name AS student_name
     FROM loss_reports l
     JOIN users u ON u.id = l.student_id
     ORDER BY l.id DESC
     LIMIT 10'
)->fetchAll(PDO::FETCH_ASSOC);

// Riwayat serah terima terbaru.
$serahTerimaTerbaru = $pdo->query(
    'SELECT i.item_name, s.name AS student_name,
            p.name AS staff_name, h.handed_over_at
     FROM handovers h
     JOIN items i ON i.id = h.item_id
     JOIN users s ON s.id = h.student_id
     JOIN users p ON p.id = h.staff_id
     ORDER BY h.id DESC
     LIMIT 10'
)->fetchAll(PDO::FETCH_ASSOC);

function statusClass($status): string
{
    $status = strtolower(trim((string) $status));

    return match ($status) {
        'tersedia', 'disetujui', 'selesai', 'dikembalikan'
            => 'success',
        'menunggu', 'diklaim', 'diproses'
            => 'warning',
        'ditolak', 'hilang', 'dibatalkan'
            => 'danger',
        default => 'neutral'
    };
}

function statusLabel($status): string
{
    return ucwords(str_replace('_', ' ', (string) $status));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Sistem | Lost & Found Kampus</title>

    <link rel="stylesheet" href="style.css">

    <style>
        :root {
            --navy: #142b45;
            --navy-dark: #0d1e32;
            --emerald: #159477;
            --emerald-light: #e8f6f1;
            --text: #26364a;
            --muted: #8290a2;
            --border: #e9edf2;
            --surface: #ffffff;
            --background: #f5f7fa;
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

        .report-container {
            width: min(1440px, 94%);
            margin: 0 auto;
            padding: 30px 0 55px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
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
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: var(--navy);
            color: white;
            font-size: 22px;
        }

        .brand-name {
            font-size: 16px;
            font-weight: 800;
            color: var(--navy);
        }

        .brand-subtitle {
            margin-top: 3px;
            font-size: 11px;
            color: var(--muted);
        }

        .user-chip {
            background: white;
            border: 1px solid var(--border);
            border-radius: 30px;
            padding: 10px 16px;
            font-size: 12px;
            font-weight: 700;
            color: var(--navy);
        }

        .hero {
            position: relative;
            overflow: hidden;
            padding: 35px;
            border-radius: 22px;
            background: linear-gradient(115deg, #10243b, #174e55 75%, #159477);
            color: white;
            margin-bottom: 25px;
            box-shadow: 0 12px 30px rgba(20, 43, 69, .13);
        }

        .hero::after {
            content: "";
            position: absolute;
            width: 260px;
            height: 260px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 50%;
            right: -65px;
            top: -125px;
            box-shadow: 0 0 0 30px rgba(255,255,255,.035),
                        0 0 0 65px rgba(255,255,255,.025);
        }

        .hero-label {
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #a8e4d2;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .hero h1 {
            margin: 0;
            font-size: clamp(24px, 3vw, 34px);
            color: white;
            letter-spacing: -.7px;
        }

        .hero p {
            max-width: 650px;
            margin: 12px 0 0;
            color: #d1e3e4;
            font-size: 14px;
            line-height: 1.7;
        }

        .navigation {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-bottom: 30px;
        }

        .navigation a {
            text-decoration: none;
            background: white;
            color: #596a7c;
            padding: 11px 16px;
            border-radius: 10px;
            border: 1px solid var(--border);
            font-size: 12px;
            font-weight: 700;
            transition: .2s;
        }

        .navigation a:hover,
        .navigation a.active {
            background: var(--navy);
            border-color: var(--navy);
            color: white;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 15px;
            margin: 30px 0 16px;
        }

        .section-heading h2 {
            margin: 0;
            font-size: 19px;
            color: var(--navy);
        }

        .section-heading p {
            margin: 6px 0 0;
            color: var(--muted);
            font-size: 12px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        .stat-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            padding: 21px;
            box-shadow: 0 5px 18px rgba(25, 43, 64, .035);
        }

        .stat-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            font-size: 20px;
        }

        .icon-blue {
            background: #eaf1fc;
        }

        .icon-orange {
            background: #fff3e6;
        }

        .icon-purple {
            background: #f2edff;
        }

        .icon-green {
            background: #e6f6ef;
        }

        .stat-label {
            margin-top: 19px;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .stat-number {
            margin-top: 6px;
            font-size: 31px;
            font-weight: 800;
            color: var(--navy);
        }

        .stat-note {
            margin-top: 5px;
            font-size: 11px;
            color: #9aa5b2;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            padding: 22px;
            box-shadow: 0 5px 18px rgba(25, 43, 64, .035);
            min-width: 0;
        }

        .panel-title {
            margin: 0 0 5px;
            font-size: 15px;
            color: var(--navy);
        }

        .panel-description {
            margin: 0 0 18px;
            color: var(--muted);
            font-size: 11px;
        }

        .status-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 13px 0;
            border-bottom: 1px solid #f0f2f5;
        }

        .status-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }

        .status-name {
            font-size: 12px;
            font-weight: 700;
            color: #4c5c6d;
        }

        .status-count {
            font-size: 13px;
            font-weight: 800;
            color: var(--navy);
        }

        .table-panel {
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            overflow: hidden;
            margin-bottom: 22px;
            box-shadow: 0 5px 18px rgba(25, 43, 64, .035);
        }

        .table-header {
            padding: 21px 22px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid var(--border);
        }

        .table-header h3 {
            margin: 0;
            color: var(--navy);
            font-size: 15px;
        }

        .table-header p {
            margin: 5px 0 0;
            font-size: 11px;
            color: var(--muted);
        }

        .search-box {
            width: 230px;
            max-width: 100%;
            padding: 10px 13px;
            border: 1px solid #e2e8ef;
            border-radius: 9px;
            outline: none;
            font-size: 12px;
            background: #fafbfd;
        }

        .search-box:focus {
            border-color: var(--emerald);
            box-shadow: 0 0 0 3px rgba(21,148,119,.1);
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }

        thead {
            background: #f8fafc;
        }

        th {
            padding: 13px 17px;
            text-align: left;
            color: #7d8b9b;
            font-size: 10px;
            letter-spacing: .6px;
            text-transform: uppercase;
            font-weight: 800;
            white-space: nowrap;
        }

        td {
            padding: 15px 17px;
            border-top: 1px solid #f0f2f5;
            font-size: 12px;
            color: #526174;
            white-space: nowrap;
        }

        tbody tr:hover {
            background: #fbfdfd;
        }

        .item-name {
            color: var(--navy);
            font-weight: 800;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 800;
            text-transform: capitalize;
        }

        .badge.success {
            color: #087b58;
            background: #e5f6ef;
        }

        .badge.warning {
            color: #a76a08;
            background: #fff4dc;
        }

        .badge.danger {
            color: #c33c48;
            background: #ffeaec;
        }

        .badge.neutral {
            color: #607084;
            background: #edf1f5;
        }

        .empty-state {
            padding: 30px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
        }

        .empty-state span {
            display: block;
            font-size: 25px;
            margin-bottom: 8px;
        }

        .no-result {
            display: none;
            padding: 22px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
        }

        .footer {
            text-align: center;
            color: #9aa5b2;
            font-size: 11px;
            padding: 20px 0 0;
        }

        @media (max-width: 900px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 650px) {
            .report-container {
                width: 92%;
                padding-top: 18px;
            }

            .topbar {
                align-items: flex-start;
            }

            .user-chip {
                display: none;
            }

            .hero {
                padding: 25px 22px;
            }

            .summary-grid {
                grid-template-columns: 1fr;
            }

            .section-heading {
                align-items: flex-start;
            }

            .table-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .search-box {
                width: 100%;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-number {
                font-size: 26px;
            }
        }

        @media (max-width: 380px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            body {
                background: white;
            }

            .navigation,
            .search-box,
            .user-chip {
                display: none !important;
            }

            .report-container {
                width: 100%;
            }

            .hero {
                box-shadow: none;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            .table-panel,
            .panel,
            .stat-card {
                break-inside: avoid;
                box-shadow: none;
            }
        }
    </style>
</head>

<body>

<div class="report-container">

    <header class="topbar">
        <div class="brand">
            <div class="brand-icon">⌕</div>
            <div>
                <div class="brand-name">LOST & FOUND</div>
                <div class="brand-subtitle">Campus Management System</div>
            </div>
        </div>

        <div class="user-chip">
            ● Panel Petugas
        </div>
    </header>

    <section class="hero">
        <div class="hero-label">Management Report</div>
        <h1>Laporan Sistem</h1>
        <p>
            Pusat informasi dan rekapitulasi pengelolaan barang hilang
            dan temuan di lingkungan kampus. Pantau aktivitas,
            status klaim, serta riwayat pengembalian barang.
        </p>
    </section>

    <nav class="navigation">
        <a href="index.php">⌂ Dashboard</a>
        <a href="items.php">▣ Kelola Barang</a>
        <a href="claims.php">✓ Kelola Klaim</a>
        <a href="handover.php">⇄ Serah Terima</a>
        <a href="reports.php" class="active">▤ Laporan</a>
        <a href="logout.php">↪ Logout</a>
    </nav>

    <div class="section-heading">
        <div>
            <h2>Ringkasan Data</h2>
            <p>Gambaran keseluruhan aktivitas sistem</p>
        </div>
    </div>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-blue">▣</div>
            </div>
            <div class="stat-label">Total Barang Temuan</div>
            <div class="stat-number"><?= number_format($totalBarang) ?></div>
            <div class="stat-note">Seluruh barang yang tercatat</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-orange">⌕</div>
            </div>
            <div class="stat-label">Laporan Kehilangan</div>
            <div class="stat-number"><?= number_format($totalKehilangan) ?></div>
            <div class="stat-note">Seluruh laporan mahasiswa</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-purple">✓</div>
            </div>
            <div class="stat-label">Total Klaim</div>
            <div class="stat-number"><?= number_format($totalKlaim) ?></div>
            <div class="stat-note">Seluruh pengajuan klaim barang</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div class="stat-icon icon-green">⇄</div>
            </div>
            <div class="stat-label">Serah Terima</div>
            <div class="stat-number"><?= number_format($totalSerahTerima) ?></div>
            <div class="stat-note">Barang yang sudah diserahkan</div>
        </div>

    </section>

    <div class="section-heading">
        <div>
            <h2>Rekapitulasi Status</h2>
            <p>Distribusi status barang temuan dan pengajuan klaim</p>
        </div>
    </div>

    <section class="summary-grid">

        <div class="panel">
            <h3 class="panel-title">Status Barang Temuan</h3>
            <p class="panel-description">Ringkasan berdasarkan status barang</p>

            <?php if (!$rekapBarang): ?>
                <div class="empty-state">Belum ada data barang.</div>
            <?php else: ?>
                <?php foreach ($rekapBarang as $row): ?>
                    <div class="status-row">
                        <span class="status-name">
                            <span class="badge <?= statusClass($row['status']) ?>">
                                <?= h(statusLabel($row['status'])) ?>
                            </span>
                        </span>
                        <span class="status-count">
                            <?= number_format((int) $row['jumlah']) ?> data
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h3 class="panel-title">Status Klaim</h3>
            <p class="panel-description">Ringkasan proses pengajuan klaim mahasiswa</p>

            <?php if (!$rekapKlaim): ?>
                <div class="empty-state">Belum ada data klaim.</div>
            <?php else: ?>
                <?php foreach ($rekapKlaim as $row): ?>
                    <div class="status-row">
                        <span class="status-name">
                            <span class="badge <?= statusClass($row['status']) ?>">
                                <?= h(statusLabel($row['status'])) ?>
                            </span>
                        </span>
                        <span class="status-count">
                            <?= number_format((int) $row['jumlah']) ?> data
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </section>

    <div class="section-heading">
        <div>
            <h2>Aktivitas Sistem</h2>
            <p>Data terbaru yang tercatat di dalam sistem</p>
        </div>
    </div>

    <section class="table-panel">
        <div class="table-header">
            <div>
                <h3>▣ 10 Barang Temuan Terbaru</h3>
                <p>Daftar barang yang terakhir dimasukkan petugas</p>
            </div>
            <input type="search" class="search-box"
                   placeholder="Cari barang temuan..."
                   data-search="barang-table">
        </div>

        <?php if (!$barangTerbaru): ?>
            <div class="empty-state">
                <span>▣</span>
                Belum ada barang temuan.
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table id="barang-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Lokasi Temuan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($barangTerbaru as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="item-name"><?= h($row['item_name']) ?></td>
                                <td><?= h($row['category']) ?></td>
                                <td><?= h($row['found_location']) ?></td>
                                <td><?= h($row['found_date']) ?></td>
                                <td>
                                    <span class="badge <?= statusClass($row['status']) ?>">
                                        <?= h(statusLabel($row['status'])) ?>
                                    </span>
                                </td>
                                <td><?= h($row['staff_name'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="no-result">Data tidak ditemukan.</div>
        <?php endif; ?>
    </section>

    <section class="table-panel">
        <div class="table-header">
            <div>
                <h3>⌕ 10 Laporan Kehilangan Terbaru</h3>
                <p>Daftar kehilangan yang dilaporkan mahasiswa</p>
            </div>
            <input type="search" class="search-box"
                   placeholder="Cari laporan kehilangan..."
                   data-search="kehilangan-table">
        </div>

        <?php if (!$kehilanganTerbaru): ?>
            <div class="empty-state">
                <span>⌕</span>
                Belum ada laporan kehilangan.
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table id="kehilangan-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Lokasi Hilang</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Mahasiswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kehilanganTerbaru as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="item-name"><?= h($row['item_name']) ?></td>
                                <td><?= h($row['category']) ?></td>
                                <td><?= h($row['lost_location']) ?></td>
                                <td><?= h($row['lost_date']) ?></td>
                                <td>
                                    <span class="badge <?= statusClass($row['status']) ?>">
                                        <?= h(statusLabel($row['status'])) ?>
                                    </span>
                                </td>
                                <td><?= h($row['student_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="no-result">Data tidak ditemukan.</div>
        <?php endif; ?>
    </section>

    <section class="table-panel">
        <div class="table-header">
            <div>
                <h3>⇄ 10 Riwayat Serah Terima Terbaru</h3>
                <p>Riwayat pengembalian barang kepada mahasiswa</p>
            </div>
            <input type="search" class="search-box"
                   placeholder="Cari riwayat serah terima..."
                   data-search="serah-table">
        </div>

        <?php if (!$serahTerimaTerbaru): ?>
            <div class="empty-state">
                <span>⇄</span>
                Belum ada serah terima barang.
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table id="serah-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Barang</th>
                            <th>Mahasiswa</th>
                            <th>Petugas</th>
                            <th>Waktu Serah Terima</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($serahTerimaTerbaru as $index => $row): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td class="item-name"><?= h($row['item_name']) ?></td>
                                <td><?= h($row['student_name']) ?></td>
                                <td><?= h($row['staff_name']) ?></td>
                                <td><?= h($row['handed_over_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="no-result">Data tidak ditemukan.</div>
        <?php endif; ?>
    </section>

    <div class="footer">
        Lost & Found Campus Management System
        <br>
        Sistem Informasi Pengelolaan Barang Hilang dan Temuan
    </div>

</div>

<script>
document.querySelectorAll('[data-search]').forEach(function(input) {
    input.addEventListener('input', function() {
        const tableId = this.dataset.search;
        const table = document.getElementById(tableId);

        if (!table) return;

        const keyword = this.value.toLowerCase().trim();
        const rows = table.querySelectorAll('tbody tr');
        const emptyMessage = table.closest('.table-panel')
            .querySelector('.no-result');

        let visibleCount = 0;

        rows.forEach(function(row) {
            const match = row.textContent.toLowerCase().includes(keyword);
            row.style.display = match ? '' : 'none';

            if (match) visibleCount++;
        });

        if (emptyMessage) {
            emptyMessage.style.display =
                visibleCount === 0 ? 'block' : 'none';
        }
    });
});
</script>

</body>
</html>
