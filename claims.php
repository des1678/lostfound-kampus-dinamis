
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_petugas();

$error = '';
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $claimId = filter_input(INPUT_POST, 'claim_id', FILTER_VALIDATE_INT);
    $aksi = $_POST['aksi'] ?? '';

    if (!$claimId || !in_array($aksi, ['disetujui', 'ditolak'], true)) {
        $error = 'Permintaan tidak valid.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT c.id, c.item_id, c.status AS claim_status,
                        i.status AS item_status
                 FROM claims c
                 JOIN items i ON i.id = c.item_id
                 WHERE c.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$claimId]);
            $claim = $stmt->fetch();

            if (!$claim || $claim['claim_status'] !== 'menunggu') {
                throw new RuntimeException(
                    'Klaim tidak ditemukan atau sudah diperiksa.'
                );
            }

            if ($aksi === 'disetujui') {
                if ($claim['item_status'] !== 'tersedia') {
                    throw new RuntimeException(
                        'Barang sudah tidak tersedia. Klaim tidak dapat disetujui.'
                    );
                }

                $stmt = $pdo->prepare(
                    "UPDATE claims
                     SET status = 'disetujui', reviewed_by = ?
                     WHERE id = ? AND status = 'menunggu'"
                );
                $stmt->execute([$_SESSION['user']['id'], $claimId]);

                $stmt = $pdo->prepare(
                    "UPDATE items SET status = 'diklaim'
                     WHERE id = ? AND status = 'tersedia'"
                );
                $stmt->execute([$claim['item_id']]);

                if ($stmt->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Status barang berubah. Silakan periksa kembali.'
                    );
                }

                $pesan = 'Klaim disetujui. Lanjutkan dengan serah terima barang.';
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE claims
                     SET status = 'ditolak', reviewed_by = ?
                     WHERE id = ? AND status = 'menunggu'"
                );
                $stmt->execute([$_SESSION['user']['id'], $claimId]);

                $pesan = 'Klaim ditolak. Barang tetap dapat diajukan oleh mahasiswa lain.';
            }

            $pdo->commit();

        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e->getMessage();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Terjadi kesalahan saat memproses klaim.';
        }
    }
}

$stmt = $pdo->query(
    "SELECT c.id, c.proof_description, c.status, c.created_at,
            i.item_name, i.category, i.found_location,
            i.status AS item_status,
            u.name AS student_name, u.email AS student_email
     FROM claims c
     JOIN items i ON i.id = c.item_id
     JOIN users u ON u.id = c.student_id
     ORDER BY CASE WHEN c.status = 'menunggu' THEN 0 ELSE 1 END,
              c.id DESC"
);

$claims = $stmt->fetchAll();

$totalKlaim = count($claims);
$totalMenunggu = 0;
$totalDisetujui = 0;
$totalDitolak = 0;
$totalSelesai = 0;

foreach ($claims as $c) {
    switch ($c['status']) {
        case 'menunggu':
            $totalMenunggu++;
            break;
        case 'disetujui':
            $totalDisetujui++;
            break;
        case 'ditolak':
            $totalDitolak++;
            break;
        case 'selesai':
            $totalSelesai++;
            break;
    }
}

$labels = [
    'menunggu' => 'Menunggu Pemeriksaan',
    'disetujui' => 'Disetujui',
    'ditolak' => 'Ditolak',
    'selesai' => 'Selesai'
];

