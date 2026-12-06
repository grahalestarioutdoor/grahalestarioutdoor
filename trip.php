<?php

require 'config.php';

// Open Trip hanya tampil jika diaktifkan mitra
if (!trips_enabled()) { go('index.php'); }
$pageTitle = 'Open Trip';

// SEARCH
$q = trim($_GET['q'] ?? '');

// TRIP IMAGES
$tripImages = [
    'Gunung Papandayan' => 'images/trip-papandayan.jpg',
    'Eksplorasi Bromo' => 'images/trip-bromo.jpg',
    'Camping Situ Patenggang' => 'images/trip-situ-patenggang.jpg'
];

// GET TRIP DATA
$st = $pdo->prepare("
    SELECT *
    FROM trips
    WHERE active = 1 AND name LIKE ?
    ORDER BY start_date ASC
");

$st->execute(["%$q%"]);
$trips = $st->fetchAll();

// HEADER
require 'partials/header.php';

?>

<!-- OPEN TRIP HERO -->
<section class="catalog-hero trip-hero">

    <div class="container">

        <span class="eyebrow">OPEN TRIP</span>

        <h1>Temukan Perjalananmu</h1>

        <p>
            Pilih destinasi, lihat jadwal, lalu amankan tempatmu.
        </p>

    </div>

</section>


<!-- OPEN TRIP CATALOG -->
<section class="container section">

    <!-- SEARCH FORM -->
    <form class="search-row" method="GET">

        <input
            type="text"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari destinasi atau perjalanan..."
        >

        <button type="submit" class="btn">
            Cari
        </button>

    </form>


    <!-- TRIP LIST -->
    <div class="trip-grid">

        <?php if ($trips): ?>

            <?php foreach ($trips as $t): ?>

                <?php
                    $image = $tripImages[$t['name']] ?? $t['image'];
                ?>

                <article class="trip-card">

                    <!-- TRIP IMAGE -->
                    <img
                        src="<?= e($image) ?>"
                        alt="<?= e($t['name']) ?>"
                        loading="lazy"
                    >

                    <!-- TRIP INFORMATION -->
                    <div class="card-body">

                        <h3>
                            <?= e($t['name']) ?>
                        </h3>

                        <p>

                            <?= date('d M Y', strtotime($t['start_date'])) ?>

                            ·

                            <?= (int) $t['quota'] ?> kuota
                        </p>

                        <b>
                            <?= rupiah($t['price']) ?> / orang
                        </b>

                        <!-- DETAIL BUTTON -->
                        <a
                            class="btn btn-small"
                            href="detail_trip.php?id=<?= (int) $t['id'] ?>"
                        >
                            Lihat Detail
                        </a>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Trip tidak ditemukan.</p>

        <?php endif; ?>

    </div>

</section>


<?php

// FOOTER
require 'partials/footer.php';

?>
