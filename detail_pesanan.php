<?php
require 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$isTrip = (($_GET['type'] ?? '') === 'trip');
$uid = (int)current_user()['id'];
$items = [];
$booking = null;
$tripImage = '';

if ($isTrip) {

    // Mengambil data booking Open Trip beserta gambar dari database
    $st = $pdo->prepare(
        'SELECT
            o.*,
            t.name AS trip_name,
            t.image AS trip_image,
            t.start_date,
            t.description AS trip_description,
            u.name AS partner_name,
            u.phone AS partner_phone
        FROM trip_orders o
        JOIN trips t ON t.id = o.trip_id
        LEFT JOIN users u ON u.id = t.partner_id
        WHERE o.id = ? AND o.user_id = ?'
    );

    $st->execute([$id, $uid]);
    $booking = $st->fetch();

    if ($booking) {
        $tripImage = $booking['trip_image'];
    }

} else {

    // Mengambil data booking sewa alat
    $st = $pdo->prepare(
        'SELECT * FROM orders WHERE id = ? AND user_id = ?'
    );

    $st->execute([$id, $uid]);
    $booking = $st->fetch();

    if ($booking) {

        // Mengambil rincian produk beserta gambar dari database
        $st = $pdo->prepare(
            'SELECT
                oi.quantity,
                oi.price,
                p.name,
                p.variant_label,
                p.image
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = ?'
        );

        $st->execute([$id]);
        $items = $st->fetchAll();
    }
}

// Jika booking tidak ditemukan
if (!$booking) {
    flash('Booking tidak ditemukan.');
    go('pesanan.php');
}

// Menghitung durasi sewa
$rentalDays = 1;

if (
    !$isTrip &&
    !empty($booking['rental_start']) &&
    !empty($booking['rental_end'])
) {
    $start = strtotime($booking['rental_start']);
    $end = strtotime($booking['rental_end']);

    if ($start !== false && $end !== false && $end > $start) {
        $rentalDays = (int)(($end - $start) / 86400);
    }
}

$pageTitle = 'Detail Booking';

require 'partials/header.php';
?>

<section class="narrow section">

    <span class="eyebrow">DETAIL BOOKING</span>

    <h1>
        <?= $isTrip ? 'Booking Open Trip' : 'Booking Sewa Alat' ?>
    </h1>

    <!-- INFORMASI BOOKING -->
    <div class="summary">

        <p>
            <span>Nomor booking</span>
            <b>
                <?= $isTrip
                    ? 'TRIP-' . (int)$booking['id']
                    : e($booking['order_code']) ?>
            </b>
        </p>

        <p>
            <span>Status</span>
            <b><?= e($booking['status']) ?></b>
        </p>

        <p>
            <span>Metode pembayaran</span>
            <b><?= e($booking['payment_method'] ?? '-') ?></b>
        </p>

        <p class="total">
            <span>Total</span>
            <b><?= rupiah($booking['total']) ?></b>
        </p>

    </div>

    <?php if ($isTrip): ?>

        <!-- DETAIL OPEN TRIP -->
        <div class="info-panel">

            <h2>Informasi Open Trip</h2>

            <?php if (!empty($tripImage)): ?>

                <img
                    class="detail-image"
                    src="<?= e($tripImage) ?>"
                    alt="<?= e($booking['trip_name']) ?>"
                    loading="lazy"
                >

            <?php endif; ?>

            <h2><?= e($booking['trip_name']) ?></h2>

            <p>
                <b>Tanggal keberangkatan:</b>
                <?= !empty($booking['start_date'])
                    ? date('d M Y', strtotime($booking['start_date']))
                    : 'Belum ditentukan' ?>
            </p>

            <p>
                <?= nl2br(e($booking['trip_description'] ?? '')) ?>
            </p>

            <p>
                <b>Jumlah peserta:</b>
                <?= (int)$booking['participants'] ?> orang
            </p>

            <p>
                <b>Mitra:</b>
                <?= e(
                    $booking['partner_name']
                    ?? 'Informasi mitra tersedia setelah dikonfirmasi'
                ) ?>
            </p>

            <?php if (!empty($booking['partner_phone'])): ?>

                <p>
                    <b>Kontak mitra:</b>
                    <?= e($booking['partner_phone']) ?>
                </p>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <!-- DETAIL SEWA ALAT -->
        <div class="info-panel">

            <h2>Pengambilan Alat</h2>

            <p>
                Booking alat menggunakan sistem ambil sendiri di toko
                Graha Lestari Outdoor. Datang untuk mengambil dan mengembalikan
                alat sesuai jadwal booking. Tidak ada layanan pengiriman.
            </p>

            <p>
                <b>Mulai sewa:</b>
                <?= !empty($booking['rental_start'])
                    ? date('d M Y', strtotime($booking['rental_start']))
                    : 'Belum ditentukan' ?>

                <br>

                <b>Selesai sewa:</b>
                <?= !empty($booking['rental_end'])
                    ? date('d M Y', strtotime($booking['rental_end']))
                    : 'Belum ditentukan' ?>
            </p>

            <p>
                <b>Durasi sewa:</b>
                <?= $rentalDays ?> hari
            </p>

            <p>
                <b>Nama penyewa:</b>
                <?= e($booking['customer_name']) ?>

                <br>

                <b>Nomor kontak:</b>
                <?= e($booking['phone']) ?>
            </p>

        </div>

        <!-- RINCIAN PRODUK -->
        <div class="info-panel top-gap">

            <h2>Rincian Alat yang Disewa</h2>

            <?php if (!empty($items)): ?>

                <?php foreach ($items as $item): ?>

                    <?php
                    // Mengambil gambar produk langsung dari database
                    $productImage = $item['image'];
                    ?>

                    <div class="tracking-item">

                        <?php if (!empty($productImage)): ?>

                            <img
                                src="<?= e($productImage) ?>"
                                alt="<?= e($item['name']) ?>"
                                loading="lazy"
                            >

                        <?php endif; ?>

                        <div>
                            <b>
                                <?= e($item['name']) ?>
                                (<?= e($item['variant_label'] ?? 'Standar') ?>)
                            </b>

                            <small>
                                <?= (int)$item['quantity'] ?>
                                × <?= rupiah($item['price']) ?> / hari
                            </small>
                        </div>

                        <strong>
                            <?= rupiah(
                                $item['quantity'] *
                                $item['price'] *
                                $rentalDays
                            ) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Belum ada rincian produk pada booking ini.</p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <!-- TOMBOL PEMBAYARAN -->
    <?php if ($booking['status'] === 'Menunggu Pembayaran'): ?>

        <a
            class="btn btn-block top-gap"
            href="pembayaran.php?id=<?= $id ?><?= $isTrip ? '&type=trip' : '' ?>"
        >
            Lanjutkan Pembayaran / Konfirmasi
        </a>

    <?php endif; ?>

    <?php if (in_array($booking['status'], ['Dibayar', 'Selesai'], true)): ?>

        <a
            class="btn btn-block top-gap"
            href="struk.php?id=<?= $id ?><?= $isTrip ? '&type=trip' : '' ?>"
        >
            Lihat / Cetak Struk
        </a>

    <?php endif; ?>

    <!-- KEMBALI KE PESANAN -->
    <a
        class="btn btn-outline btn-block top-gap"
        href="pesanan.php"
    >
        Kembali ke Booking Saya
    </a>

</section>

<?php
require 'partials/footer.php';
?>
