
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_petugas();

$pesan = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $claimId = filter_input(INPUT_POST, 'claim_id', FILTER_VALIDATE_INT);

    if (!$claimId) {
        $error = 'ID klaim tidak valid.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT c.id, c.item_id, c.student_id,
                        c.status AS claim_status,
                        i.status AS item_status
                 FROM claims c
                 JOIN items i ON i.id = c.item_id
                 WHERE c.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$claimId]);
            $claim = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$claim) {
                throw new Exception('Data klaim tidak ditemukan.');
            }

            if ($claim['claim_status'] !== 'disetujui') {
                throw new Exception(
                    'Klaim harus disetujui sebelum serah terima.'
                );
            }

            if ($claim['item_status'] !== 'diklaim') {
                throw new Exception(
                    'Status barang bukan diklaim. Periksa data barang.'
                );
            }

            $cek = $pdo->prepare(
                'SELECT id FROM handovers WHERE claim_id = ? LIMIT 1'
            );
            $cek->execute([$claimId]);

            if ($cek->fetch()) {
                throw new Exception(
                    'Serah terima untuk klaim ini sudah tercatat.'
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO handovers
                 (claim_id, item_id, student_id, staff_id, handed_over_at)
                 VALUES (?, ?, ?, ?, NOW())'
            );
            $stmt->execute([
                $claim['id'],
                $claim['item_id'],
                $claim['student_id'],
                $_SESSION['user']['id']
            ]);

            $stmt = $pdo->prepare(
                "UPDATE claims SET status = 'selesai' WHERE id = ?"
            );
            $stmt->execute([$claimId]);

            $stmt = $pdo->prepare(
                "UPDATE items SET status = 'dikembalikan' WHERE id = ?"
            );
            $stmt->execute([$claim['item_id']]);

            $pdo->commit();

            $pesan = 'Serah terima berhasil dicatat.';

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

/* Klaim yang siap diserahterimakan */
$stmt = $pdo->query(
    "SELECT c.id AS claim_id, i.item_name, i.category,
            i.found_location, u.name AS student_name,
            u.email AS student_email, c.proof_description
     FROM claims c
     JOIN items i ON i.id = c.item_id
     JOIN users u ON u.id = c.student_id
     LEFT JOIN handovers h ON h.claim_id = c.id
     WHERE c.status = 'disetujui'
       AND h.id IS NULL
     ORDER BY c.id DESC"
);
$daftar = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* Riwayat serah terima */
$stmt = $pdo->query(
    "SELECT h.handed_over_at, i.item_name,
            u.name AS student_name, s.name AS staff_name
     FROM handovers h
     JOIN items i ON i.id = h.item_id
     JOIN users u ON u.id = h.student_id
     JOIN users s ON s.id = h.staff_id
     ORDER BY h.handed_over_at DESC"
);
$riwayat = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalMenunggu = count($daftar);
$totalSelesai = count($riwayat);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Serah Terima Barang | LOST & FOUND</title>

    <style>
        * {
            box-sizing: border-box;
        }

        :root {
            --navy: #142d3e;
            --green: #087f5b;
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

        .hero {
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

        .brand {
            color: #a9e5ca;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 2.5px;
            margin-bottom: 12px;
        }

        .hero h1 {
            color: white;
            font-size: 28px;
            margin: 0 0 8px;
        }

        .hero p {
            color: #d0e7dc;
            font-size: 13px;
            margin: 0;
        }

        .hero-user {
            color: #e1f3e9;
            font-size: 12px;
            margin-top: 17px;
        }

        .back-button {
            display: inline-block;
            padding: 12px 17px;
            background: rgba(255,255,255,.13);
            border: 1px solid rgba(255,255,255,.25);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .back-button:hover {
            background: white;
            color: var(--navy);
        }

        .notice {
            padding: 14px 17px;
            border-radius: 10px;
            margin-top: 22px;
            font-size: 13px;
        }

        .success {
            background: #eaf8ef;
            border: 1px solid #c9ecd3;
            color: #166534;
        }

        .error {
            background: #fff0f0;
            border: 1px solid #f5d0d0;
            color: #b91c1c;
        }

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

        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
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
            color: var(--green);
            font-size: 19px;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 28px;
            color: var(--navy);
            font-weight: 800;
        }

        .stat-label {
            margin-top: 5px;
            color: var(--muted);
            font-size: 12px;
        }

        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
            margin: 30px 0 18px;
        }

        .toolbar h2 {
            color: var(--navy);
            font-size: 19px;
            margin: 0 0 5px;
        }

        .toolbar p {
            color: var(--muted);
            font-size: 12px;
            margin: 0;
        }

        .search {
            width: 250px;
            max-width: 100%;
            padding: 12px 14px;
            border: 1px solid #e0e8e4;
            border-radius: 9px;
            background: white;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        .search:focus {
            border-color: var(--green);
            box-shadow: 0 0 0 3px rgba(8,127,91,.08);
        }

        .handover-list {
            display: grid;
            gap: 17px;
        }

        .handover-card,
        .history-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 5px 18px rgba(20,45,62,.035);
            transition: .2s;
        }

        .handover-card:hover,
        .history-card:hover {
            border-color: #cbded3;
            box-shadow: 0 9px 25px rgba(20,45,62,.065);
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            border-bottom: 1px solid #edf1ef;
            padding-bottom: 17px;
            margin-bottom: 19px;
        }

        .card-label {
            color: #8a9891;
            font-size: 10px;
            font-weight: 750;
            letter-spacing: 1px;
            margin-bottom: 7px;
        }

        .card-title {
            color: var(--navy);
            font-size: 18px;
            font-weight: 800;
            margin: 0;
        }

        .category {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 6px;
            background: #f0f4f2;
            color: #52635a;
            font-size: 10px;
            font-weight: 700;
            margin-top: 9px;
        }

        .badge {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .badge-waiting {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-done {
            background: #dcfce7;
            color: #166534;
        }

        .details {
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

        .proof {
            grid-column: 1 / -1;
            background: #f7faf8;
            border: 1px solid #e9f0ec;
            border-radius: 11px;
            padding: 15px;
        }

        .confirm-area {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            border-top: 1px solid #edf1ef;
            padding-top: 18px;
            margin-top: 20px;
        }

        .confirm-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 12px 18px;
            background: var(--green);
            color: white;
            border: 0;
            border-radius: 9px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 750;
            cursor: pointer;
            transition: .2s;
        }

        .confirm-button:hover {
            background: #066647;
            transform: translateY(-1px);
        }

        .confirm-note {
            color: #8a9891;
            font-size: 11px;
        }

        .empty-state {
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            text-align: center;
            padding: 50px 20px;
        }

        .empty-icon {
            font-size: 36px;
            margin-bottom: 12px;
        }

        .empty-state strong {
            display: block;
            color: var(--navy);
            font-size: 15px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 12px;
        }

        .history-list {
            display: grid;
            gap: 12px;
        }

        .history-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 17px 20px;
        }

        .history-card strong {
            color: var(--navy);
            font-size: 13px;
        }

        .history-card p {
            color: var(--muted);
            font-size: 11px;
            margin: 5px 0 0;
        }

        .history-date {
            color: #8a9891;
            font-size: 11px;
            text-align: right;
        }

        .page-footer {
            text-align: center;
            color: #9aa6a0;
            font-size: 10px;
            margin-top: 32px;
            letter-spacing: .5px;
        }

        @media (max-width: 650px) {
            .page-wrapper {
                padding: 18px 14px 35px;
            }

            .hero {
                padding: 25px 21px;
                align-items: flex-start;
                flex-direction: column;
            }

            .hero h1 {
                font-size: 23px;
            }

            .stats {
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

            .search {
                width: 100%;
            }

            .handover-card {
                padding: 18px;
            }

            .card-top {
                flex-direction: column;
            }

            .details {
                grid-template-columns: 1fr;
            }

            .proof {
                grid-column: auto;
            }

            .confirm-button {
                width: 100%;
            }

            .history-card {
                align-items: flex-start;
                flex-direction: column;
            }

            .history-date {
                text-align: left;
            }
        }
    </style>
</head>

<body>

<main class="page-wrapper">

    <header class="hero">
        <div>
            <div class="brand">LOST & FOUND · CAMPUS SYSTEM</div>
            <h1>Serah Terima Barang</h1>
            <p>Kelola proses pengembalian barang kepada mahasiswa pemiliknya.</p>
            <div class="hero-user">
                Petugas: <strong><?= h($_SESSION['user']['name']) ?></strong>
            </div>
        </div>

        <a href="index.php" class="back-button">← Dashboard</a>
    </header>

    <?php if ($pesan !== ''): ?>
        <div class="notice success">✓ <?= h($pesan) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="notice error">⚠ <?= h($error) ?></div>
    <?php endif; ?>

    <div class="section-heading">
        <h2>Ringkasan Serah Terima</h2>
        <p>Informasi aktivitas pengembalian barang.</p>
    </div>

    <section class="stats">

        <div class="stat-card">
            <div class="stat-icon">◷</div>
            <div class="stat-number"><?= $totalMenunggu ?></div>
            <div class="stat-label">Menunggu Serah Terima</div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✓</div>
            <div class="stat-number"><?= $totalSelesai ?></div>
            <div class="stat-label">Serah Terima Selesai</div>
        </div>

    </section>

    <section>
        <div class="toolbar">
            <div>
                <h2>Daftar Barang Siap Diserahkan</h2>
                <p>Pastikan mahasiswa dan bukti kepemilikan sudah sesuai.</p>
            </div>

            <input
                type="search"
                id="searchHandover"
                class="search"
                placeholder="Cari barang atau mahasiswa..."
            >
        </div>

        <?php if (!$daftar): ?>

            <div class="empty-state">
                <div class="empty-icon">✓</div>
                <strong>Tidak Ada Serah Terima Tertunda</strong>
                <p>Semua klaim yang disetujui sudah diproses atau belum ada klaim baru.</p>
            </div>

        <?php else: ?>

            <div class="handover-list" id="handoverList">

                <?php foreach ($daftar as $item): ?>

                    <article class="handover-card"
                        data-search="<?= h(strtolower(
                            $item['item_name'] . ' ' .
                            $item['student_name'] . ' ' .
                            $item['student_email'] . ' ' .
                            $item['category']
                        )) ?>">

                        <div class="card-top">
                            <div>
                                <div class="card-label">
                                    KLAIM #<?= (int) $item['claim_id'] ?>
                                </div>

                                <h3 class="card-title">
                                    <?= h($item['item_name']) ?>
                                </h3>

                                <span class="category">
                                    <?= h($item['category']) ?>
                                </span>
                            </div>

                            <span class="badge badge-waiting">
                                Menunggu Serah Terima
                            </span>
                        </div>

                        <div class="details">

                            <div>
                                <span class="detail-label">Mahasiswa Penerima</span>
                                <div class="detail-value">
                                    <strong><?= h($item['student_name']) ?></strong><br>
                                    <?= h($item['student_email']) ?>
                                </div>
                            </div>

                            <div>
                                <span class="detail-label">Lokasi Barang Ditemukan</span>
                                <div class="detail-value">
                                    <?= h($item['found_location']) ?>
                                </div>
                            </div>

                            <div class="proof">
                                <span class="detail-label">Bukti Kepemilikan</span>
                                <div class="detail-value">
                                    <?= nl2br(h($item['proof_description'])) ?>
                                </div>
                            </div>

                        </div>

                        <div class="confirm-area">
                            <form method="post"
                                onsubmit="return confirm('Pastikan barang sudah benar-benar diserahkan kepada mahasiswa. Lanjutkan pencatatan?')">

                                <input type="hidden" name="claim_id"
                                    value="<?= (int) $item['claim_id'] ?>">

                                <button type="submit" class="confirm-button">
                                    ✓ Konfirmasi Serah Terima
                                </button>
                            </form>

                            <span class="confirm-note">
                                Tindakan ini akan menyelesaikan klaim dan memperbarui status barang.
                            </span>
                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

            <div id="noResults" class="empty-state" style="display:none;">
                <strong>Data tidak ditemukan</strong>
                <p>Coba gunakan kata pencarian yang berbeda.</p>
            </div>

        <?php endif; ?>
    </section>

    <section>
        <div class="section-heading">
            <h2>Riwayat Serah Terima</h2>
            <p>Daftar barang yang telah berhasil diserahkan kepada mahasiswa.</p>
        </div>

        <?php if (!$riwayat): ?>

            <div class="empty-state">
                <div class="empty-icon">▤</div>
                <strong>Belum Ada Riwayat</strong>
                <p>Riwayat serah terima akan muncul setelah petugas melakukan konfirmasi.</p>
            </div>

        <?php else: ?>

            <div class="history-list">

                <?php foreach ($riwayat as $r): ?>

                    <article class="history-card">
                        <div>
                            <strong><?= h($r['item_name']) ?></strong>
                            <p>
                                Penerima: <?= h($r['student_name']) ?>
                                · Petugas: <?= h($r['staff_name']) ?>
                            </p>
                        </div>

                        <div>
                            <span class="badge badge-done">✓ Selesai</span>
                            <div class="history-date">
                                <?= h($r['handed_over_at']) ?>
                            </div>
                        </div>
                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>
    </section>

    <footer class="page-footer">
        © LOST & FOUND CAMPUS · SISTEM INFORMASI PENGELOLAAN BARANG HILANG DAN TEMUAN
    </footer>

</main>

<script>
const searchHandover = document.getElementById('searchHandover');
const handoverCards = document.querySelectorAll('.handover-card');
const noResults = document.getElementById('noResults');

if (searchHandover) {
    searchHandover.addEventListener('input', function () {
        const keyword = this.value.toLowerCase().trim();
        let visibleCount = 0;

        handoverCards.forEach(card => {
            const text = card.dataset.search || '';
            const visible = text.includes(keyword);

            card.style.display = visible ? '' : 'none';

            if (visible) visibleCount++;
        });

        if (noResults) {
            noResults.style.display =
                visibleCount === 0 ? 'block' : 'none';
        }
    });
}
</script>

</body>
</html>
