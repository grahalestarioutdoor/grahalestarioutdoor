<?php
require 'config.php';

// Jika pengguna sudah login, arahkan ke halaman sesuai role.
if (current_user()) {
    go(role_home());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $identity = trim($_POST['identity'] ?? '');
    $password = $_POST['password'] ?? '';

    // Cari akun berdasarkan email atau nomor HP.
    $st = $pdo->prepare(
        "SELECT * FROM users
         WHERE email = ? OR phone = ?
         LIMIT 1"
    );

    $st->execute([$identity, $identity]);

    $u = $st->fetch();

    $loginBerhasil = false;

    if ($u) {
        if (password_verify($password, $u['password'])) {

            $loginBerhasil = true;

        } 
        elseif (hash_equals($u['password'], $password)) {

            $loginBerhasil = true;

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $update = $pdo->prepare(
                "UPDATE users SET password = ? WHERE id = ?"
            );

            $update->execute([
                $passwordHash,
                $u['id']
            ]);
        }
    }

    if ($loginBerhasil) {

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'      => (int) $u['id'],
            'name'    => $u['name'],
            'email'   => $u['email'],
            'phone'   => $u['phone'] ?? '',
            'address' => $u['address'] ?? '',
            'photo'   => $u['photo'] ?? '',
            'role'    => $u['role']
        ];

        if ($u['role'] === 'admin') {
            go('admin/index.php');
        }

        if ($u['role'] === 'mitra') {
            go('mitra/index.php');
        }

        go('index.php');

    } else {

        $error = 'Email/nomor HP atau password tidak sesuai.';
    }
}

$pageTitle = 'Masuk';

require 'partials/header.php';
?>

<section class="auth-layout">

    <div class="auth-photo">

        <span class="eyebrow">
            MULAI PETUALANGANMU
        </span>

        <h2>
            Temukan pengalaman di alam bebas.
        </h2>

        <p>
            Buat akun untuk menyimpan pesanan dan mengikuti
            open trip favoritmu.
        </p>

    </div>

    <!-- Bagian Form Login -->
    <form method="post" class="auth-form">

        <span class="eyebrow">
            SELAMAT DATANG
        </span>

        <h1>
            Masuk ke Graha Lestari Outdoor
        </h1>

        <p>
            Gunakan akunmu untuk melanjutkan.
        </p>

        <?php if ($error): ?>

            <div class="error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <label>
            Email atau No. HP

            <input
                type="text"
                name="identity"
                required
                placeholder="Masukkan email atau nomor HP"
                value="<?= e($_POST['identity'] ?? '') ?>"
            >
        </label>

        <label>
            Password

            <input
                type="password"
                name="password"
                required
                placeholder="Masukkan password"
            >
        </label>

        <button type="submit" class="btn btn-block">
            Masuk
        </button>

        <p class="auth-bottom">
            Belum punya akun?

            <a href="register.php">
                Daftar sekarang
            </a>
        </p>

    </form>

</section>

<?php require 'partials/footer.php'; ?>