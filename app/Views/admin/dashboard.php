<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rp = static fn ($amount): string => 'Rp' . number_format((float) $amount, 0, ',', '.');
$days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

$revenueMax = max(1, ...array_column($revenue, 'total'));
$topMax = max(1, ...(array_map('intval', array_column($topFilms, 'tiket')) ?: [1]));
$statusLabel = ['upcoming' => 'Akan tayang', 'playing' => 'Sedang tayang', 'done' => 'Selesai'];
$bookingLabel = ['paid' => 'Paid', 'cancelled' => 'Cancelled'];
?>
<section class="admin-page">
    <h1>Dashboard</h1>
    <p class="admin-intro">Ringkasan aktivitas Moviplex per <?= $e(date('d/m/Y', strtotime($today))) ?>.</p>

    <div class="admin-card-grid is-four">
        <article class="admin-card admin-stat">
            <span>Pendapatan hari ini</span>
            <strong><?= $e($rp($summary['pendapatan_hari_ini'])) ?></strong>
        </article>
        <article class="admin-card admin-stat">
            <span>Tiket terjual hari ini</span>
            <strong><?= $e(number_format($summary['tiket_hari_ini'], 0, ',', '.')) ?></strong>
            <small><?= $e(number_format($summary['pemesanan_hari_ini'], 0, ',', '.')) ?> pemesanan</small>
        </article>
        <article class="admin-card admin-stat">
            <span>Okupansi jadwal hari ini</span>
            <strong><?= $e(number_format($occupancy, 0)) ?>%</strong>
            <small><?= $seatsSold ?> dari <?= $seatsTotal ?> kursi</small>
        </article>
        <article class="admin-card admin-stat">
            <span>Pendapatan bulan ini</span>
            <strong><?= $e($rp($summary['pendapatan_bulan_ini'])) ?></strong>
        </article>
    </div>

    <div class="admin-columns">
        <section class="admin-card">
            <h2>Pendapatan 7 hari terakhir</h2>
            <div class="admin-chart">
                <?php foreach ($revenue as $i => $point): ?>
                    <div class="admin-chart-col" title="<?= $e(date('d/m/Y', strtotime($point['tanggal']))) ?> · <?= $e($rp($point['total'])) ?>">
                        <div class="admin-chart-track">
                            <div class="admin-chart-bar" style="height: <?= round($point['total'] / $revenueMax * 100) ?>%"></div>
                        </div>
                        <span><?= $i === count($revenue) - 1 ? 'Hari ini' : $days[(int) date('w', strtotime($point['tanggal']))] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="admin-note">Total: <?= $e($rp(array_sum(array_column($revenue, 'total')))) ?></p>
        </section>

        <section class="admin-card">
            <h2>Film terlaris <small>30 hari terakhir</small></h2>
            <?php if ($topFilms === []): ?>
                <p>Belum ada penjualan tiket.</p>
            <?php else: ?>
                <ol class="admin-rank">
                    <?php foreach ($topFilms as $film): ?>
                        <li>
                            <div>
                                <strong><?= $e($film['judul']) ?></strong>
                                <span><?= (int) $film['tiket'] ?> tiket</span>
                            </div>
                            <div class="admin-meter"><span style="width: <?= round((int) $film['tiket'] / $topMax * 100) ?>%"></span></div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <section class="admin-card admin-table-card">
        <h2>Jadwal tayang hari ini</h2>
        <?php if ($showtimes === []): ?>
            <p>Tidak ada jadwal tayang hari ini.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Jam</th><th>Film</th><th>Studio</th><th>Kursi terisi</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($showtimes as $s): ?>
                            <?php $fill = $s['kapasitas'] > 0 ? $s['terjual'] / $s['kapasitas'] * 100 : 0; ?>
                            <tr>
                                <td><strong><?= $e(substr($s['jam_mulai'], 0, 5)) ?></strong></td>
                                <td><?= $e($s['judul']) ?></td>
                                <td><?= $e($s['nama_ruangan']) ?></td>
                                <td>
                                    <div class="admin-fill">
                                        <div class="admin-meter"><span style="width: <?= round($fill) ?>%"></span></div>
                                        <small><?= (int) $s['terjual'] ?>/<?= (int) $s['kapasitas'] ?></small>
                                    </div>
                                </td>
                                <td><span class="admin-status is-<?= $e($s['status_tayang']) ?>"><?= $e($statusLabel[$s['status_tayang']]) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card admin-table-card">
        <div class="admin-card-head">
            <h2>Pemesanan terbaru</h2>
            <a href="index.php?page=admin/bookings">Lihat semua</a>
        </div>
        <?php if ($recentBookings === []): ?>
            <p>Belum ada pemesanan.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Kode</th><th>Pelanggan</th><th>Film</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBookings as $b): ?>
                            <tr>
                                <td><strong><?= $e($b['kode_booking']) ?></strong></td>
                                <td><?= $e($b['nama_user']) ?></td>
                                <td>
                                    <?= $e($b['judul']) ?>
                                    <small><?= $e(date('d/m/Y', strtotime($b['tanggal']))) ?> · <?= $e(substr($b['jam_mulai'], 0, 5)) ?></small>
                                </td>
                                <td><?= $e($rp($b['total_harga'])) ?></td>
                                <td><span class="admin-status is-<?= $e($b['status']) ?>"><?= $e($bookingLabel[$b['status']]) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
