<?php
require 'config.php';

$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("SELECT * FROM trips WHERE id=? AND active=1");
$st->execute([$id]);

$t = $st->fetch();

if (!$t) {
    http_response_code(404);
    exit('Trip tidak ditemukan. <a href="trip.php">Kembali</a>');
}

// Gambar Open Trip berdasarkan nama trip
$tripImages = [
    'Gunung Papandayan' => 'images/trip-papandayan.jpg',
    'Eksplorasi Bromo' => 'images/trip-bromo.jpg',
    'Camping Situ Patenggang' => 'images/trip-situ-patenggang.jpg'
];

// Gunakan gambar sesuai nama trip.
// Jika nama tidak ditemukan, gunakan gambar dari database.
$image = $tripImages[$t['name']] ?? $t['image'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('pengguna');

    $qty = max(1, min(10, (int)($_POST['qty'] ?? 1)));
    $method = $_POST['method'] ?? 'Transfer Bank';

    if (!in_array($method, [
        'Transfer Bank',
        'E-Wallet',
        'Bayar di Toko'
    ], true)) {
        $method = 'Transfer Bank';
    }

    try {
        $pdo->beginTransaction();

        $reserve = $pdo->prepare(
            'UPDATE trips
             SET quota = quota - ?
             WHERE id = ? AND active = 1 AND quota >= ?'
        );

        $reserve->execute([$qty, $id, $qty]);

        if (!$reserve->rowCount()) {
            throw new Exception(
                'Kuota tidak mencukupi. Silakan pilih jumlah peserta lain.'
            );
        }

        $ins = $pdo->prepare(
            "INSERT INTO trip_orders
            (user_id, trip_id, participants, total, payment_method, status)
            VALUES (?, ?, ?, ?, ?, 'Menunggu Pembayaran')"
        );

        $ins->execute([
            current_user()['id'],
            $id,
            $qty,
            $qty * $t['price'],
            $method
        ]);

        $bookingId = (int)$pdo->lastInsertId();

        $pdo->commit();

        go('pembayaran.php?id=' . $bookingId . '&type=trip');

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash($ex->getMessage());
        go('detail_trip.php?id=' . $id);
    }
}

$pageTitle = $t['name'];

require 'partials/header.php';
?>

<section class="container section">

    <div class="detail-layout">

        <img
            class="detail-image"
            src="<?= e($image) ?>"
            alt="<?= e($t['name']) ?>"
        >

        <div class="detail-panel">

            <span class="eyebrow">OPEN TRIP</span>

            <h1><?= e($t['name']) ?></h1>

            <p>
                <?= date('d M Y', strtotime($t['start_date'])) ?>
                · <?= (int)$t['quota'] ?> kuota tersisa
            </p>

            <h2>
                <?= rupiah($t['price']) ?> / orang
            </h2>

            <h3>Tentang Perjalanan</h3>

            <p><?= e($t['description']) ?></p>

            <h3>Fasilitas</h3>

            <p>
                Pemandu · Dokumentasi · Informasi perjalanan
            </p>

            <form method="post" class="form-panel">

                <label>
                    Jumlah peserta

                    <input
                        type="number"
                        name="qty"
                        min="1"
                        max="<?= min(10, (int)$t['quota']) ?>"
                        value="1"
                        required
                        <?= (int)$t['quota'] < 1 ? 'disabled' : '' ?>
                    >
                </label>

                <h3>Metode Pembayaran</h3>

                <label class="radio-row">
                    <input
                        type="radio"
                        name="method"
                        value="Transfer Bank"
                        checked
                    >
                    Transfer Bank
                </label>

                <label class="radio-row">
                    <input
                        type="radio"
                        name="method"
                        value="E-Wallet"
                    >
                    E-Wallet
                </label>

                <label class="radio-row">
                    <input
                        type="radio"
                        name="method"
                        value="Bayar Langsung ke Mitra"
                    >
                    Bayar langsung di toko / kepada mitra
                </label>

                <button
                    class="btn"
                    type="submit"
                    <?= (int)$t['quota'] < 1 ? 'disabled' : '' ?>
                >
                    <?= (int)$t['quota'] < 1
                        ? 'Kuota Habis'
                        : 'Booking dan Lanjut Pembayaran' ?>
                </button>

            </form>

            <a class="btn btn-outline" href="kontak.php">
                Chat Admin
            </a>

        </div>

    </div>

    <div class="section">

        <span class="eyebrow">RUNDOWN</span>

        <h2>Jadwal Perjalanan</h2>

        <div class="timeline">

            <p>
                <b>Hari 1</b>
                <br>
                Keberangkatan dan menuju basecamp.
            </p>

            <p>
                <b>Hari 2</b>
                <br>
                Pendakian, menikmati pemandangan dan camping.
            </p>

            <p>
                <b>Hari 3</b>
                <br>
                Turun gunung dan perjalanan pulang.
            </p>

        </div>

    </div>

</section>

<?php
require 'partials/footer.php';
?>
