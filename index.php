<?php
require 'config.php';

$pageTitle = 'Beranda';

$products = $pdo->query("SELECT p.* FROM products p WHERE p.active=1 AND p.id=(SELECT MIN(v.id) FROM products v WHERE v.variant_group=p.variant_group AND v.active=1) ORDER BY p.id DESC LIMIT 4")->fetchAll();

$showOpenTrip = trips_enabled();
$trips = $showOpenTrip ? $pdo->query("SELECT * FROM trips WHERE active=1 ORDER BY start_date LIMIT 3")->fetchAll() : [];

require 'partials/header.php';
?>

<section class="hero home-hero">

    <div class="hero-content">

        <span class="eyebrow">TEMUKAN PETUALANGANMU</span>

        <h1>Graha Lestari Outdoor</h1>

        <p>
            Sewa perlengkapan outdoor berkualitas untuk menemani setiap petualanganmu.
        </p>

        <div class="hero-search">

            <a class="btn btn-light" href="produk.php">
                Cari Produk
            </a>

            <?php if ($showOpenTrip): ?><a class="btn btn-outline-light" href="trip.php">Jelajahi Open Trip</a><?php endif; ?>

        </div>

    </div>

</section>

<section class="benefit-row container">

    <div class="benefit">

        <span class="benefit-check" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="m5 12.5 4.2 4.2L19 7" />
            </svg>
        </span>

        <div>
            <b>Peralatan Berkualitas</b>
            <small>Perlengkapan siap menemani perjalananmu.</small>
        </div>

    </div>

    <div class="benefit">

        <span class="benefit-check" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="m5 12.5 4.2 4.2L19 7" />
            </svg>
        </span>

        <div>
            <b>Harga Bersahabat</b>
            <small>Harga sewa transparan dan terjangkau.</small>
        </div>

    </div>

    <div class="benefit">

        <span class="benefit-check" aria-hidden="true">
            <svg viewBox="0 0 24 24" focusable="false">
                <path d="m5 12.5 4.2 4.2L19 7" />
            </svg>
        </span>

        <div>
            <b>Proses Mudah</b>
            <small>Booking perlengkapan dengan mudah dan praktis.</small>
        </div>

    </div>

</section>

<section class="container location-section" aria-labelledby="location-title">
    <div class="location-card">
        <div class="location-copy">
            <span class="eyebrow">KUNJUNGI KAMI</span>
            <h2 id="location-title">Lokasi Graha Lestari Outdoor</h2>
            <p>Lihat lokasi kami dan buka petunjuk arah melalui Google Maps.</p>
            <a class="btn" href="https://maps.app.goo.gl/9AHmZ25eeFwyBH268?g_st=ac" target="_blank" rel="noopener noreferrer">Buka Google Maps</a>
        </div>
        <a class="location-map" href="https://maps.app.goo.gl/9AHmZ25eeFwyBH268?g_st=ac" target="_blank" rel="noopener noreferrer" aria-label="Buka lokasi Graha Lestari Outdoor di Google Maps">
            <iframe title="Peta lokasi Graha Lestari Outdoor" src="https://www.google.com/maps?q=Graha%20Lestari%20Outdoor%2C%20Sliyeg%2C%20Indramayu&output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" tabindex="-1"></iframe>
            <span class="map-open-label">Lihat titik lokasi</span>
        </a>
    </div>
</section>

<section class="container section">

    <div class="section-head">

        <div>
            <span class="eyebrow">KOLEKSI</span>
            <h2>Perlengkapan Terlaris</h2>
        </div>

        <a class="text-link" href="produk.php">
            Lihat semua →
        </a>

    </div>

    <div class="product-grid">

        <?php foreach ($products as $p): ?>

            <article class="product-card">

                <a href="detail_produk.php?id=<?= $p['id'] ?>">

                    <img
                        src="<?= e($p['image']) ?>"
                        alt="<?= e($p['name']) ?>"
                        onerror="this.onerror=null;this.src='images/placeholder-produk.svg'"
                    >

                    <div class="card-body">

                        <h3><?= e($p['name']) ?></h3>

                        <p>
                            <?= rupiah($p['price']) ?> / hari
                        </p>

                        <small class="available">
                            Tersedia
                        </small>

                    </div>

                </a>

                <a
                    class="btn btn-small"
                    href="detail_produk.php?id=<?= $p['id'] ?>"
                >
                    Lihat Detail
                </a>

            </article>

        <?php endforeach; ?>

    </div>

</section>

<?php if ($showOpenTrip && $trips): ?>
<section class="container section">

    <div class="section-head">

        <div>
            <span class="eyebrow">JADWAL</span>
            <h2>Open Trip Pilihan</h2>
        </div>

        <a class="text-link" href="trip.php">
            Lihat semua →
        </a>

    </div>

    <div class="trip-grid">

        <?php foreach ($trips as $t): ?>

            <article class="trip-card">

                <img
                    src="<?= e($t['image']) ?>"
                    alt="<?= e($t['name']) ?>"
                >

                <div class="card-body">

                    <h3><?= e($t['name']) ?></h3>

                    <p>
                        <?= date('d M Y', strtotime($t['start_date'])) ?>
                        · <?= (int)$t['quota'] ?> peserta
                    </p>

                    <b>
                        <?= rupiah($t['price']) ?> / orang
                    </b>

                    <a
                        class="btn btn-small"
                        href="detail_trip.php?id=<?= $t['id'] ?>"
                    >
                        Lihat Detail
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>
<?php endif; ?>

<?php
require 'partials/footer.php';
?>
