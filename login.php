
<?php
require_once 'config.php';
require_once 'functions.php';

if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, password_hash, role
             FROM users WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];

            header('Location: index.php');
            exit;
        }

        $error = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | LOST & FOUND Kampus</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f1f5f4;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .login-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            max-width: 1050px;
            min-height: 620px;
            background: white;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 25px 70px rgba(20, 45, 62, .12);
        }

        /* PANEL KIRI */

        .login-brand {
            position: relative;
            overflow: hidden;
            padding: 55px 48px;
            background: linear-gradient(145deg, #142d3e, #087f5b);
            color: white;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .logo-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: rgba(255,255,255,.15);
            font-size: 25px;
        }

        .brand-name {
            font-size: 19px;
            font-weight: 750;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            font-size: 10px;
            letter-spacing: 3px;
            color: #c7eadb;
            margin-top: 3px;
        }

        .brand-content {
            position: relative;
            z-index: 2;
            margin-top: 40px;
        }

        .brand-tag {
            display: inline-block;
            padding: 8px 13px;
            border: 1px solid rgba(255,255,255,.25);
            border-radius: 30px;
            color: #d1fae5;
            font-size: 11px;
            letter-spacing: 1.5px;
            margin-bottom: 23px;
        }

        .brand-content h1 {
            font-size: 38px;
            line-height: 1.25;
            font-weight: 750;
            letter-spacing: -1px;
            margin-bottom: 20px;
        }

        .brand-content h1 span {
            color: #8ce5bc;
        }

        .brand-content p {
            color: #d3e6df;
            font-size: 14px;
            line-height: 1.9;
            max-width: 350px;
        }

        .brand-footer {
            position: relative;
            z-index: 2;
            color: #b8d7ca;
            font-size: 11px;
            letter-spacing: .5px;
            margin-top: 55px;
        }

        .decoration {
            position: absolute;
            border: 1px solid rgba(255,255,255,.09);
            border-radius: 50%;
            pointer-events: none;
        }

        .circle-one {
            width: 320px;
            height: 320px;
            right: -130px;
            top: 100px;
        }

        .circle-two {
            width: 220px;
            height: 220px;
            right: -80px;
            top: 150px;
        }

        .circle-three {
            width: 180px;
            height: 180px;
            left: -100px;
            bottom: -70px;
        }

        /* PANEL KANAN */

        .login-form-panel {
            padding: 65px 55px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-heading {
            margin-bottom: 32px;
        }

        .form-heading .eyebrow {
            color: #087f5b;
            font-size: 11px;
            font-weight: 750;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }

        .form-heading h2 {
            color: #142d3e;
            font-size: 30px;
            letter-spacing: -.7px;
            margin-bottom: 10px;
        }

        .form-heading p {
            color: #81909a;
            font-size: 13px;
            line-height: 1.7;
        }

        .error-message {
            padding: 13px 15px;
            border: 1px solid #f5caca;
            background: #fff1f1;
            color: #b91c1c;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            color: #263640;
            font-weight: 700;
            margin-bottom: 9px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            width: 100%;
            height: 51px;
            border: 1px solid #dfe8e4;
            border-radius: 10px;
            padding: 0 15px;
            background: #fbfdfc;
            font-family: inherit;
            font-size: 14px;
            color: #263640;
            outline: none;
            transition: .2s ease;
        }

        .input-wrapper input:focus {
            background: white;
            border-color: #087f5b;
            box-shadow: 0 0 0 4px rgba(8,127,91,.09);
        }

        .input-wrapper input::placeholder {
            color: #a6b1ad;
        }

        .password-input {
            padding-right: 70px !important;
        }

        .toggle-password {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #087f5b;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
        }

        .login-button {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: 10px;
            margin-top: 7px;
            background: linear-gradient(110deg, #087f5b, #0b9b70);
            color: white;
            font-size: 14px;
            font-weight: 750;
            letter-spacing: .4px;
            cursor: pointer;
            transition: .25s ease;
            box-shadow: 0 7px 18px rgba(8,127,91,.18);
        }

        .login-button:hover {
            background: linear-gradient(110deg, #066647, #087f5b);
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(8,127,91,.25);
        }

        .login-note {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #edf1ef;
            text-align: center;
            color: #93a09a;
            font-size: 11px;
            line-height: 1.8;
        }

        .login-note strong {
            color: #087f5b;
        }

        @media (max-width: 800px) {
            body {
                padding: 18px;
            }

            .login-wrapper {
                grid-template-columns: 1fr;
                max-width: 480px;
            }

            .login-brand {
                padding: 30px;
                min-height: 270px;
            }

            .brand-content {
                margin-top: 35px;
            }

            .brand-content h1 {
                font-size: 29px;
            }

            .brand-content p {
                font-size: 12px;
            }

            .brand-footer {
                margin-top: 30px;
            }

            .login-form-panel {
                padding: 38px 30px;
            }

            .form-heading h2 {
                font-size: 26px;
            }
        }

        @media (max-width: 400px) {
            .login-form-panel {
                padding: 30px 22px;
            }

            .login-brand {
                padding: 25px 22px;
            }
        }
    </style>
</head>

<body>

<div class="login-wrapper">

    <section class="login-brand">

        <div class="decoration circle-one"></div>
        <div class="decoration circle-two"></div>
        <div class="decoration circle-three"></div>

        <div class="brand-logo">
            <div class="logo-icon">⌕</div>

            <div>
                <div class="brand-name">LOST & FOUND</div>
                <div class="brand-subtitle">CAMPUS INFORMATION SYSTEM</div>
            </div>
        </div>

        <div class="brand-content">

            <div class="brand-tag">
                CAMPUS DIGITAL SERVICE
            </div>

            <h1>
                Temukan Kembali<br>
                <span>Yang Berharga.</span>
            </h1>

            <p>
                Platform informasi barang hilang dan temuan
                di lingkungan kampus. Membantu mahasiswa dan
                petugas mengelola proses pencarian serta
                pengembalian barang dengan lebih mudah.
            </p>

        </div>

        <div class="brand-footer">
            SISTEM INFORMASI PENGELOLAAN BARANG HILANG & TEMUAN
        </div>

    </section>

    <section class="login-form-panel">

        <div class="form-heading">
            <div class="eyebrow">Welcome Back</div>

            <h2>Selamat Datang!</h2>

            <p>
                Silakan masuk menggunakan akun Anda
                untuk melanjutkan ke sistem.
            </p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error-message">
                ⚠ <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <div class="form-group">
                <label for="email">Alamat Email</label>

                <div class="input-wrapper">
                    <input
                        id="email"
                        name="email"
                        type="email"
                        placeholder="Masukkan email Anda"
                        autocomplete="username"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <div class="input-wrapper">
                    <input
                        id="password"
                        class="password-input"
                        name="password"
                        type="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                    >
                        LIHAT
                    </button>
                </div>
            </div>

            <button type="submit" class="login-button">
                Masuk ke Sistem →
            </button>

        </form>

        <div class="login-note">
            <strong>LOST & FOUND KAMPUS</strong><br>
            Sistem Informasi Pengelolaan Barang Hilang dan Temuan
        </div>

    </section>

</div>

<script>
function togglePassword() {
    const password = document.getElementById('password');
    const button = document.querySelector('.toggle-password');

    if (password.type === 'password') {
        password.type = 'text';
        button.textContent = 'SEMBUNYIKAN';
    } else {
        password.type = 'password';
        button.textContent = 'LIHAT';
    }
}
</script>

</body>
</html>
