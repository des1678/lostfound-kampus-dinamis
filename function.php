
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function wajib_login(): void
{
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
}

function wajib_petugas(): void
{
    wajib_login();

    if ($_SESSION['user']['role'] !== 'petugas') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini khusus petugas.');
    }
}
