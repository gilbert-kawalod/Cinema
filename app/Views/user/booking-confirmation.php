<?php
$selectedSeatNames = implode(', ', $selectedSeats);
$bookingTotal = count($selectedSeats) * (float) $showtime['harga'];
$seatQuery = http_build_query([
    'page' => 'booking',
    'film_id' => (int) $film['id'],
    'step' => 'seats',
    'showtime_id' => (int) $showtime['id'],
    'seats' => $selectedSeats,
]);
?>
<div class="confirmation-step">
    <p class="confirmation-intro">Periksa detail pilihanmu sebelum melanjutkan.</p>

    <section class="confirmation-card" aria-label="Ringkasan pemesanan">
        <img
            class="film-poster"
            src="<?= htmlspecialchars($film['poster'], ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars('Poster ' . $film['judul'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="confirmation-content">
            <h2><?= htmlspecialchars($film['judul'], ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if ($filmDetails !== []): ?>
                <p class="film-meta"><?= htmlspecialchars(implode(' · ', $filmDetails), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <dl class="confirmation-details">
                <dt>Tanggal</dt>
                <dd><?= htmlspecialchars(date('d/m/Y', strtotime($showtime['tanggal'])), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Jam</dt>
                <dd><?= htmlspecialchars(substr($showtime['jam_mulai'], 0, 5), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Studio</dt>
                <dd><?= htmlspecialchars($showtime['nama_ruangan'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Kursi</dt>
                <dd><?= htmlspecialchars($selectedSeatNames, ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Jumlah tiket</dt>
                <dd><?= count($selectedSeats) ?> kursi</dd>
            </dl>

            <div class="confirmation-total">
                <span>Total harga</span>
                <strong>Rp<?= number_format($bookingTotal, 0, ',', '.') ?></strong>
            </div>
        </div>
    </section>

    <footer class="booking-footer confirmation-footer">
        <a
            class="back-link"
            href="index.php?<?= htmlspecialchars($seatQuery, ENT_QUOTES, 'UTF-8') ?>"
            data-booking-back>
            Ubah kursi
        </a>
        <button class="next-button" type="button" data-booking-next>Konfirmasi</button>
    </footer>
    <p class="booking-notice" aria-live="polite" data-booking-notice></p>
</div>
