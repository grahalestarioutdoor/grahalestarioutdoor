<?php

require 'config.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? AND active = 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    exit('Produk tidak ditemukan. <a href="produk.php">Kembali</a>');
}

$variantsStmt = $pdo->prepare(
    'SELECT id, variant_label, stock, price, image
     FROM products
     WHERE variant_group = ? AND active = 1
     ORDER BY id'
);
$variantsStmt->execute([$product['variant_group']]);
$variants = $variantsStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chosenId = (int) ($_POST['variant_id'] ?? $id);
    $qty = max(1, (int) ($_POST['qty'] ?? 1));

    $skuStmt = $pdo->prepare(
        'SELECT *
         FROM products
         WHERE id = ? AND variant_group = ? AND active = 1'
    );
    $skuStmt->execute([$chosenId, $product['variant_group']]);
    $sku = $skuStmt->fetch();

    if (!$sku || (int) $sku['stock'] < $qty) {
        flash('Stok varian tidak mencukupi.');
        go('detail_produk.php?id=' . $id);
    }

    $currentCartQty = (int) ($_SESSION['cart'][$chosenId] ?? 0);
    $_SESSION['cart'][$chosenId] = min((int) $sku['stock'], $currentCartQty + $qty);

    flash('Produk ditambahkan ke keranjang.');
    go('keranjang.php');
}

$pageTitle = $product['name'];
require 'partials/header.php';
?>

<section class="container section">
  <div class="breadcrumbs">
    <a href="index.php">Beranda</a> /
    <a href="produk.php">Produk</a> /
    <?= e($product['name']) ?>
  </div>

  <div class="detail-layout">
    <img
      class="detail-image"
      src="<?= e($product['image']) ?>"
      alt="<?= e($product['name']) ?>"
      onerror="this.onerror=null;this.src='images/placeholder-produk.svg'"
    >

    <div class="detail-panel">
      <h1><?= e($product['name']) ?></h1>
      <h2><?= rupiah($product['price']) ?> <small>/ hari</small></h2>
      <p><?= e($product['description']) ?></p>

      <div class="spec-grid">
        <span>Kategori</span>
        <b><?= e($product['category']) ?></b>
      </div>

      <form method="post" class="form-panel variant-form">
        <label>
          Pilih warna / jenis
          <select name="variant_id" id="variantSelect" required>
            <?php foreach ($variants as $variant): ?>
              <option
                value="<?= (int) $variant['id'] ?>"
                data-stock="<?= (int) $variant['stock'] ?>"
                data-price="<?= e($variant['price']) ?>"
                data-image="<?= e($variant['image']) ?>"
                <?= (int) $variant['id'] === (int) $product['id'] ? 'selected' : '' ?>
              >
                <?= e($variant['variant_label']) ?> — stok <?= (int) $variant['stock'] ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <p class="available" id="variantStock">Stok tersedia: <?= (int) $product['stock'] ?> unit</p>

        <label>
          Jumlah
          <input
            type="number"
            name="qty"
            min="1"
            max="<?= (int) $product['stock'] ?>"
            value="1"
            id="variantQty"
            required
          >
        </label>

        <button class="btn" type="submit" id="addCartButton">Tambahkan ke Keranjang</button>
      </form>

      <a class="btn btn-outline" href="keranjang.php">Lihat Keranjang</a>
    </div>
  </div>
</section>

<script>
  const variantSelect = document.getElementById('variantSelect');
  const variantQty = document.getElementById('variantQty');
  const variantStock = document.getElementById('variantStock');
  const addCartButton = document.getElementById('addCartButton');

  function syncVariant() {
    const selectedOption = variantSelect.options[variantSelect.selectedIndex];
    const stock = Number(selectedOption.dataset.stock);

    variantQty.max = stock;
    variantQty.value = stock > 0 ? 1 : 0;
    variantQty.disabled = stock < 1;
    variantStock.textContent = 'Stok tersedia: ' + stock + ' unit';
    addCartButton.disabled = stock < 1;
  }

  variantSelect.addEventListener('change', syncVariant);
  syncVariant();
</script>

<?php require 'partials/footer.php'; ?>