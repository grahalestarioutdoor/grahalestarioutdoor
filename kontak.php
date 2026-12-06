<?php
require 'config.php';

$pageTitle = 'Kontak';
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare("INSERT INTO contact_messages(name,email,message) VALUES(?,?,?)");
    $st->execute([
        trim($_POST['name']),
        trim($_POST['email']),
        trim($_POST['message'])
    ]);

    $sent = true;
}

require 'partials/header.php';
?>

<section class="catalog-hero contact-hero">
    <div class="container">
        <span class="eyebrow">HUBUNGI KAMI</span>
        <h1>Ada yang Ingin Ditanyakan?</h1>
        <p>Kami siap membantu kebutuhan perjalanan dan penyewaanmu.</p>
    </div>
</section>

<section class="container contact-layout section">
    <div class="contact-card">
        <h2>Informasi Kontak</h2>

        <p>
            <b>Lokasi</b><br>
            Desa Sleman Gang Tekel, Sliyeg, Indramayu
        </p>

        <p>
            <b>WhatsApp</b><br>
            0878-7576-2227
        </p>

        <p>
            <b>Email</b><br>
            grahalestarioutdoor@gmail.com

        </p>

        <p>
            <b>Jam Operasional</b><br>
            Setiap hari, 09.00–21.00
        </p>
    </div>

    <form method="post" class="form-panel">
        <h2>Kirim Pesan</h2>

        <?php if ($sent): ?>
            <div class="success-msg">
                Pesan berhasil dikirim. Terima kasih!
            </div>
        <?php endif; ?>

        <label>
            Nama Lengkap
            <input
                name="name"
                required
                placeholder="Masukkan nama lengkap"
            >
        </label>

        <label>
            Email
            <input
                type="email"
                name="email"
                required
                placeholder="Masukkan email"
            >
        </label>

        <label>
            Pesan
            <textarea
                name="message"
                rows="4"
                required
                placeholder="Masukkan pesan..."
            ></textarea>
        </label>

        <button class="btn btn-block">Kirim Sekarang</button>
    </form>
</section>

<?php
require 'partials/footer.php';
?>
