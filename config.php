
<?php

$databaseUrl = getenv('DATABASE_URL');

if (!$databaseUrl) {
    exit('DATABASE_URL belum tersedia.');
}

$db = parse_url($databaseUrl);

try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $db['host'],
            $db['port'] ?? 3306,
            ltrim($db['path'], '/')
        ),
        $db['user'],
        $db['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection error: ' . $e->getMessage());
    exit('Koneksi database gagal. Periksa konfigurasi database.');
}
