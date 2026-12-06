<?php
require 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$isTrip = (($_GET['type'] ?? '') === 'trip');
$user = current_user();
$role = $user['role'] ?? 'pengguna';
$userId = (int)$user['id'];

if ($isTrip) {
    $stmt = $pdo->prepare('
        SELECT o.*, t.name AS trip_name, t.start_date, u.name AS customer_name, u.phone,
               t.partner_id
        FROM trip_orders o
        JOIN trips t ON t.id=o.trip_id
        JOIN users u ON u.id=o.user_id
        WHERE o.id=?
    ');
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    $allowed = $order && ($role === 'admin' || $order['user_id'] == $userId || ($role === 'mitra' && $order['partner_id'] == $userId));
} else {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id=?');
    $stmt->execute([$id]);
    $order = $stmt->fetch();
    $allowed = false;
    if ($order) {
        if ($role === 'admin' || ($role === 'pengguna' && $order['user_id'] == $userId)) {
            $allowed = true;
        } elseif ($role === 'mitra') {
            $check = $pdo->prepare('SELECT COUNT(*) FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? AND p.partner_id=?');
            $check->execute([$id, $userId]);
            $allowed = (bool)$check->fetchColumn();
        }
    }
}

if (!$order || !$allowed) {
    flash('Data booking tidak ditemukan atau tidak dapat diakses.');
    go($role === 'mitra' ? 'mitra/pesanan.php' : 'pesanan.php');
}
if (!in_array($order['status'], ['Dibayar', 'Selesai'], true)) {
    flash('Struk dapat dicetak setelah pembayaran berhasil.');
    go(($role === 'mitra' ? 'mitra/pesanan.php' : 'detail_pesanan.php?id='.$id.($isTrip ? '&type=trip' : '')));
}

$items = [];
if (!$isTrip) {
    $st = $pdo->prepare('SELECT oi.quantity, oi.price, p.name, p.variant_label FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
    $st->execute([$id]);
    $items = $st->fetchAll();
}
$rentalDays = (!$isTrip && !empty($order['rental_start']) && !empty($order['rental_end'])) ? max(1,(int)((strtotime($order['rental_end'])-strtotime($order['rental_start']))/86400)+1) : 1;
$code = $isTrip ? 'TRIP-'.str_pad((string)$id, 6, '0', STR_PAD_LEFT) : $order['order_code'];
$customer = $order['customer_name'];
$pageTitle = 'Struk Pembayaran';
require 'partials/header.php';
?>
<section class="narrow section receipt-page">
    <div class="receipt" id="receipt">
        <div class="receipt-brand">
            <div class="brand-mark">G</div>
            <h1>Graha Lestari Outdoor</h1>
            <p>Struk Pembayaran</p>
        </div>
        <div class="receipt-status">PEMBAYARAN <?= strtoupper(e($order['status'])) ?></div>
        <div class="receipt-row"><span>Nomor transaksi</span><b><?= e($code) ?></b></div>
        <div class="receipt-row"><span>Tanggal transaksi</span><b><?= date('d-m-Y H:i', strtotime($order['created_at'])) ?></b></div>
        <div class="receipt-row"><span>Nama pelanggan</span><b><?= e($customer) ?></b></div>
        <?php if (!empty($order['phone'])): ?><div class="receipt-row"><span>No. WhatsApp</span><b><?= e($order['phone']) ?></b></div><?php endif; ?>
        <hr>
        <h3>Rincian Pesanan</h3>
        <?php if ($isTrip): ?>
            <div class="receipt-row"><span><?= e($order['trip_name']) ?> (<?= (int)$order['participants'] ?> peserta)</span><b><?= rupiah($order['total']) ?></b></div>
            <div class="receipt-row"><span>Tanggal keberangkatan</span><b><?= date('d-m-Y', strtotime($order['start_date'])) ?></b></div>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <div class="receipt-row"><span><?= e($item['name']) ?> (<?= e($item['variant_label'] ?? 'Standar') ?>) × <?= (int)$item['quantity'] ?></span><b><?= rupiah($item['price'] * $item['quantity'] * $rentalDays) ?></b></div>
            <?php endforeach; ?>
            <div class="receipt-row"><span>Jadwal sewa</span><b><?= !empty($order['rental_start']) ? date('d-m-Y', strtotime($order['rental_start'])) : '-' ?> – <?= !empty($order['rental_end']) ? date('d-m-Y', strtotime($order['rental_end'])) : '-' ?></b></div>
        <?php endif; ?>
        <hr>
        <div class="receipt-row"><span>Metode pembayaran</span><b><?= e($order['payment_channel'] ?: ($order['payment_method'] ?? '-')) ?></b></div>
        <div class="receipt-total"><span>TOTAL DIBAYAR</span><strong><?= rupiah($order['total']) ?></strong></div>
        <p class="receipt-thanks">Terima kasih telah menggunakan layanan Graha Lestari Outdoor.</p>
        <p class="muted receipt-small">Simpan struk ini sebagai bukti transaksi.</p>
    </div>
    <div class="receipt-actions no-print">
        <button class="btn" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <button class="btn btn-outline" type="button" onclick="downloadReceiptJpg()">Download JPG</button>
        <a class="btn btn-outline" href="<?= $role === 'mitra' ? 'mitra/pesanan.php' : ($role === 'admin' ? 'admin/pesanan.php' : 'detail_pesanan.php?id='.$id.($isTrip ? '&type=trip' : '')) ?>">Kembali</a>
    </div>
    <p class="muted no-print receipt-help">Untuk PDF, pilih printer <b>Save as PDF / Simpan sebagai PDF</b> pada dialog cetak. Untuk mesin struk, gunakan Cetak dan pilih printer thermal 58/80 mm.</p>
</section>
<script>
async function downloadReceiptJpg() {
    const receipt = document.getElementById('receipt');
    const canvas = document.createElement('canvas');
    const scale = 2;
    const rect = receipt.getBoundingClientRect();
    canvas.width = rect.width * scale;
    canvas.height = rect.height * scale;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.scale(scale, scale);

    const data = new XMLSerializer().serializeToString(receipt.cloneNode(true));
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${rect.width}" height="${rect.height}">
        <foreignObject width="100%" height="100%">
            <div xmlns="http://www.w3.org/1999/xhtml" style="font-family:Arial,sans-serif;background:#fff;width:100%;height:100%;">${data}</div>
        </foreignObject>
    </svg>`;
    const blob = new Blob([svg], {type:'image/svg+xml;charset=utf-8'});
    const url = URL.createObjectURL(blob);
    const img = new Image();
    img.onload = function () {
        ctx.drawImage(img, 0, 0, rect.width, rect.height);
        URL.revokeObjectURL(url);
        canvas.toBlob(function (jpg) {
            const a = document.createElement('a');
            a.href = URL.createObjectURL(jpg);
            a.download = 'struk-<?= e($code) ?>.jpg';
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 1000);
        }, 'image/jpeg', 0.95);
    };
    img.onerror = function () {
        URL.revokeObjectURL(url);
        alert('Browser tidak mendukung download JPG langsung. Gunakan Cetak / Simpan PDF.');
    };
    img.src = url;
}
</script>
<?php require 'partials/footer.php'; ?>