$statusClasses = [
    'menunggu' => 'waiting',
    'disetujui' => 'approved',
    'ditolak' => 'rejected',
    'selesai' => 'completed'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Klaim | LOST & FOUND</title>

    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --navy: #142d3e;
            --emerald: #087f5b;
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
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 32px 35px;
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
            background: white;
            border: 1px solid var(--border);
            border-radius: 15px;
            padding: 21px;
            box-shadow: 0 5px 18px rgba(20,45,62,.035);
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
            margin-bottom: 16px;
        }

        .stat-card:nth-child(2) .stat-icon {
            background: #fff5df;
            color: #b7791f;
        }

        .stat-card:nth-child(3) .stat-icon {
            background: #eaf2ff;
            color: #2563eb;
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

        /* NOTIFIKASI */

        .notice {
            padding: 14px 17px;
            border-radius: 10px;
            margin-top: 23px;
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

        /* FILTER DAN PENCARIAN */

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            margin: 30px 0 18px;
        }

        .toolbar-title h2 {
            color: var(--navy);
            font-size: 19px;
            margin: 0 0 5px;
        }

        .toolbar-title p {
            color: var(--muted);
            font-size: 12px;
            margin: 0;
        }

        .toolbar-controls {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-input,
        .filter-select {
            height: 42px;
            border: 1px solid #e0e8e4;
            border-radius: 9px;
            background: white;
            padding: 0 13px;
            color: #344650;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        .search-input {
            width: 230px;
        }

        .search-input:focus,
        .filter-select:focus {
            border-color: var(--emerald);
            box-shadow: 0 0 0 3px rgba(8,127,91,.08);
        }

        /* KARTU KLAIM */

        .claims-list {
            display: grid;
            gap: 17px;
        }

        .claim-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 5px 18px rgba(20,45,62,.035);
            transition: .2s;
        }

        .claim-card:hover {
            border-color: #cbded3;
            box-shadow: 0 9px 25px rgba(20,45,62,.065);
        }

        .claim-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            border-bottom: 1px solid #edf1ef;
            padding-bottom: 17px;
            margin-bottom: 19px;
        }

        .claim-id {
            color: #8a9891;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: 1px;
            margin-bottom: 7px;
        }

        .claim-title {
            color: var(--navy);
            font-size: 18px;
            font-weight: 800;
            margin: 0;
        }

        .claim-category {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 6px;
            background: #f0f4f2;
            color: #52635a;
            font-size: 10px;
            font-weight: 700;
            margin-top: 9px;
        }

        .status-badge {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .waiting {
            background: #fef3c7;
            color: #92400e;
        }

        .approved {
            background: #dcfce7;
            color: #166534;
        }

        .rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .completed {
            background: #dbeafe;
            color: #1e40af;
        }

        .claim-details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 25px;
        }

        .detail-label {
            display: block;
            color: #8a9891;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: .6px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .detail-value {
            color: #344650;
            font-size: 12px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .student-info {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .student-avatar {
            width: 37px;
            height: 37px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: #eaf6f0;
            color: var(--emerald);
            border-radius: 50%;
            font-size: 14px;
            font-weight: 800;
        }

        .student-name {
            color: var(--navy);
            font-size: 12px;
            font-weight: 750;
        }

        .student-email {
            color: #8a9891;
            font-size: 11px;
            margin-top: 3px;
        }

        .proof-box {
            grid-column: 1 / -1;
            background: #f7faf8;
            border: 1px solid #e9f0ec;
            border-radius: 11px;
            padding: 15px;
        }

        .proof-box .detail-value {
            white-space: normal;
        }

        .claim-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            border-top: 1px solid #edf1ef;
            padding-top: 18px;
            margin-top: 20px;
        }

        .action-form {
            display: inline-flex;
            gap: 9px;
            flex-wrap: wrap;
            margin: 0;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 11px 16px;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 750;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .approve-button {
            background: #087f5b;
            color: white;
        }

        .approve-button:hover {
            background: #066647;
            transform: translateY(-1px);
        }

        .reject-button {
            background: #fff0f0;
            color: #b91c1c;
            border: 1px solid #f5d0d0;
        }

        .reject-button:hover {
            background: #fee2e2;
        }

        .handover-button {
            background: #eaf2ff;
            color: #1d4ed8;
        }

        .handover-button:hover {
            background: #dbeafe;
        }

        .action-note {
            color: #8a9891;
            font-size: 11px;
        }

        .empty-state {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            text-align: center;
            padding: 55px 20px;
        }

        .empty-icon {
            font-size: 38px;
            margin-bottom: 13px;
        }

        .empty-state strong {
            display: block;
            color: var(--navy);
            font-size: 15px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 12px;
            margin-top: 7px;
        }

        .no-results {
            display: none;
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            color: var(--muted);
            font-size: 12px;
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

            .toolbar {
                align-items: stretch;
                flex-direction: column;
            }

            .toolbar-controls {
                display: grid;
                grid-template-columns: 1fr;
            }

            .search-input,
            .filter-select {
                width: 100%;
            }

            .claim-card {
                padding: 18px;
            }

            .claim-top {
                flex-direction: column;
            }

            .claim-details {
                grid-template-columns: 1fr;
            }

            .proof-box {
                grid-column: auto;
            }

            .action-form {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr 1fr;
            }

            .action-form .action-button {
                width: 100%;
            }

            .claim-actions > .handover-button {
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

            <h1>Verifikasi Klaim Barang</h1>

            <p>Periksa bukti kepemilikan dan kelola pengajuan klaim mahasiswa.</p>

            <div class="header-user">
                <span class="user-dot"></span>
                Petugas: <strong><?= h($_SESSION['user']['name']) ?></strong>
            </div>
        </div>

        <a href="index.php" class="back-button">
            ← Dashboard
        </a>
    </header>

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

    <div class="section-heading">
        <h2>Ringkasan Klaim</h2>
        <p>Statistik pengajuan klaim barang dari mahasiswa.</p>
    </div>

    <section class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon">▤</div>
            <div class="stat-number"><?= $totalKlaim ?></div>
            <div class="stat-label">Total Pengajuan</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">◷</div>
            <div class="stat-number"><?= $totalMenunggu ?></div>
            <div class="stat-label">Menunggu Pemeriksaan</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✓</div>
            <div class="stat-number"><?= $totalDisetujui ?></div>
            <div class="stat-label">Klaim Disetujui</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">↗</div>
            <div class="stat-number"><?= $totalSelesai ?></div>
            <div class="stat-label">Serah Terima Selesai</div>
        </div>

    </section>

    <section class="toolbar">

        <div class="toolbar-title">
            <h2>Daftar Pengajuan Klaim</h2>
            <p>Periksa informasi mahasiswa dan bukti kepemilikan barang.</p>
        </div>

        <div class="toolbar-controls">
            <input
                type="search"
                id="searchClaim"
                class="search-input"
                placeholder="Cari barang atau mahasiswa..."
            >

            <select id="filterStatus" class="filter-select">
                <option value="semua">Semua Status</option>
                <option value="menunggu">Menunggu</option>
                <option value="disetujui">Disetujui</option>
                <option value="ditolak">Ditolak</option>
                <option value="selesai">Selesai</option>
            </select>
        </div>

    </section>

    <?php if (!$claims): ?>

        <div class="empty-state">
            <div class="empty-icon">▤</div>
            <strong>Belum Ada Pengajuan Klaim</strong>
            <p>Pengajuan klaim dari mahasiswa akan muncul di halaman ini.</p>
        </div>

    <?php else: ?>

        <section class="claims-list" id="claimsList">

            <?php foreach ($claims as $c): ?>

                <?php
                $status = $c['status'];
                $statusClass = $statusClasses[$status] ?? 'waiting';
                $statusLabel = $labels[$status] ?? $status;
                $initial = strtoupper(substr($c['student_name'], 0, 1));
                ?>

                <article
                    class="claim-card"
                    data-status="<?= h($status) ?>"
                    data-search="<?= h(strtolower(
                        $c['item_name'] . ' ' .
                        $c['student_name'] . ' ' .
                        $c['student_email'] . ' ' .
                        $c['category'] . ' ' .
                        $c['found_location']
                    )) ?>"
                >

                    <div class="claim-top">

                        <div>
                            <div class="claim-id">
                                PENGAJUAN KLAIM #<?= (int) $c['id'] ?>
                            </div>

                            <h3 class="claim-title">
                                <?= h($c['item_name']) ?>
                            </h3>

                            <span class="claim-category">
                                <?= h($c['category']) ?>
                            </span>
                        </div>

                        <span class="status-badge <?= h($statusClass) ?>">
                            <?= h($statusLabel) ?>
                        </span>

                    </div>

                    <div class="claim-details">

                        <div>
                            <span class="detail-label">Informasi Mahasiswa</span>

                            <div class="student-info">
                                <div class="student-avatar">
                                    <?= h($initial) ?>
                                </div>

                                <div>
                                    <div class="student-name">
                                        <?= h($c['student_name']) ?>
                                    </div>

                                    <div class="student-email">
                                        <?= h($c['student_email']) ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <span class="detail-label">Lokasi Barang Ditemukan</span>
                            <div class="detail-value">
                                <?= h($c['found_location']) ?>
                            </div>
                        </div>

                        <div class="proof-box">
                            <span class="detail-label">
                                Bukti / Ciri Khusus Kepemilikan
                            </span>

                            <div class="detail-value">
                                <?= nl2br(h($c['proof_description'])) ?>
                            </div>
                        </div>

                        <div>
                            <span class="detail-label">Tanggal Pengajuan</span>
                            <div class="detail-value">
                                <?= h($c['created_at']) ?>
                            </div>
                        </div>

                    </div>

                    <div class="claim-actions">

                        <?php if ($status === 'menunggu'): ?>

                            <form method="post" class="action-form"
                                  onsubmit="return confirmClaim(event)">

                                <input type="hidden" name="claim_id"
                                       value="<?= (int) $c['id'] ?>">

                                <button
                                    class="action-button approve-button"
                                    name="aksi"
                                    value="disetujui"
                                    type="submit"
                                >
                                    ✓ Setujui Klaim
                                </button>

                                <button
                                    class="action-button reject-button"
                                    name="aksi"
                                    value="ditolak"
                                    type="submit"
                                >
                                    ✕ Tolak Klaim
                                </button>

                            </form>

                        <?php elseif ($status === 'disetujui'): ?>

                            <a
                                class="action-button handover-button"
                                href="handover.php?claim_id=<?= (int) $c['id'] ?>"
                            >
                                ↗ Proses Serah Terima
                            </a>

                            <span class="action-note">
                                Klaim disetujui dan menunggu pengembalian barang.
                            </span>

                        <?php elseif ($status === 'ditolak'): ?>

                            <span class="action-note">
                                Pengajuan klaim ini telah ditolak.
                            </span>

                        <?php elseif ($status === 'selesai'): ?>

                            <span class="action-note">
                                Barang telah diserahterimakan kepada mahasiswa.
                            </span>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        </section>

        <div class="no-results" id="noResults">
            Tidak ada klaim yang cocok dengan pencarian atau filter.
        </div>

    <?php endif; ?>

    <footer class="page-footer">
        © LOST & FOUND CAMPUS · SISTEM INFORMASI PENGELOLAAN BARANG HILANG DAN TEMUAN
    </footer>

</main>

<script>
function confirmClaim(event) {
    const button = event.submitter;

    if (!button) {
        return true;
    }

    if (button.value === 'disetujui') {
        return confirm(
            'Apakah Anda yakin ingin menyetujui klaim ini?'
        );
    }

    if (button.value === 'ditolak') {
        return confirm(
            'Apakah Anda yakin ingin menolak klaim ini?'
        );
    }

    return true;
}

const searchInput = document.getElementById('searchClaim');
const filterSelect = document.getElementById('filterStatus');
const claimCards = document.querySelectorAll('.claim-card');
const noResults = document.getElementById('noResults');

function filterClaims() {
    if (!searchInput || !filterSelect) {
        return;
    }

    const keyword = searchInput.value.toLowerCase().trim();
    const selectedStatus = filterSelect.value;

    let visibleCount = 0;

    claimCards.forEach(card => {
        const searchText = card.dataset.search || '';
        const status = card.dataset.status || '';

        const matchesSearch = searchText.includes(keyword);
        const matchesStatus =
            selectedStatus === 'semua' || status === selectedStatus;

        const visible = matchesSearch && matchesStatus;

        card.style.display = visible ? '' : 'none';

        if (visible) {
            visibleCount++;
        }
    });

    if (noResults) {
        noResults.style.display =
            visibleCount === 0 ? 'block' : 'none';
    }
}

if (searchInput && filterSelect) {
    searchInput.addEventListener('input', filterClaims);
    filterSelect.addEventListener('change', filterClaims);
}
</script>

</body>
</html>
