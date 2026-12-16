
<?php
require_once __DIR__ . '/config.php';

try {
    $akun = [
        [
            'email' => 'petugas@kampus.test',
            'password' => 'Petugas123!'
        ],
        [
            'email' => 'mahasiswa@kampus.test',
            'password' => 'Mahasiswa123!'
        ]
    ];

    foreach ($akun as $a) {
        $hash = password_hash(
            $a['password'],
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare(
            'UPDATE users SET password_hash = ? WHERE email = ?'
        );

        $stmt->execute([
            $hash,
            $a['email']
        ]);
    }

    echo 'Password kedua akun berhasil diperbarui.';

} catch (Throwable $e) {
    error_log($e->getMessage());
    echo 'Gagal memperbarui password.';
}
