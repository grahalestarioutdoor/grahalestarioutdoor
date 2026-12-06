<?php
require 'config.php';
require_role('pengguna');

$profile = current_user();
$userStmt = $pdo->prepare('SELECT name,phone,address FROM users WHERE id=?');
$userStmt->execute([$profile['id']]);
$profileData = $userStmt->fetch() ?: [];

$cart = $_SESSION['cart'] ?? [];
if (!$cart) {
    flash('Keranjang masih kosong.');
    go('produk.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $rentalStart = trim($_POST['rental_start'] ?? '');
    $rentalEnd = trim($_POST['rental_end'] ?? '');
    $method = $_POST['method'] ?? 'Transfer Bank';

    if (!in_array($method, ['Transfer Bank', 'E-Wallet', 'Bayar di Toko'], true)) {
        $method = 'Transfer Bank';
    }

    $startDate = DateTime::createFromFormat('!Y-m-d', $rentalStart);
    $endDate = DateTime::createFromFormat('!Y-m-d', $rentalEnd);
    $validDates = $startDate && $endDate
        && $startDate->format('Y-m-d') === $rentalStart
        && $endDate->format('Y-m-d') === $rentalEnd
        && $rentalStart >= date('Y-m-d')
        && $rentalEnd > $rentalStart;

    if (!$name || !$phone || !$validDates) {
        flash('Lengkapi data penyewa. Tanggal selesai harus setelah tanggal mulai dan tanggal mulai tidak boleh di masa lalu.');
        go('checkout.php');
    }

    $postedQty = $_POST['qty'] ?? [];
    $newCart = [];
    foreach ($postedQty as $productId => $quantity) {
        $productId = (int)$productId;
        $quantity = (int)$quantity;
        if ($productId > 0 && $quantity > 0) {
            $newCart[$productId] = min(10, $quantity);
        }
    }
    if ($newCart) {
        $cart = $newCart;
        $_SESSION['cart'] = $cart;
    }

    $rentalDays = (int)$startDate->diff($endDate)->days;
    if ($rentalDays < 1) {
        flash('Durasi sewa minimal 1 hari.');
        go('checkout.php');
    }

    try {
        $pdo->beginTransaction();

        $ids = array_keys($cart);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $productStmt = $pdo->prepare(
            "SELECT id,name,price,stock,active FROM products WHERE id IN ($marks) FOR UPDATE"
        );
        $productStmt->execute($ids);
        $items = $productStmt->fetchAll();

        if (count($items) !== count($cart)) {
            throw new Exception('Ada produk yang sudah tidak tersedia. Periksa kembali keranjang.');
        }

        $subtotal = 0;
        foreach ($items as $item) {
            $qty = (int)$cart[$item['id']];
            if ((int)$item['active'] !== 1 || $qty < 1 || $qty > (int)$item['stock']) {
                throw new Exception('Stok ' . $item['name'] . ' tidak mencukupi.');
            }
            $subtotal += (int)$item['price'] * $qty * $rentalDays;
        }
        $fee = 0;
        $total = $subtotal + $fee;

        $saveProfile = $pdo->prepare('UPDATE users SET name=?,phone=? WHERE id=?');
        $saveProfile->execute([$name, $phone, current_user()['id']]);

        $code = 'GLO-' . date('Ymd') . '-' . random_int(100, 999);
        $insertOrder = $pdo->prepare("
            INSERT INTO orders(
                user_id,order_code,customer_name,phone,address,payment_method,
                subtotal,service_fee,total,rental_start,rental_end,status
            ) VALUES(?,?,?,?,?,?,?,?,?,?,?,'Menunggu Pembayaran')
        ");
        $address = 'Pengambilan langsung di toko Graha Lestari Outdoor';
        $insertOrder->execute([
            current_user()['id'], $code, $name, $phone, $address, $method,
            $subtotal, 0, $total, $rentalStart, $rentalEnd
        ]);
        $orderId = (int)$pdo->lastInsertId();

        $insertItem = $pdo->prepare(
            'INSERT INTO order_items(order_id,product_id,quantity,price) VALUES(?,?,?,?)'
        );
        $updateStock = $pdo->prepare(
            'UPDATE products SET stock=stock-? WHERE id=? AND stock>=?'
        );

        foreach ($items as $item) {
            $qty = (int)$cart[$item['id']];
            $insertItem->execute([$orderId, $item['id'], $qty, (int)$item['price']]);
            $updateStock->execute([$qty, $item['id'], $qty]);
            if ($updateStock->rowCount() !== 1) {
                throw new Exception('Stok berubah. Silakan periksa kembali keranjang.');
            }
        }

        $pdo->commit();
        unset($_SESSION['cart']);
        go('pembayaran.php?id=' . $orderId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash($e->getMessage());
        go('checkout.php');
    }
}

$ids = array_keys($cart);
$marks = implode(',', array_fill(0, count($ids), '?'));
$st = $pdo->prepare("SELECT * FROM products WHERE id IN ($marks) AND active=1");
$st->execute($ids);
$items = $st->fetchAll();

if (count($items) !== count($cart)) {
    flash('Ada produk di keranjang yang sudah tidak tersedia.');
    go('keranjang.php');
}
foreach ($items as $item) {
    if ((int)$item['stock'] < (int)$cart[$item['id']]) {
        flash('Stok ' . $item['name'] . ' tidak mencukupi. Perbarui jumlah di keranjang.');
        go('keranjang.php');
    }
}

$subtotal = 0;
$fee = 0;
$total = 0;

$pageTitle = 'Selesaikan Pesanan';

require 'partials/header.php';

?>

<section class="container section">

    <span class="eyebrow">PEMBAYARAN</span>

    <h1>Selesaikan Pesanan</h1>

    <p class="muted">
        Booking alat dilakukan online. Alat diambil sendiri di toko sesuai jadwal sewa.
    </p>

    <div class="checkout-layout">

        <form method="post" class="form-panel">

            <h2>Data Penyewa</h2>

            <label>
                Nama lengkap

                <input
                    name="name"
                    required
                    value="<?= e($profileData['name'] ?? current_user()['name']) ?>"
                    placeholder="Masukkan nama lengkap"
                >
            </label>

            <label>
                Nomor WhatsApp

                <input
                    name="phone"
                    required
                    value="<?= e($profileData['phone'] ?? '') ?>"
                    placeholder="08xxxxxxxxxx"
                >
            </label>

            <div class="two-col">

                <label>
                    Tanggal mulai sewa

                    <input
                        type="date"
                        name="rental_start"
                        id="rentalStart"
                        min="<?= date('Y-m-d') ?>"
                        required
                    >
                </label>

                <label>
                    Tanggal selesai sewa

                    <input
                        type="date"
                        name="rental_end"
                        id="rentalEnd"
                        min="<?= date('Y-m-d') ?>"
                        required
                    >
                </label>

            </div>

            <p class="muted">
                Durasi dihitung dari selisih tanggal selesai dengan tanggal mulai. Tanggal selesai harus setelah tanggal mulai.
            </p>

            <h3>Metode Pembayaran</h3>

            <label class="radio-row">
                <input type="radio" name="method" value="Transfer Bank" checked>
                Transfer Bank
            </label>

            <label class="radio-row">
                <input type="radio" name="method" value="E-Wallet">
                E-Wallet
            </label>

            <label class="radio-row">
                <input type="radio" name="method" value="Bayar di Toko">
                Bayar langsung di toko saat mengambil alat
            </label>

            <button class="btn btn-block">
                Buat Pesanan
            </button>

        </form>

        <aside class="summary">

            <h3>Ringkasan</h3>

            <?php foreach ($items as $p): ?>

                <p>
                    <span>
                        <?= e($p['name']) ?> (<?= e($p['variant_label'] ?? 'Standar') ?>)
                    </span>
                    <label>Jumlah
                        <input type="number" name="qty[<?= (int)$p['id'] ?>]" min="1"
                               max="<?= (int)$p['stock'] ?>" value="<?= (int)$cart[$p['id']] ?>"
                               class="checkout-qty" data-product-id="<?= (int)$p['id'] ?>" required>
                    </label>
                    <b><?= rupiah($p['price']) ?> / unit / hari</b>
                </p>

            <?php endforeach; ?>

            <p><span>Durasi sewa</span><b id="rentalDays">Pilih tanggal mulai dan selesai</b></p>
            <p><span>Subtotal sewa</span><b id="rentalSubtotal"><?= rupiah(0) ?></b></p>
            <p><span>Biaya layanan</span><b>Rp0</b></p>
            <hr>
            <p class="total"><span>Total</span><b id="rentalTotal"><?= rupiah($total) ?></b></p>

        </aside>

    </div>

</section>

<script>
(function () {
    const start = document.getElementById('rentalStart');
    const end = document.getElementById('rentalEnd');
    const daysLabel = document.getElementById('rentalDays');
    const subtotalLabel = document.getElementById('rentalSubtotal');
    const totalLabel = document.getElementById('rentalTotal');
    const qtyInputs = [...document.querySelectorAll('.checkout-qty')];
    const prices = <?= json_encode(array_map(function($p) use ($cart) {
        return ['id'=>(int)$p['id'], 'price'=>(int)$p['price'], 'qty'=>(int)($cart[$p['id']] ?? 0)];
    }, $items), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const money = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    function updatePrice() {
        const a = start.value ? new Date(start.value + 'T00:00:00') : null;
        const b = end.value ? new Date(end.value + 'T00:00:00') : null;
        const days = (a && b) ? Math.round((b - a) / 86400000) : 0;

        if (!a || !b) {
            daysLabel.textContent = 'Pilih tanggal mulai dan selesai';
            subtotalLabel.textContent = money(0);
            totalLabel.textContent = money(0);
            return;
        }
        if (days <= 0) {
            daysLabel.textContent = 'Tanggal selesai harus setelah tanggal mulai';
            subtotalLabel.textContent = money(0);
            totalLabel.textContent = money(0);
            return;
        }

        const quantities = Object.fromEntries(qtyInputs.map(input => [input.dataset.productId, Number(input.value)]));
        const sum = prices.reduce((total, item) => total + item.price * (quantities[item.id] || 0) * days, 0);
        daysLabel.textContent = days + ' hari';
        subtotalLabel.textContent = money(sum);
        totalLabel.textContent = money(sum);
    }

    start.addEventListener('change', function () {
        end.min = start.value ? start.value : start.min;
        if (end.value && end.value <= start.value) end.value = '';
        updatePrice();
    });
    end.addEventListener('change', updatePrice);
    qtyInputs.forEach(input => input.addEventListener('input', updatePrice));
    updatePrice();
})();
</script>
<?php require 'partials/footer.php'; ?>