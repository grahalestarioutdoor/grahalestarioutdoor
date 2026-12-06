<?php
require 'config.php';
require_login();

if (current_user()['role'] !== 'pengguna') {
    go(current_user()['role'] === 'admin' ? 'admin/index.php' : 'mitra/index.php');
}

$uid = (int) current_user()['id'];

$stmt = $pdo->prepare('SELECT id,name,email,phone,address,photo,created_at FROM users WHERE id = ?');
$stmt->execute([$uid]);
$user = $stmt->fetch();

if (!$user) {
    session_unset();
    go('login.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $photoPath = $user['photo'] ?? '';

    if ($name === '' || $phone === '') {
        $error = 'Nama dan nomor WhatsApp wajib diisi.';
    } else {
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Foto gagal diunggah. Coba pilih foto lain.';
            } elseif ($_FILES['photo']['size'] > 3 * 1024 * 1024) {
                $error = 'Ukuran foto maksimal 3 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($_FILES['photo']['tmp_name']);

                $allowed = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowed[$mime]) || @getimagesize($_FILES['photo']['tmp_name']) === false) {
                    $error = 'Format foto harus JPG, PNG, atau WEBP.';
                } else {
                    $uploadDir = __DIR__ . '/assets/uploads';

                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                        $error = 'Folder unggahan tidak dapat dibuat.';
                    } else {
                        $fileName = 'profile_' . $uid . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];

                        if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . '/' . $fileName)) {
                            $photoPath = 'assets/uploads/' . $fileName;
                        } else {
                            $error = 'Foto gagal disimpan.';
                        }
                    }
                }
            }
        }

        if ($error === '') {
            try {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ?, photo = ? WHERE id = ?');
                $stmt->execute([$name, $phone, $address, $photoPath ?: null, $uid]);

                $_SESSION['user']['name'] = $name;
                $_SESSION['user']['phone'] = $phone;
                $_SESSION['user']['address'] = $address;
                $_SESSION['user']['photo'] = $photoPath;

                flash('Profil berhasil diperbarui.');
                go('profil.php');
            } catch (PDOException $ex) {
                $error = 'Nomor WhatsApp sudah digunakan akun lain atau data tidak valid.';
            }
        }
    }

    $user['name'] = $name;
    $user['phone'] = $phone;
    $user['address'] = $address;
    $user['photo'] = $photoPath;
}

$pageTitle = 'Profil Saya';
require 'partials/header.php';
?>

<section class="container section">
    <span class="eyebrow">AKUN PENGGUNA</span>
    <h1>Profil Saya</h1>
    <p class="muted">Kelola identitas dan alamat yang akan otomatis digunakan saat checkout.</p>

    <div class="profile-layout">
        <aside class="profile-card">
            <?php if (!empty($user['photo'])): ?>
                <img class="profile-avatar" src="<?= e($user['photo']) ?>" alt="Foto profil">
            <?php else: ?>
                <div class="profile-avatar profile-placeholder">
                    <?= e(strtoupper(substr($user['name'], 0, 1))) ?>
                </div>
            <?php endif; ?>

            <h2><?= e($user['name']) ?></h2>
            <p><?= e($user['email']) ?></p>

            <a class="btn btn-outline btn-block" href="pesanan.php">Pesanan Saya</a>
        </aside>

        <form method="post" enctype="multipart/form-data" class="form-panel">
            <h2>Informasi Pribadi</h2>

            <?php if ($error): ?>
                <div class="error"><?= e($error) ?></div>
            <?php endif; ?>

            <label>
                Nama lengkap
                <input name="name" required maxlength="120" value="<?= e($user['name']) ?>">
            </label>

            <label>
                Email
                <input type="email" value="<?= e($user['email']) ?>" disabled>
                <small>Email tidak dapat diubah dari halaman ini.</small>
            </label>

            <label>
                Nomor WhatsApp
                <input name="phone" required maxlength="30" value="<?= e($user['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
            </label>

            <label>
                Alamat lengkap
                <textarea name="address" rows="4" placeholder="Nama jalan, desa/kelurahan, kecamatan, kota, kode pos"><?= e($user['address'] ?? '') ?></textarea>
            </label>

            <label>
                Foto profil
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                <small>Format JPG/PNG/WEBP, maksimal 3 MB. Kosongkan jika tidak ingin mengganti foto.</small>
            </label>

            <button class="btn btn-block" type="submit">Simpan Perubahan</button>
        </form>
    </div>
</section>

<?php require 'partials/footer.php'; ?>