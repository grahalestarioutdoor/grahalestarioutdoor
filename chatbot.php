<?php
require 'config.php';

$pageTitle = 'Pusat Bantuan';

require 'partials/header.php';
?>

<main class="narrow section" aria-labelledby="help-center-title">
    <div class="form-panel">
        <span class="eyebrow">PUSAT BANTUAN</span>
        <h1 id="help-center-title">Pusat Bantuan Graha Lestari Outdoor</h1>
        <p>
            Gunakan tombol Bantuan di kanan bawah untuk bertanya tentang produk,
            trip, pemesanan, pembayaran, dan status pesanan.
        </p>

        <div class="faq-list">
            <details>
                <summary>Bagaimana cara menyewa alat?</summary>
                <p>
                    Pilih produk, buka detail, tambahkan ke keranjang, isi data
                    penyewa, lalu buat pesanan.
                </p>
            </details>

            <details>
                <summary>Bagaimana cara ikut open trip?</summary>
                <p>
                    Pilih Open Trip, lihat jadwal dan kuota, lalu tekan Daftar
                    Sekarang.
                </p>
            </details>

            <details>
                <summary>Bagaimana cara melihat pesanan?</summary>
                <p>
                    Masuk ke akun lalu pilih menu Akun / Pesanan Saya.
                </p>
            </details>
        </div>
    </div>
</main>

<?php
require 'partials/footer.php';
?>