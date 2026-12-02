<?php
$backQuery = $paymentScheduleUnavailable
    ? http_build_query(['page' => 'booking', 'film_id' => (int) $film['id']])
    : http_build_query([
        'page' => 'booking',
        'film_id' => (int) $film['id'],
        'step' => 'seats',
        'showtime_id' => (int) $showtime['id'],
        'seats' => $selectedSeats,
    ]);
?>
<form
    class="payment-form"
    method="POST"
    action="index.php?page=booking&amp;film_id=<?= (int) $film['id'] ?>&amp;step=payment"
    data-payment-form>
    <?php if ($paymentError !== null): ?>
        <p class="payment-error" role="alert" data-payment-error><?= htmlspecialchars($paymentError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <p class="payment-error" role="alert" data-payment-error></p>
    <?php endif; ?>

    <div class="payment-layout">
        <fieldset class="payment-options" <?= $paymentUnavailable ? 'disabled' : '' ?>>
            <legend>Pilih metode pembayaran</legend>
            <div class="payment-option-list">
                <?php foreach ($paymentMethods as $method => $label): ?>
                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="<?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?>"
                            <?= $paymentMethod === $method ? 'checked' : '' ?>
                            required>
                        <span class="payment-option-card">
                            <strong><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if ($method === 'tunai'): ?>
                                <span>Bayar langsung di kasir</span>
                            <?php elseif ($method === 'qris'): ?>
                                <span>Pembayaran QRIS</span>
                            <?php elseif ($method === 'ewallet'): ?>
                                <span>Dompet digital</span>
                            <?php else: ?>
                                <span>Transfer melalui bank</span>
                            <?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <aside class="payment-summary-column" aria-labelledby="payment-summary-title">
            <h2 class="payment-summary-title" id="payment-summary-title">Ringkasan</h2>
            <div class="booking-summary payment-summary">
                <dl class="summary-details">
                    <dt>Film</dt>
                    <dd><?= htmlspecialchars($film['judul'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Tanggal</dt>
                    <dd><?= htmlspecialchars(date('d/m/Y', strtotime($showtime['tanggal'])), ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Jam</dt>
                    <dd><?= htmlspecialchars(substr($showtime['jam_mulai'], 0, 5), ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Studio</dt>
                    <dd><?= htmlspecialchars($showtime['nama_ruangan'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Kursi</dt>
                    <dd><?= htmlspecialchars(implode(', ', $selectedSeats), ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>Jumlah tiket</dt>
                    <dd><?= count($selectedSeats) ?> kursi</dd>
                </dl>
                <dl class="summary-total">
                    <dt>Total</dt>
                    <dd>Rp<?= number_format($paymentTotal, 0, ',', '.') ?></dd>
                </dl>
            </div>
        </aside>
    </div>

    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="showtime_id" value="<?= (int) $showtime['id'] ?>">
    <?php foreach ($selectedSeats as $seatCode): ?>
        <input type="hidden" name="seats[]" value="<?= htmlspecialchars($seatCode, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>

    <footer class="booking-footer payment-footer">
        <a
            class="back-link"
            href="index.php?<?= htmlspecialchars($backQuery, ENT_QUOTES, 'UTF-8') ?>"
            data-booking-back>
            Kembali
        </a>
        <button class="next-button" type="submit" <?= $paymentUnavailable ? 'disabled' : '' ?>>Bayar sekarang</button>
    </footer>
</form>
