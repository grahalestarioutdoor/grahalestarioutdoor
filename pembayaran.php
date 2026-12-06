<?php
require 'config.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$isTrip = (($_GET['type'] ?? '') === 'trip');
$userId = (int)current_user()['id'];

if ($isTrip) {
    $stmt = $pdo->prepare('
        SELECT o.*, t.name AS trip_name, t.start_date, u.name AS customer_name, u.phone
        FROM trip_orders o
        JOIN trips t ON t.id=o.trip_id
        JOIN users u ON u.id=o.user_id
        WHERE o.id=? AND o.user_id=?
    ');
} else {
    $stmt = $pdo->prepare('
        SELECT o.*, u.email
        FROM orders o
        JOIN users u ON u.id=o.user_id
        WHERE o.id=? AND o.user_id=?
    ');
}
$stmt->execute([$id, $userId]);
$order = $stmt->fetch();

if (!$order) {
    flash('Booking tidak ditemukan.');
    go('pesanan.php');
}

$pageTitle = 'Pembayaran Booking';
$total = (int)$order['total'];
$gatewayReady = MIDTRANS_SERVER_KEY !== '' && MIDTRANS_CLIENT_KEY !== '';
$payAtStore = in_array(($order['payment_method'] ?? ''), ['Bayar di Toko', 'Bayar Langsung ke Mitra'], true);
$paid = in_array($order['status'], ['Dibayar', 'Selesai'], true);
$failed = in_array($order['status'], ['Dibatalkan'], true);
require 'partials/header.php';
?>
<section class="narrow section">
    <span class="eyebrow">PEMBAYARAN AMAN</span>
    <h1><?= $isTrip ? 'Pembayaran Open Trip' : 'Pembayaran Sewa Alat' ?></h1>

    <div class="summary">
        <p><span><?= $isTrip ? 'Nama open trip' : 'Kode booking' ?></span>
            <b><?= e($isTrip ? $order['trip_name'] : $order['order_code']) ?></b></p>
        <p><span>Status pembayaran</span><b id="payment-status"><?= e($order['status']) ?></b></p>
        <?php if ($isTrip): ?>
            <p><span>Tanggal keberangkatan</span><b><?= date('d M Y', strtotime($order['start_date'])) ?></b></p>
        <?php else: ?>
            <p><span>Jadwal sewa</span><b><?= !empty($order['rental_start']) ? date('d M Y', strtotime($order['rental_start'])) : '-' ?> – <?= !empty($order['rental_end']) ? date('d M Y', strtotime($order['rental_end'])) : '-' ?></b></p>
        <?php endif; ?>
        <p class="total"><span>Total pembayaran</span><b><?= rupiah($total) ?></b></p>
    </div>

    <?php if ($paid): ?>
        <div class="success-panel top-gap">
            <h3>Pembayaran berhasil</h3>
            <p>Transaksi sudah diterima.</p>
        </div>
        <div class="receipt-actions top-gap">
            <a class="btn" href="struk.php?id=<?= $id ?><?= $isTrip ? '&type=trip' : '' ?>">Buka Struk</a>
            <a class="btn btn-outline" href="pesanan.php">Booking Saya</a>
        </div>
    <?php elseif ($failed): ?>
        <div class="error top-gap">
            Pembayaran dibatalkan atau kedaluwarsa. Silakan buat booking baru jika ingin mencoba lagi.
        </div>
    <?php elseif ($payAtStore): ?>
        <div class="warning-panel top-gap">
            <h3>Pembayaran di toko</h3>
            <p>Pesanan tercatat. Silakan lakukan pembayaran langsung di Graha Lestari Outdoor saat pengambilan alat.</p>
            <p><b>Status saat ini: <?= e($order['status']) ?></b></p>
        </div>
        <a class="btn btn-block top-gap" href="pesanan.php">Lihat Pesanan Saya</a>
    <?php elseif (!$gatewayReady): ?>
        <div class="warning-panel top-gap">
            <h3>Pembayaran otomatis belum dikonfigurasi</h3>
            <p>Isi <b>MIDTRANS_SERVER_KEY</b> dan <b>MIDTRANS_CLIENT_KEY</b> pada konfigurasi server agar halaman ini dapat membuka pembayaran otomatis seperti checkout marketplace.</p>
        </div>
    <?php else: ?>
        <div class="payment-checkout top-gap">
            <div class="payment-checkout-head">
                <span class="payment-mark" aria-hidden="true">G</span>
                <div class="payment-heading-copy">
                    <span class="payment-kicker">PEMBAYARAN ONLINE</span>
                    <h2>Lanjutkan pembayaran</h2>
                </div>
                <span class="payment-secure">Terproteksi</span>
            </div>
            <div class="payment-method-preview">
                <span class="payment-method-label">Metode yang tersedia</span>
                <?php if (($order['payment_method'] ?? '') === 'E-Wallet'): ?>
                    <div class="payment-method-chips"><span>QRIS</span><span>GoPay</span><span>DANA</span></div>
                <?php else: ?>
                    <div class="payment-method-chips"><span>BCA</span><span>Mandiri</span><span>BNI</span><span>BRI</span></div>
                <?php endif; ?>
            </div>
            <div class="payment-total-row"><span>Total yang dibayar</span><strong><?= rupiah($total) ?></strong></div>
            <button class="btn btn-block payment-submit" id="pay-button" type="button">
                Lanjut ke pembayaran <span aria-hidden="true">→</span>
            </button>
        </div>
    <?php endif; ?>

    <a class="btn btn-outline btn-block top-gap" href="detail_pesanan.php?id=<?= $id ?><?= $isTrip ? '&type=trip' : '' ?>">Kembali ke Detail Booking</a>
</section>

<?php if (!$paid && !$failed && $gatewayReady && !$payAtStore): ?>
<script src="<?= e(midtrans_base_url()) ?>/snap/snap.js" data-client-key="<?= e(MIDTRANS_CLIENT_KEY) ?>"></script>
<script>
document.getElementById('pay-button').addEventListener('click', async function () {
    const button = this;
    button.disabled = true;
    button.textContent = 'Menyiapkan pembayaran...';
    try {
        const response = await fetch('api/create_payment.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                id: <?= (int)$id ?>,
                type: <?= json_encode($isTrip ? 'trip' : 'rental') ?>
            })
        });
        const raw = await response.text();
        let data;
        try { data = JSON.parse(raw); }
        catch (parseError) {
            console.error('Respons endpoint pembayaran bukan JSON:', raw);
            throw new Error('Server tidak mengirim JSON. Periksa error PHP, URL endpoint, dan koneksi database.');
        }
        if (!response.ok || !data.token) {
            throw new Error((data.message || 'Token pembayaran gagal dibuat.') + (data.gateway_status ? ' (HTTP ' + data.gateway_status + ')' : '') + (data.hint ? '\n' + data.hint : ''));
        }
        window.snap.pay(data.token, {
            onSuccess: function () { window.location.href = 'pembayaran.php?id=<?= $id ?><?= $isTrip ? '&type=trip' : '' ?>&paid=1'; },
            onPending: function () { window.location.href = 'pembayaran.php?id=<?= $id ?><?= $isTrip ? '&type=trip' : '' ?>'; },
            onError: function () { alert('Pembayaran gagal. Silakan coba lagi.'); button.disabled = false; button.textContent = 'Bayar <?= rupiah($total) ?>'; },
            onClose: function () { button.disabled = false; button.textContent = 'Bayar <?= rupiah($total) ?>'; }
        });
    } catch (error) {
        alert(error.message);
        button.disabled = false;
        button.textContent = 'Bayar <?= rupiah($total) ?>';
    }
});

let paymentCheckCount = 0;
const paymentCheck = setInterval(async function () {
    paymentCheckCount++;
    try {
        const statusResponse = await fetch('api/payment_status.php?id=<?= (int)$id ?>&type=<?= $isTrip ? 'trip' : 'rental' ?>', {cache:'no-store'});
        const statusData = await statusResponse.json();
        if (['Dibayar', 'Selesai'].includes(statusData.status)) {
            clearInterval(paymentCheck);
            window.location.reload();
        }
    } catch (e) {}
    if (paymentCheckCount >= 40) clearInterval(paymentCheck);
}, 3000);
</script>
<?php endif; ?>
<?php require 'partials/footer.php'; ?>
