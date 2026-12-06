<?php
require 'config.php';

$pageTitle = 'Katalog Produk';

$q = trim($_GET['q'] ?? '');
$cat = trim($_GET['kategori'] ?? '');

$cats = [
    'Semua',
    'Tas & Carrier',
    'Tenda & Perlengkapan Tenda',
    'Alat Masak & Perlengkapan Dapur',
    'Kursi & Meja Camping',
    'Perlengkapan Tidur',
    'Perlengkapan Outdoor & Navigasi',
    'Jaket & Pakaian Outdoor',
    'Celana Outdoor',
    'Sepatu Outdoor',
    'Topi & Aksesori'
];

// Query produk beserta informasi varian dan stok
$sql = "
    SELECT
        p.*,

        (
            SELECT COUNT(*)
            FROM products v
            WHERE v.variant_group = p.variant_group
              AND v.active = 1
        ) AS variant_count,

        (
            SELECT GROUP_CONCAT(
                DISTINCT v.variant_label
                ORDER BY v.id SEPARATOR ', '
            )
            FROM products v
            WHERE v.variant_group = p.variant_group
              AND v.active = 1
        ) AS variant_options,

        (
            SELECT SUM(v.stock)
            FROM products v
            WHERE v.variant_group = p.variant_group
              AND v.active = 1
        ) AS variant_total_stock

    FROM products p

    WHERE p.active = 1

      AND p.id = (
          SELECT MIN(v2.id)
          FROM products v2
          WHERE v2.variant_group = p.variant_group
            AND v2.active = 1
      )
";

$args = [];

// Pencarian berdasarkan nama dan deskripsi
if ($q !== '') {
    $sql .= " AND (
        p.name LIKE ?
        OR p.description LIKE ?
    )";

    $args[] = "%$q%";
    $args[] = "%$q%";
}

// Filter berdasarkan kategori
if ($cat !== '' && $cat !== 'Semua') {
    $sql .= " AND p.category = ?";
    $args[] = $cat;
}

// Urutan kategori produk
$sql .= "
    ORDER BY FIELD(
        p.category,
        'Tas & Carrier',
        'Tenda & Perlengkapan Tenda',
        'Alat Masak & Perlengkapan Dapur',
        'Kursi & Meja Camping',
        'Perlengkapan Tidur',
        'Perlengkapan Outdoor & Navigasi',
        'Jaket & Pakaian Outdoor',
        'Celana Outdoor',
        'Sepatu Outdoor',
        'Topi & Aksesori'
    ),
    p.name
";

$st = $pdo->prepare($sql);
$st->execute($args);

$products = $st->fetchAll();

require 'partials/header.php';
?>

<section class="catalog-hero">

    <div class="container">

        <span class="eyebrow">KATALOG</span>

        <h1>Perlengkapan Outdoor</h1>

        <p>
            Pilih perlengkapan camping dan outdoor sesuai kebutuhanmu.
        </p>

    </div>

</section>

<section class="container section">

    <!-- PENCARIAN PRODUK -->
    <form class="search-row" method="get">

        <input
            type="text"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Cari perlengkapan..."
        >

        <?php if ($cat !== ''): ?>
            <input
                type="hidden"
                name="kategori"
                value="<?= e($cat) ?>"
            >
        <?php endif; ?>

        <button class="btn" type="submit">
            Cari
        </button>

    </form>

    <!-- FILTER KATEGORI -->
    <div class="chips">

        <?php foreach ($cats as $c): ?>

            <?php
            $isActive = (
                $cat === $c ||
                ($cat === '' && $c === 'Semua')
            ) ? 'active' : '';

            $categoryUrl = 'produk.php?kategori=' . urlencode($c);

            if ($q !== '') {
                $categoryUrl .= '&q=' . urlencode($q);
            }
            ?>

            <a
                class="<?= $isActive ?>"
                href="<?= e($categoryUrl) ?>"
            >
                <?= e($c) ?>
            </a>

        <?php endforeach; ?>

    </div>

    <!-- DAFTAR PRODUK -->
    <div class="product-grid">

        <?php if ($products): ?>

            <?php foreach ($products as $p): ?>

                <?php
                // Ambil gambar langsung dari database
                $productImage = !empty($p['image'])
                    ? $p['image']
                    : 'images/placeholder-produk.svg';

                $totalStock = (int)($p['variant_total_stock'] ?? 0);
                $variantCount = (int)$p['variant_count'];
                ?>

                <article class="product-card">

                    <a href="detail_produk.php?id=<?= (int)$p['id'] ?>">

                        <img
                            src="<?= e($productImage) ?>"
                            alt="<?= e($p['name']) ?>"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='images/placeholder-produk.svg'"
                        >

                        <div class="card-body">

                            <h3>
                                <?= e($p['name']) ?>
                            </h3>

                            <p>
                                <?= rupiah($p['price']) ?> / hari
                            </p>

                            <small>

                                <?php if ($variantCount > 1): ?>

                                    Pilihan:
                                    <?= e($p['variant_options'] ?? '') ?>

                                <?php else: ?>

                                    Jenis:
                                    <?= e($p['variant_label'] ?? 'Standar') ?>

                                <?php endif; ?>

                            </small>

                            <br>

                            <small class="<?= $totalStock > 0 ? 'available' : 'unavailable' ?>">

                                Stok tersedia:
                                <?= $totalStock ?>

                            </small>

                        </div>

                    </a>

                    <a
                        class="btn btn-small"
                        href="detail_produk.php?id=<?= (int)$p['id'] ?>"
                    >
                        Pilih Produk
                    </a>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty-state">

                <h2>Produk tidak ditemukan</h2>

                <p>
                    Coba gunakan kata kunci atau kategori lainnya.
                </p>

                <a class="btn" href="produk.php">
                    Lihat Semua Produk
                </a>

            </div>

        <?php endif; ?>

    </div>

</section>

<?php
require 'partials/footer.php';
?>
