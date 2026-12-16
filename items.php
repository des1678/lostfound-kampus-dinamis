
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_petugas();

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['item_name'] ?? '');
    $kategori = trim($_POST['category'] ?? '');
    $deskripsi = trim($_POST['description_public'] ?? '');
    $lokasi = trim($_POST['found_location'] ?? '');
    $tanggal = $_POST['found_date'] ?? '';

    if ($nama === '' || $kategori === '' || $lokasi === '' || $tanggal === '') {
        $error = 'Nama, kategori, lokasi, dan tanggal wajib diisi.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO items
                (item_name, category, description_public, found_location,
                 found_date, created_by)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $nama,
                $kategori,
                $deskripsi,
                $lokasi,
                $tanggal,
                $_SESSION['user']['id']
            ]);

            $pesan = 'Barang temuan berhasil dicatat.';
        } catch (PDOException $e) {
            $error = 'Barang gagal disimpan. Periksa kembali data dan database.';
        }
    }
}

$stmt = $pdo->query(
    'SELECT items.*, users.name AS staff_name
     FROM items
     JOIN users ON users.id = items.created_by
     ORDER BY items.id DESC'
);

$items = $stmt->fetchAll();

$totalBarang = count($items);
$totalTersedia = 0;
$totalDiklaim = 0;
$totalDikembalikan = 0;

foreach ($items as $item) {
    if ($item['status'] === 'tersedia') {
        $totalTersedia++;
    } elseif ($item['status'] === 'diklaim') {
        $totalDiklaim++;
    } elseif ($item['status'] === 'dikembalikan') {
        $totalDikembalikan++;
    }
}

$statusLabels = [
    'tersedia' => 'Tersedia',
    'diklaim' => 'Sedang Diklaim',
    'dikembalikan' => 'Sudah Dikembalikan'
];

