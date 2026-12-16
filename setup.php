
<?php
require_once __DIR__ . '/config.php';

$pesan = '';
$error = false;

try {
    $akun = [
        [
            'name' => 'Petugas Kampus',
            'email' => 'petugas@kampus.test',
            'password' => 'Petugas123!',
            'role' => 'petugas'
        ],
        [
            'name' => 'Mahasiswa Demo',
            'email' => 'mahasiswa@kampus.test',
            'password' => 'Mahasiswa123!',
            'role' => 'mahasiswa'
        ]
    ];

    foreach ($akun as $a) {
        $cek = $pdo->prepare(
            'SELECT id FROM users WHERE email = ?'
        );
        $cek->execute([$a['email']]);

        if (!$cek->fetch()) {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $a['name'],
                $a['email'],
                password_hash($a['password'], PASSWORD_DEFAULT),
                $a['role']
            ]);
        }
    }

    $pesan = 'Akun awal berhasil disiapkan atau sudah tersedia.';
} catch (Throwable $e) {
    $error = true;
    $pesan = 'Gagal menyiapkan akun. Periksa koneksi database dan tabel users.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Persiapan Akun</title>
</head>
<body>
    <h1>Persiapan Akun Website</h1>

    <p>
        <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <?php if (!$error): ?>
        <h3>Akun pengujian</h3>
        <p>Petugas: petugas@kampus.test</p>
        <p>Password: Petugas123!</p>
        <hr>
        <p>Mahasiswa: mahasiswa@kampus.test</p>
        <p>Password: Mahasiswa123!</p>
        <p><a href="login.php">Lanjut ke halaman login</a></p>
    <?php endif; ?>
</body>
</html>
