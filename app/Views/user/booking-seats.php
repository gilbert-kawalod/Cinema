<?php
$occupiedSeatSet = array_fill_keys($occupiedSeats, true);
$selectedSeatSet = array_fill_keys($selectedSeats, true);
$rowCount = (int) $showtime['jumlah_baris'];
$columnCount = (int) $showtime['jumlah_kolom'];
?>
<div class="seat-booking">
    <div class="seat-layout">
        <section class="seat-picker" aria-label="Peta kursi">
            <div class="seat-legend" aria-label="Keterangan kursi">
                <span><i class="seat-legend-icon is-available" aria-hidden="true"></i>Tersedia</span>
                <span><i class="seat-legend-icon is-selected" aria-hidden="true"></i>Dipilih</span>
                <span><i class="seat-legend-icon is-occupied" aria-hidden="true"></i>Terisi</span>
            </div>
            <div class="screen-label">LAYAR</div>
            <div class="seat-map" style="--seat-columns: <?= $columnCount ?>">
                <?php for ($rowIndex = 0; $rowIndex < $rowCount; $rowIndex++): ?>
                    <?php $rowLabel = chr(65 + $rowIndex); ?>
                    <div class="seat-row">
                        <span class="seat-row-label"><?= $rowLabel ?></span>
                        <div class="seat-row-seats">
                            <?php for ($column = 1; $column <= $columnCount; $column++): ?>
                                <?php
                                $seatCode = $rowLabel . $column;
                                $isOccupied = isset($occupiedSeatSet[$seatCode]);
                                ?>
                                <label class="seat-option<?= $isOccupied ? ' is-occupied' : '' ?>">
                                    <input
                                        type="checkbox"
                                        value="<?= htmlspecialchars($seatCode, ENT_QUOTES, 'UTF-8') ?>"
                                        aria-label="<?= $isOccupied ? 'Kursi ' . $seatCode . ' sudah terisi' : 'Pilih kursi ' . $seatCode ?>"
                                        data-seat-selection
                                        <?= isset($selectedSeatSet[$seatCode]) ? 'checked' : '' ?>
                                        <?= $isOccupied ? 'disabled' : '' ?>>
                                    <span class="seat-number" aria-hidden="true"><?= $column ?></span>
                                </label>
                            <?php endfor; ?>
                        </div>
                        <span class="seat-row-label"><?= $rowLabel ?></span>
                    </div>
                <?php endfor; ?>
            </div>
        </section>

        <aside
            class="booking-summary"
            aria-labelledby="booking-summary-title"
            data-seat-summary
            data-price-per-seat="<?= htmlspecialchars((string) $showtime['harga'], ENT_QUOTES, 'UTF-8') ?>">
            <h2 id="booking-summary-title">Ringkasan</h2>
            <dl class="summary-details">
                <dt>Film</dt>
                <dd><?= htmlspecialchars($film['judul'], ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Tanggal</dt>
                <dd><?= htmlspecialchars(date('d/m/Y', strtotime($showtime['tanggal'])), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Jam</dt>
                <dd><?= htmlspecialchars(substr($showtime['jam_mulai'], 0, 5), ENT_QUOTES, 'UTF-8') ?></dd>
                <dt>Studio</dt>
                <dd><?= htmlspecialchars($showtime['nama_ruangan'], ENT_QUOTES, 'UTF-8') ?></dd>
            </dl>
            <div class="summary-seat-selection">
                <h3>Kursi dipilih</h3>
                <p data-selected-seats>Belum ada</p>
                <p class="seat-count" data-seat-count>0 kursi</p>
            </div>
            <dl class="summary-total">
                <dt>Harga per kursi</dt>
                <dd>Rp<?= number_format((float) $showtime['harga'], 0, ',', '.') ?></dd>
                <dt>Total</dt>
                <dd data-seat-total>Rp0</dd>
            </dl>
        </aside>
    </div>

    <footer class="booking-footer seat-booking-footer">
        <a
            class="back-link"
            href="index.php?page=booking&amp;film_id=<?= (int) $film['id'] ?>&amp;showtime_id=<?= (int) $showtime['id'] ?>"
            data-booking-back>
            Ubah jadwal
        </a>
        <button class="next-button" type="button" disabled data-booking-next>Lanjut</button>
    </footer>
    <p class="booking-notice" aria-live="polite" data-booking-notice></p>
</div>
