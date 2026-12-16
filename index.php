
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

wajib_login();

$user = $_SESSION['user'];
$isPetugas = ($user['role'] === 'petugas');
$nama = $user['name'] ?? $user['email'] ?? 'Pengguna';

if ($isPetugas) {
    $totalBarang = (int) $pdo->query(
        "SELECT COUNT(*) FROM items"
    )->fetchColumn();

    $totalLaporan = (int) $pdo->query(
        "SELECT COUNT(*) FROM loss_reports"
    )->fetchColumn();

    $totalKlaim = (int) $pdo->query(
        "SELECT COUNT(*) FROM claims WHERE status = 'menunggu'"
    )->fetchColumn();

    $totalSerahTerima = (int) $pdo->query(
        "SELECT COUNT(*) FROM handovers"
    )->fetchColumn();
} else {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM loss_reports WHERE student_id = ?"
    );
    $stmt->execute([$user['id']]);
    $totalLaporan = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM claims WHERE student_id = ?"
    );
    $stmt->execute([$user['id']]);
    $totalKlaim = (int) $stmt->fetchColumn();

    $totalBarang = (int) $pdo->query(
        "SELECT COUNT(*) FROM items WHERE status = 'tersedia'"
    )->fetchColumn();

    $totalSerahTerima = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Sistem Barang Hilang dan Temuan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="dashboard-layout">

    <aside class="sidebar">
        <div class="brand">
            LOST & FOUND
            <span>Sistem Informasi Kampus</span>
        </div>

        <div class="sidebar-label">Menu Utama</div>

        <a href="index.php" class="menu-link active">Dashboard</a>

        <?php if ($isPetugas): ?>
            <a href="items.php" class="menu-link">Kelola Barang Temuan</a>
            <a href="claims.php" class="menu-link">Verifikasi Klaim</a>
            <a href="handover.php" class="menu-link">Serah Terima Barang</a>
            <a href="reports.php" class="menu-link">Laporan Sistem</a>
        <?php else: ?>
            <a href="search_items.php" class="menu-link">Cari Barang Temuan</a>
            <a href="report_loss.php" class="menu-link">Laporkan Barang Hilang</a>
            <a href="my_reports.php" class="menu-link">Laporan Saya</a>
            <a href="my_claims.php" class="menu-link">Klaim Saya</a>
        <?php endif; ?>

        <div class="sidebar-label">Akun</div>
        <a href="logout.php" class="menu-link">Keluar</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Dashboard</h1>
                <p>Ringkasan aktivitas sistem barang hilang dan temuan.</p>
            </div>

            <div class="user-info">
                <?= h($nama) ?> · <?= $isPetugas ? 'Petugas' : 'Mahasiswa' ?>
            </div>
        </div>

        <section class="welcome-panel">
            <h1>Selamat Datang, <?= h($nama) ?>!</h1>
            <p>
                <?= $isPetugas
                    ? 'Kelola data barang temuan, laporan kehilangan, dan proses klaim mahasiswa.'
                    : 'Temukan kembali barang Anda atau bantu melaporkan barang yang ditemukan.' ?>
            </p>
        </section>

        <h2>Ringkasan Aktivitas</h2>

        <section class="stat-grid">
            <div class="stat-card">
                <p><?= $isPetugas ? 'Total Barang Temuan' : 'Barang Tersedia' ?></p>
                <div class="stat-number"><?= $totalBarang ?></div>
            </div>

            <div class="stat-card">
                <p><?= $isPetugas ? 'Laporan Kehilangan' : 'Laporan Saya' ?></p>
                <div class="stat-number"><?= $totalLaporan ?></div>
            </div>

            <div class="stat-card">
                <p><?= $isPetugas ? 'Klaim Menunggu' : 'Total Klaim Saya' ?></p>
                <div class="stat-number"><?= $totalKlaim ?></div>
            </div>

            <?php if ($isPetugas): ?>
                <div class="stat-card">
                    <p>Serah Terima Selesai</p>
                    <div class="stat-number"><?= $totalSerahTerima ?></div>
                </div>
            <?php endif; ?>
        </section>

        <section class="dashboard-section">
            <h2>Akses Cepat</h2>

            <div class="dashboard-menu">
                <?php if ($isPetugas): ?>
                    <a href="items.php">
                        <strong>Kelola Barang Temuan</strong>
                        <small>Tambah dan lihat data barang yang ditemukan.</small>
                    </a>

                    <a href="claims.php">
                        <strong>Verifikasi Klaim</strong>
                        <small>Periksa pengajuan klaim dari mahasiswa.</small>
                    </a>

                    <a href="handover.php">
                        <strong>Serah Terima Barang</strong>
                        <small>Catat pengembalian barang kepada pemilik.</small>
                    </a>

                    <a href="reports.php">
                        <strong>Laporan Sistem</strong>
                        <small>Lihat ringkasan data dan aktivitas sistem.</small>
                    </a>
                <?php else: ?>
                    <a href="search_items.php">
                        <strong>Cari Barang Temuan</strong>
                        <small>Telusuri barang yang sudah didaftarkan petugas.</small>
                    </a>

                    <a href="report_loss.php">
                        <strong>Laporkan Barang Hilang</strong>
                        <small>Kirim informasi barang yang hilang.</small>
                    </a>

                    <a href="my_reports.php">
                        <strong>Laporan Saya</strong>
                        <small>Pantau laporan kehilangan yang telah dikirim.</small>
                    </a>

                    <a href="my_claims.php">
                        <strong>Klaim Saya</strong>
                        <small>Pantau status pengajuan klaim barang.</small>
                    </a>
                <?php endif; ?>
            </div>
        </section>

    </main>
</div>

</body>
</html>
