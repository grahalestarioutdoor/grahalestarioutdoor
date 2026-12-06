<?php
require 'config.php';

if (current_user()) {
    go(role_home());
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'pengguna';

    if (!in_array($role, ['pengguna', 'mitra'])) {
        $role = 'pengguna';
    }

    if (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        try {
            $st = $pdo->prepare(
                "INSERT INTO users(name,email,phone,password,role) VALUES(?,?,?,?,?)"
            );

            $st->execute([
                $name,
                $email,
                $phone,
                password_hash($password, PASSWORD_DEFAULT),
                $role
            ]);

            flash('Pendaftaran berhasil. Silakan masuk.');
            go('login.php');

        } catch (PDOException $e) {
            $error = 'Email atau nomor HP sudah terdaftar.';
        }
    }
}

$pageTitle = 'Daftar';

require 'partials/header.php';
?>

<section class="narrow section">

    <form method="post" class="form-panel">

        <span class="eyebrow">GABUNG BERSAMA KAMI</span>

        <h1>Buat Akun</h1>

        <?php if ($error): ?>

            <div class="error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <label>
            Nama lengkap
            <input name="name" required>
        </label>

        <label>
            Email
            <input type="email" name="email" required>
        </label>

        <label>
            Nomor WhatsApp
            <input name="phone" required>
        </label>

        <label>
            Password
            <input
                type="password"
                name="password"
                minlength="6"
                required
            >
        </label>

        <label>
            Daftar sebagai
            <select name="role">
                <option value="pengguna">Pengguna</option>
                <option value="mitra">Mitra</option>
            </select>
        </label>

        <button class="btn btn-block">
            Daftar Sekarang
        </button>

        <p class="auth-bottom">
            Sudah punya akun?
            <a href="login.php">Masuk</a>
        </p>

    </form>

</section>

<?php
require 'partials/footer.php';
?>
