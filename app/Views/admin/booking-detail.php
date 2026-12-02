<?php
/** @var array $booking */
/** @var array|null $flash */

$e = static fn ($value): string => Format::e($value);

$isPaid = $booking['status'] === 'paid';
$canCancel = $isPaid && !$booking['sudah_mulai'];
$poster = ImageResolver::resolve($booking['poster']);
$ticketCount = count($booking['kursi_list']);
?>
<section class="admin-page">
    <a class="admin-back" href="index.php?page=admin/bookings">‹ Kembali ke daftar pemesanan</a>

    <div class="admin-page-header">
        <div>
            <h1><?= $e($booking['kode_booking']) ?></h1>
            <p class="admin-intro">Dipesan <?= $e(Format::tanggalPanjang($booking['created_at'])) ?>, pukul <?= $e(Format::jam(substr($booking['created_at'], 11))) ?></p>
        </div>
        <span class="admin-pill is-large is-<?= $e($booking['status']) ?>"><?= $isPaid ? 'Lunas' : 'Dibatalkan' ?></span>
    </div>

    <?php if ($flash): ?>
        <div class="admin-alert is-<?= $e($flash[0]) ?>" role="status"><?= $e($flash[1]) ?></div>
    <?php endif; ?>

    <div class="admin-grid admin-grid-detail">
        <div class="admin-stack">
            <section class="admin-card">
                <h2>Film &amp; jadwal</h2>
                <div class="admin-film">
                    <?php if ($poster !== ''): ?>
                        <img src="<?= $e($poster) ?>" alt="Poster <?= $e($booking['judul']) ?>">
                    <?php else: ?>
                        <div class="admin-film-empty" aria-hidden="true"></div>
                    <?php endif; ?>
                    <div>
                        <h3><?= $e($booking['judul']) ?></h3>
                        <p class="admin-muted">
                            <?= $e(implode(' · ', array_filter([
                                $booking['genre'],
                                $booking['durasi'] ? $booking['durasi'] . ' menit' : null,
                                $booking['rating_usia'],
                            ]))) ?>
                        </p>
                        <dl class="admin-facts">
                            <div><dt>Tanggal</dt><dd><?= $e(Format::tanggalPanjang($booking['tanggal'])) ?></dd></div>
                            <div><dt>Jam tayang</dt><dd><?= $e(Format::jam($booking['jam_mulai'])) ?></dd></div>
                            <div><dt>Studio</dt><dd><?= $e($booking['nama_ruangan']) ?></dd></div>
                            <div><dt>Harga/tiket</dt><dd><?= $e(Format::rupiah($booking['harga_tiket'])) ?></dd></div>
                        </dl>
                    </div>
                </div>
            </section>

            <section class="admin-card">
                <h2>Kursi</h2>
                <?php if ($ticketCount === 0): ?>
                    <p class="admin-empty">Kursi sudah dilepas karena pemesanan dibatalkan.</p>
                <?php else: ?>
                    <ul class="admin-seats">
                        <?php foreach ($booking['kursi_list'] as $seat): ?>
                            <li><?= $e($seat['kode_kursi']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p class="admin-muted"><?= $ticketCount ?> tiket × <?= $e(Format::rupiah($booking['harga_tiket'])) ?></p>
                <?php endif; ?>
            </section>
        </div>

        <div class="admin-stack">
            <section class="admin-card">
                <h2>Pelanggan</h2>
                <dl class="admin-facts is-stacked">
                    <div><dt>Nama</dt><dd><?= $e($booking['nama_user']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= $e($booking['email']) ?></dd></div>
                    <div><dt>No. HP</dt><dd><?= $e($booking['no_hp'] ?: '–') ?></dd></div>
                </dl>
            </section>

            <section class="admin-card">
                <h2>Pembayaran</h2>
                <dl class="admin-facts is-stacked">
                    <div><dt>Metode</dt><dd><?= $e(Format::metodeBayar($booking['metode_bayar'])) ?></dd></div>
                    <div><dt>Status</dt><dd><?= $isPaid ? 'Lunas' : 'Dibatalkan' ?></dd></div>
                    <div class="is-total"><dt>Total</dt><dd><?= $e(Format::rupiah($booking['total_harga'])) ?></dd></div>
                </dl>
            </section>

            <section class="admin-card">
                <h2>Tindakan</h2>
                <?php if ($canCancel): ?>
                    <p class="admin-muted">Membatalkan pemesanan akan membuka kembali kursi di atas agar bisa dipesan pelanggan lain.</p>
                    <form method="POST" action="index.php?page=admin/booking-cancel"
                          onsubmit="return confirm('Batalkan pemesanan <?= $e($booking['kode_booking']) ?>? Tindakan ini tidak dapat diurungkan.');">
                        <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
                        <button class="admin-button is-danger" type="submit">Batalkan pemesanan</button>
                    </form>
                <?php elseif (!$isPaid): ?>
                    <p class="admin-muted">Pemesanan ini sudah dibatalkan.</p>
                <?php else: ?>
                    <p class="admin-muted">Pemesanan tidak dapat dibatalkan karena film sudah mulai tayang.</p>
                <?php endif; ?>
            </section>
        </div>
    </div>
</section>
