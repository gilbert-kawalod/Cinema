<?php
$formatDuration = static function (?string $duration): ?string {
    if (!$duration) {
        return null;
    }

    $minutes = (int) $duration;
    return floor($minutes / 60) . 'j ' . ($minutes % 60) . 'm';
};
$filmDetails = array_filter([
    $film['genre'],
    $formatDuration($film['durasi']),
    $film['rating_usia'],
]);
?>
<div class="booking-overlay"
     data-booking-overlay
     data-booking-stage="<?= htmlspecialchars($bookingStep, ENT_QUOTES, 'UTF-8') ?>"
     data-film-id="<?= (int) $film['id'] ?>"
     data-showtime-id="<?= isset($showtime['id']) ? (int) $showtime['id'] : '' ?>">
    <section class="booking-modal" role="dialog" aria-modal="true" aria-labelledby="booking-title" tabindex="-1">
        <header class="booking-header">
            <h1 id="booking-title">
                <?= match ($bookingStep) {
                    'seats' => 'Pilih kursi',
                    'payment' => 'Pembayaran',
                    'complete' => 'Pembayaran berhasil',
                    default => 'Pesan tiket',
                } ?>
            </h1>
            <a class="booking-close" href="index.php?page=home" aria-label="Tutup booking" data-booking-close>&times;</a>
        </header>

        <?php if ($bookingStep === 'seats'): ?>
            <?php require BASE_PATH . '/app/Views/user/booking-seats.php'; ?>
        <?php elseif ($bookingStep === 'payment'): ?>
            <?php require BASE_PATH . '/app/Views/user/booking-payment.php'; ?>
        <?php elseif ($bookingStep === 'complete'): ?>
            <?php require BASE_PATH . '/app/Views/user/booking-complete.php'; ?>
        <?php else: ?>
            <div class="film-summary">
                <?php $poster = ImageResolver::resolve($film['poster']); ?>
                <img
                    class="film-poster"
                    src="<?= htmlspecialchars($poster, ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars('Poster ' . $film['judul'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="film-info">
                    <h2><?= htmlspecialchars($film['judul'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($filmDetails !== []): ?>
                        <p class="film-meta"><?= htmlspecialchars(implode(' · ', $filmDetails), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if (!empty($film['sinopsis'])): ?>
                        <p class="film-synopsis"><?= htmlspecialchars($film['sinopsis'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <form class="schedule-form">
                <h2 class="section-title">Pilih tanggal dan jam</h2>
                <?php if ($showtimesByDate === []): ?>
                    <p class="empty-schedule">Belum ada jadwal tersedia untuk film ini.</p>
                <?php else: ?>
                    <div class="schedule-dates">
                        <?php foreach ($showtimesByDate as $date => $dateShowtimes): ?>
                            <fieldset class="schedule-date">
                                <legend><?= htmlspecialchars(date('d/m/Y', strtotime($date)), ENT_QUOTES, 'UTF-8') ?></legend>
                                <div class="showtime-options">
                                    <?php foreach ($dateShowtimes as $showtime): ?>
                                        <label class="showtime-option">
                                            <input
                                                type="radio"
                                                name="showtime_id"
                                                value="<?= (int) $showtime['id'] ?>"
                                                <?= (int) $showtime['id'] === $selectedShowtimeId ? 'checked' : '' ?>>
                                            <span class="showtime-option-content">
                                                <strong><?= htmlspecialchars(substr($showtime['jam_mulai'], 0, 5), ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span><?= htmlspecialchars($showtime['nama_ruangan'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="showtime-price">Rp<?= number_format((float) $showtime['harga'], 0, ',', '.') ?></span>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <footer class="booking-footer">
                    <button class="next-button" type="button" data-booking-next <?= $selectedShowtimeId === null ? 'disabled' : '' ?>>Lanjut</button>
                </footer>
                <p class="booking-notice" aria-live="polite" data-booking-notice></p>
            </form>
        <?php endif; ?>
    </section>
</div>
