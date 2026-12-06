
<?php
require 'config.php';

$pageTitle = 'Keranjang';

// Pastikan session keranjang tersedia
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Proses perubahan jumlah dan penghapusan produk
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach (($_POST['qty'] ?? []) as $id => $qty) {

        $id = (int)$id;
        $qty = (int)$qty;

        if ($id <= 0) {
            continue;
        }

        if ($qty <= 0) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        // Ambil stok produk dari database
        $st = $pdo->prepare(
            'SELECT stock FROM products WHERE id = ? AND active = 1'
        );

        $st->execute([$id]);
        $product = $st->fetch();

        if (!$product) {
            unset($_SESSION['cart'][$id]);
            continue;
        }

        $stock = (int)$product['stock'];

        if ($stock <= 0) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = min(10, $qty, $stock);
        }
    }

    // Hapus produk tertentu
    if (isset($_POST['remove'])) {
        unset($_SESSION['cart'][(int)$_POST['remove']]);
    }

    go('keranjang.php');
}

// Ambil isi keranjang
$cart = $_SESSION['cart'] ?? [];

$items = [];
$subtotal = 0;

if ($cart) {

    $ids = array_keys($cart);
    $marks = implode(',', array_fill(0, count($ids), '?'));

    $st = $pdo->prepare(
        "SELECT * FROM products
         WHERE id IN ($marks) AND active = 1"
    );

    $st->execute($ids);

    $products = $st->fetchAll();

    foreach ($products as $p) {

        $productId = (int)$p['id'];
        $stock = (int)$p['stock'];

        // Hapus produk jika stok habis
        if ($stock <= 0) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }

        // Sesuaikan jumlah dengan stok dan batas maksimal
        $qty = min(
            10,
            $stock,
            max(1, (int)$cart[$productId])
        );

        $_SESSION['cart'][$productId] = $qty;

        // Ambil gambar langsung dari database
        $p['display_image'] = $p['image'];

        $p['qty'] = $qty;
        $p['line'] = (float)$p['price'] * $qty;

        $subtotal += $p['line'];

        $items[] = $p;
    }

    // Bersihkan produk yang tidak ditemukan atau tidak aktif
    $validIds = array_column($items, 'id');

    foreach ($cart as $cartId => $cartQty) {
        if (!in_array($cartId, $validIds)) {
            unset($_SESSION['cart'][$cartId]);
        }
    }
}

// Hitung biaya dan total
$fee = 0;
$total = $subtotal + $fee;

require 'partials/header.php';
?>

<section class="container section">

    <span class="eyebrow">KERANJANG</span>

    <h1>Pesanan Saya</h1>

    <p class="muted">
        Periksa alat dan durasi sewa sebelum pembayaran.
    </p>

    <?php if (!$items): ?>

        <!-- KERANJANG KOSONG -->
        <div class="empty-state">

            <h2>Keranjangmu masih kosong</h2>

            <p>
                Yuk, temukan perlengkapan untuk petualanganmu.
            </p>

            <a class="btn" href="produk.php">
                Jelajahi Produk
            </a>

        </div>

    <?php else: ?>

        <div class="cart-layout">

            <!-- DAFTAR PRODUK -->
            <form method="post" class="cart-items">

                <?php foreach ($items as $p): ?>

                    <div class="cart-item">

                        <img
                            src="<?= e($p['display_image'] ?? '') ?>"
                            alt="<?= e($p['name']) ?>"
                            loading="lazy"
                        >

                        <div class="cart-info">

                            <h3><?= e($p['name']) ?></h3>

                            <small>
                                Varian: <?= e($p['variant_label'] ?? 'Standar') ?>
                            </small>

                            <p>
                                <?= rupiah($p['price']) ?> / hari
                            </p>

                            <small>
                                Stok tersedia: <?= (int)$p['stock'] ?>
                            </small>

                        </div>

                        <label class="qty-label">

                            Jumlah

                            <input
                                type="number"
                                name="qty[<?= (int)$p['id'] ?>]"
                                min="0"
                                max="<?= min(10, (int)$p['stock']) ?>"
                                value="<?= (int)$p['qty'] ?>"
                                required
                            >

                        </label>

                        <b>
                            <?= rupiah($p['line']) ?>
                        </b>

                        <button
                            type="submit"
                            name="remove"
                            value="<?= (int)$p['id'] ?>"
                            class="btn btn-outline"
                        >
                            Hapus
                        </button>

                    </div>

                <?php endforeach; ?>

                <button
                    class="btn btn-outline"
                    type="submit"
                >
                    Perbarui Keranjang
                </button>

            </form>

            <!-- RINGKASAN PESANAN -->
            <aside class="summary">

                <h3>Ringkasan Pesanan</h3>

                <p>
                    <span>Harga sewa</span>
                    <b><?= rupiah($subtotal) ?></b>
                </p>

                <hr>

                <p class="total">
                    <span>Total</span>
                    <b><?= rupiah($total) ?></b>
                </p>

                <a
                    class="btn btn-block"
                    href="checkout.php"
                >
                    Lanjut Pembayaran
                </a>

                <a
                    class="btn btn-outline btn-block"
                    href="produk.php"
                >
                    Tambah Peralatan
                </a>

            </aside>

        </div>

    <?php endif; ?>

</section>

<?php
require 'partials/footer.php';
?>
