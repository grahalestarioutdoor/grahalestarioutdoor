<?php

require 'config.php';
require_login();

$pageTitle = 'Booking Saya';
$uid = (int)current_user()['id'];

// Mengambil data booking sewa alat
$stmt = $pdo->prepare('
    SELECT *
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
');

$stmt->execute([$uid]);
$orders = $stmt->fetchAll();

// Mengambil data booking open trip
$stmt = $pdo->prepare('
    SELECT o.*, t.name AS trip_name, t.start_date
    FROM trip_orders o
    JOIN trips t ON t.id = o.trip_id
    WHERE o.user_id = ?
    ORDER BY o.created_at DESC
');

$stmt->execute([$uid]);
$tripOrders = $stmt->fetchAll();

require 'partials/header.php';

?>

<section class="container section">

    <span class="eyebrow">AKUN</span>

    <h1>Booking Saya</h1>

    <p class="muted">
        Kelola booking sewa alat dan open trip, termasuk pembayaran serta jadwalnya.
    </p>

    <h2>Booking Sewa Alat</h2>

    <?php if (!$orders): ?>

        <div class="empty-state">
            Belum ada booking alat.
            <a href="produk.php">Cari perlengkapan</a>
        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Kode Booking</th>
                        <th>Jadwal Sewa</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($orders as $o): ?>

                        <tr>

                            <td>
                                <?= e($o['order_code']) ?>
                            </td>

                            <td>
                                <?= !empty($o['rental_start']) ? date('d M Y', strtotime($o['rental_start'])) : '-' ?>
                                –
                                <?= !empty($o['rental_end']) ? date('d M Y', strtotime($o['rental_end'])) : '-' ?>
                            </td>

                            <td>
                                <?= rupiah($o['total']) ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= e($o['status']) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($o['status'] === 'Menunggu Pembayaran'): ?>

                                    <a href="pembayaran.php?id=<?= (int)$o['id'] ?>">
                                        Bayar / Konfirmasi
                                    </a>

                                    <br>

                                <?php endif; ?>

                                <a href="detail_pesanan.php?id=<?= (int)$o['id'] ?>">
                                    Detail Booking
                                </a>
                                <?php if (in_array($o['status'], ['Dibayar', 'Selesai'], true)): ?>
                                    <br><a href="struk.php?id=<?= (int)$o['id'] ?>">Cetak Struk</a>
                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>


    <h2 class="top-gap">Booking Open Trip</h2>

    <?php if (!$tripOrders): ?>

        <div class="empty-state">
            Belum ada booking trip.
            <a href="trip.php">Jelajahi open trip</a>
        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Open Trip</th>
                        <th>Tanggal</th>
                        <th>Peserta</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($tripOrders as $o): ?>

                        <tr>

                            <td>
                                <?= e($o['trip_name']) ?>
                            </td>

                            <td>
                                <?= date('d M Y', strtotime($o['start_date'])) ?>
                            </td>

                            <td>
                                <?= (int)$o['participants'] ?>
                            </td>

                            <td>
                                <?= rupiah($o['total']) ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= e($o['status']) ?>
                                </span>
                            </td>

                            <td>

                                <?php if ($o['status'] === 'Menunggu Pembayaran'): ?>

                                    <a href="pembayaran.php?id=<?= (int)$o['id'] ?>&type=trip">
                                        Bayar / Konfirmasi
                                    </a>

                                    <br>

                                <?php endif; ?>

                                <a href="detail_pesanan.php?id=<?= (int)$o['id'] ?>&type=trip">
                                    Detail Booking
                                </a>
                                <?php if (in_array($o['status'], ['Dibayar', 'Selesai'], true)): ?>
                                    <br><a href="struk.php?id=<?= (int)$o['id'] ?>&type=trip">Cetak Struk</a>
                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>


    <p class="top-gap">
        <a class="btn btn-outline" href="profil.php">
            Kelola Profil
        </a>
    </p>

</section>

<?php require 'partials/footer.php'; ?>