$statusClasses = [
    'tersedia' => 'available',
    'diklaim' => 'claimed',
    'dikembalikan' => 'returned'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Barang Temuan | LOST & FOUND</title>

    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --navy: #142d3e;
            --emerald: #087f5b;
            --emerald-dark: #066647;
            --background: #f3f6f5;
            --muted: #84918d;
            --border: #e8eeeb;
        }

        body {
            margin: 0;
            padding: 0 !important;
            background: var(--background);
            color: #263640;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        .page-wrapper {
            max-width: 1250px;
            margin: auto;
            padding: 32px 28px 55px;
        }

        /* HEADER */

        .top-header {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 32px 35px;
            margin-bottom: 28px;
            border-radius: 19px;
            color: white;
            background: linear-gradient(115deg, #142d3e, #087f5b);
            box-shadow: 0 12px 30px rgba(20,45,62,.12);
        }

        .top-header::after {
            content: "";
            position: absolute;
            width: 250px;
            height: 250px;
            right: -80px;
            top: -140px;
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 50%;
            box-shadow: 0 0 0 35px rgba(255,255,255,.035),
                        0 0 0 70px rgba(255,255,255,.025);
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .header-brand {
            color: #a9e5ca;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 2.5px;
            margin-bottom: 12px;
        }

        .top-header h1 {
            color: white;
            font-size: 28px;
            margin: 0 0 8px;
            letter-spacing: -.5px;
        }

        .top-header p {
            color: #d0e7dc;
            font-size: 13px;
            margin: 0;
        }

        .header-user {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin-top: 17px;
            color: #e1f3e9;
            font-size: 12px;
        }

        .user-dot {
            width: 8px;
            height: 8px;
            background: #8ce5bc;
            border-radius: 50%;
        }

        .back-button {
            position: relative;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 17px;
            background: rgba(255,255,255,.13);
            border: 1px solid rgba(255,255,255,.25);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
            transition: .2s;
        }

        .back-button:hover {
            background: white;
            color: var(--navy);
        }

        /* STATISTIK */

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 15px;
            margin: 30px 0 16px;
        }

        .section-heading h2 {
            color: var(--navy);
            font-size: 19px;
            margin: 0 0 5px;
        }

        .section-heading p {
            color: var(--muted);
            font-size: 12px;
            margin: 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        .stat-card {
            position: relative;
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 21px;
            box-shadow: 0 5px 18px rgba(20,45,62,.035);
        }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .stat-icon {
            width: 39px;
            height: 39px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #eaf6f0;
            color: var(--emerald);
            font-size: 19px;
        }

        .stat-card:nth-child(2) .stat-icon {
            background: #eaf2ff;
            color: #2563eb;
        }

        .stat-card:nth-child(3) .stat-icon {
            background: #fff5df;
            color: #b7791f;
        }

        .stat-card:nth-child(4) .stat-icon {
            background: #f0eaff;
            color: #7c3aed;
        }

        .stat-number {
            font-size: 28px;
            color: var(--navy);
            font-weight: 800;
            line-height: 1;
        }

        .stat-label {
            margin-top: 8px;
            color: var(--muted);
            font-size: 12px;
        }

        /* PANEL FORM */

        .content-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            padding: 27px;
            margin-top: 25px;
            box-shadow: 0 6px 22px rgba(20,45,62,.035);
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 24px;
        }

        .heading-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #eaf6f0;
            color: var(--emerald);
            border-radius: 12px;
            font-size: 20px;
        }

        .card-heading h2 {
            color: var(--navy);
            font-size: 18px;
            margin: 0 0 5px;
        }

        .card-heading p {
            color: var(--muted);
            font-size: 12px;
            margin: 0;
        }

        .notice {
            padding: 13px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .notice.success {
            background: #eaf8ef;
            border: 1px solid #c9ecd3;
            color: #166534;
        }

        .notice.error {
            background: #fff0f0;
            border: 1px solid #f5d0d0;
            color: #b91c1c;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 23px;
        }

        .form-group {
            margin-bottom: 19px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            color: #344650;
            font-size: 12px;
            font-weight: 750;
            margin-bottom: 9px;
        }

        .required {
            color: #dc2626;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            border: 1px solid #e0e8e4;
            border-radius: 10px;
            padding: 13px 14px;
            background: #fbfdfc;
            color: #263640;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: .2s;
        }

        .form-group input,
        .form-group select {
            height: 47px;
        }

        .form-group textarea {
            min-height: 105px;
            resize: vertical;
            line-height: 1.6;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            background: white;
            border-color: var(--emerald);
            box-shadow: 0 0 0 4px rgba(8,127,91,.08);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #aab5b0;
        }

        .form-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            border-top: 1px solid #edf1ef;
            padding-top: 20px;
        }

        .form-hint {
            color: #899690;
            font-size: 11px;
        }

        .save-button {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 13px 21px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(110deg, #087f5b, #0b9b70);
            color: white;
            font-family: inherit;
            font-size: 12px;
            font-weight: 750;
            cursor: pointer;
            box-shadow: 0 6px 15px rgba(8,127,91,.16);
            transition: .2s;
        }

        .save-button:hover {
            background: var(--emerald-dark);
            transform: translateY(-2px);
        }

        /* TABEL DATA */

        .table-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }

        .table-count {
            color: #718096;
            font-size: 12px;
        }

        .table-count strong {
            color: var(--emerald);
        }

        .table-wrap {
            overflow-x: auto;
        }

        .items-table {
            width: 100%;
            min-width: 700px;
            border-collapse: collapse;
        }

        .items-table th {
            background: #f3f8f5;
            color: #53645c;
            padding: 14px 15px;
            font-size: 11px;
            letter-spacing: .4px;
            text-transform: uppercase;
            text-align: left;
            border-bottom: 1px solid #e5ece9;
        }

        .items-table td {
            padding: 16px 15px;
            font-size: 12px;
            color: #53616a;
            border-bottom: 1px solid #edf1ef;
            vertical-align: middle;
        }

        .items-table tbody tr:hover {
            background: #f8fbf9;
        }

        .item-name {
            color: var(--navy);
            font-weight: 750;
        }

        .item-category {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 6px;
            background: #f0f4f2;
            color: #52635a;
            font-size: 10px;
            font-weight: 700;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .available {
            background: #dcfce7;
            color: #166534;
        }

        .claimed {
            background: #fef3c7;
            color: #92400e;
        }

        .returned {
            background: #dbeafe;
            color: #1e40af;
        }

        .other-status {
            background: #f1f5f9;
            color: #475569;
        }

        .empty-state {
            text-align: center;
            padding: 42px 20px;
            color: #899690;
        }

        .empty-icon {
            font-size: 35px;
            margin-bottom: 12px;
        }

        .empty-state strong {
            display: block;
            color: var(--navy);
            font-size: 14px;
        }

        .empty-state p {
            font-size: 12px;
            margin-top: 7px;
        }

        .page-footer {
            text-align: center;
            color: #9aa6a0;
            font-size: 10px;
            margin-top: 32px;
            letter-spacing: .5px;
        }

        @media (max-width: 900px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .page-wrapper {
                padding: 18px 14px 35px;
            }

            .top-header {
                padding: 25px 21px;
                align-items: flex-start;
                flex-direction: column;
            }

            .top-header h1 {
                font-size: 23px;
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 16px;
            }

            .stat-number {
                font-size: 24px;
            }

            .content-card {
                padding: 20px 16px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .form-actions {
                align-items: stretch;
                flex-direction: column;
            }

            .save-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<main class="page-wrapper">

    <header class="top-header">
        <div class="header-content">
            <div class="header-brand">LOST & FOUND · CAMPUS SYSTEM</div>

            <h1>Kelola Barang Temuan</h1>

            <p>Kelola, catat, dan pantau barang yang ditemukan di lingkungan kampus.</p>

            <div class="header-user">
                <span class="user-dot"></span>
                Petugas: <strong><?= h($_SESSION['user']['name']) ?></strong>
            </div>
        </div>

        <a href="index.php" class="back-button">
            ← Dashboard
        </a>
    </header>

    <div class="section-heading">
        <div>
            <h2>Ringkasan Barang</h2>
            <p>Informasi keseluruhan barang temuan yang tercatat.</p>
        </div>
    </div>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">▣</span>
            </div>
            <div class="stat-number"><?= $totalBarang ?></div>
            <div class="stat-label">Total Barang Temuan</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">✓</span>
            </div>
            <div class="stat-number"><?= $totalTersedia ?></div>
            <div class="stat-label">Barang Tersedia</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">◷</span>
            </div>
            <div class="stat-number"><?= $totalDiklaim ?></div>
            <div class="stat-label">Sedang Diklaim</div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span class="stat-icon">↗</span>
            </div>
            <div class="stat-number"><?= $totalDikembalikan ?></div>
            <div class="stat-label">Sudah Dikembalikan</div>
        </div>

    </section>

    <section class="content-card">

        <div class="card-heading">
            <div class="heading-icon">＋</div>
            <div>
                <h2>Tambah Barang Temuan</h2>
                <p>Lengkapi informasi barang yang ditemukan.</p>
            </div>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="notice success">
                ✓ <?= h($pesan) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="notice error">
                ⚠ <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <div class="form-grid">

                <div class="form-group">
                    <label for="item_name">
                        Nama Barang <span class="required">*</span>
                    </label>
                    <input
                        id="item_name"
                        name="item_name"
                        placeholder="Contoh: Dompet hitam"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="category">
                        Kategori Barang <span class="required">*</span>
                    </label>
                    <select id="category" name="category" required>
                        <option value="">Pilih kategori barang</option>
                        <option>Elektronik</option>
                        <option>Dompet dan Tas</option>
                        <option>Dokumen</option>
                        <option>Aksesori</option>
                        <option>Pakaian</option>
                        <option>Lainnya</option>
                    </select>
                </div>

                <div class="form-group full">
                    <label for="description_public">
                        Deskripsi / Ciri-Ciri Barang
                    </label>
                    <textarea
                        id="description_public"
                        name="description_public"
                        placeholder="Tuliskan warna, merek, bentuk, atau ciri khusus barang..."
                    ></textarea>
                </div>

                <div class="form-group">
                    <label for="found_location">
                        Lokasi Ditemukan <span class="required">*</span>
                    </label>
                    <input
                        id="found_location"
                        name="found_location"
                        placeholder="Contoh: Gedung A lantai 2"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="found_date">
                        Tanggal Ditemukan <span class="required">*</span>
                    </label>
                    <input
                        id="found_date"
                        name="found_date"
                        type="date"
                        required
                    >
                </div>

            </div>

            <div class="form-actions">
                <span class="form-hint">* Wajib diisi sebelum menyimpan data.</span>

                <button type="submit" class="save-button">
                    ✓ Simpan Barang Temuan
                </button>
            </div>

        </form>

    </section>

    <section class="content-card">

        <div class="card-heading">
            <div class="heading-icon">▤</div>
            <div>
                <h2>Data Barang Temuan</h2>
                <p>Daftar barang yang telah dicatat dalam sistem.</p>
            </div>
        </div>

        <div class="table-toolbar">
            <div class="table-count">
                Menampilkan <strong><?= $totalBarang ?></strong> data barang
            </div>
        </div>

        <div class="table-wrap">

            <table class="items-table">

                <thead>
                    <tr>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Lokasi Ditemukan</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$items): ?>

                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <div class="empty-icon">▤</div>
                                    <strong>Belum Ada Barang Temuan</strong>
                                    <p>Data barang yang ditambahkan akan ditampilkan di sini.</p>
                                </div>
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($items as $item): ?>

                            <?php
                            $status = $item['status'];
                            $statusClass = $statusClasses[$status] ?? 'other-status';
                            $statusLabel = $statusLabels[$status] ?? $status;
                            ?>

                            <tr>
                                <td>
                                    <span class="item-name">
                                        <?= h($item['item_name']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="item-category">
                                        <?= h($item['category']) ?>
                                    </span>
                                </td>

                                <td><?= h($item['found_location']) ?></td>

                                <td><?= h($item['found_date']) ?></td>

                                <td>
                                    <span class="status-badge <?= h($statusClass) ?>">
                                        <?= h($statusLabel) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <footer class="page-footer">
        © LOST & FOUND CAMPUS · SISTEM INFORMASI PENGELOLAAN BARANG HILANG DAN TEMUAN
    </footer>

</main>

</body>
</html>
