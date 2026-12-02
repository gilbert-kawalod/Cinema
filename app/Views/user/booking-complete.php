<?php
$paymentLabels = [
    'transfer' => 'Transfer bank',
    'qris' => 'QRIS',
    'ewallet' => 'E-wallet',
    'tunai' => 'Tunai',
];
?>
<section class="booking-complete" aria-labelledby="booking-complete-title">
    <div class="payment-success-icon" aria-hidden="true">✓</div>
    <h2 id="booking-complete-title">Pembayaran berhasil</h2>
    <p>Pesananmu sudah tercatat lunas.</p>

    <dl class="confirmation-details">
        <dt>Kode booking</dt>
        <dd><?= htmlspecialchars($bookingResult['kode_booking'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Film</dt>
        <dd><?= htmlspecialchars($bookingResult['judul'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Jadwal</dt>
        <dd>
            <?= htmlspecialchars(date('d/m/Y', strtotime($bookingResult['tanggal'])), ENT_QUOTES, 'UTF-8') ?>
            · <?= htmlspecialchars(substr($bookingResult['jam_mulai'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
        </dd>
        <dt>Studio</dt>
        <dd><?= htmlspecialchars($bookingResult['nama_ruangan'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Kursi</dt>
        <dd><?= htmlspecialchars($bookingResult['kursi'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Metode bayar</dt>
        <dd><?= htmlspecialchars($paymentLabels[$bookingResult['metode_bayar']] ?? $bookingResult['metode_bayar'], ENT_QUOTES, 'UTF-8') ?></dd>
        <dt>Total</dt>
        <dd>Rp<?= number_format((float) $bookingResult['total_harga'], 0, ',', '.') ?></dd>
    </dl>

    <a class="home-button" href="index.php?page=home">Kembali ke beranda</a>
</section>
