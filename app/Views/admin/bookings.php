<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rp = static fn ($amount): string => 'Rp' . number_format((float) $amount, 0, ',', '.');
$payment = ['transfer' => 'Transfer bank', 'qris' => 'QRIS', 'ewallet' => 'E-wallet', 'tunai' => 'Tunai'];
$statusLabel = ['paid' => 'Paid', 'cancelled' => 'Cancelled'];

$url = static function (int $pageNumber) use ($search, $status): string {
    $query = array_filter(['page' => 'admin/bookings', 'q' => $search, 'status' => $status, 'p' => $pageNumber > 1 ? $pageNumber : '']);

    return 'index.php?' . http_build_query($query);
};
?>
<section class="admin-page">
    <h1>Pemesanan</h1>
    <p class="admin-intro">Pantau pemesanan tiket dan batalkan pemesanan yang belum tayang.</p>

    <?php if ($flash): ?>
        <div class="admin-alert is-<?= $e($flash[0]) ?>" role="status"><?= $e($flash[1]) ?></div>
    <?php endif; ?>

    <div class="admin-card-grid is-four">
        <article class="admin-card admin-stat">
            <span>Total pemesanan</span>
            <strong><?= $e(number_format($summary['total'], 0, ',', '.')) ?></strong>
        </article>
        <article class="admin-card admin-stat">
            <span>Paid</span>
            <strong><?= $e(number_format($summary['lunas'], 0, ',', '.')) ?></strong>
        </article>
        <article class="admin-card admin-stat">
            <span>Cancelled</span>
            <strong><?= $e(number_format($summary['batal'], 0, ',', '.')) ?></strong>
        </article>
        <article class="admin-card admin-stat">
            <span>Total pendapatan</span>
            <strong><?= $e($rp($summary['pendapatan'])) ?></strong>
        </article>
    </div>

    <section class="admin-card admin-table-card">
        <form class="admin-filter" method="GET" action="index.php">
            <input type="hidden" name="page" value="admin/bookings">
            <input type="search" name="q" value="<?= $e($search) ?>" placeholder="Cari kode booking, nama, atau email" maxlength="100" aria-label="Cari pemesanan">
            <select name="status" aria-label="Filter status">
                <option value="">Semua status</option>
                <option value="paid"<?= $status === 'paid' ? ' selected' : '' ?>>Paid</option>
                <option value="cancelled"<?= $status === 'cancelled' ? ' selected' : '' ?>>Cancelled</option>
            </select>
            <button class="admin-button" type="submit">Cari</button>
            <?php if ($search !== '' || $status !== ''): ?>
                <a class="admin-button is-ghost" href="index.php?page=admin/bookings">Reset</a>
            <?php endif; ?>
        </form>

        <?php if ($bookings === []): ?>
            <p class="admin-empty"><?= ($search !== '' || $status !== '') ? 'Tidak ada pemesanan yang cocok.' : 'Belum ada pemesanan.' ?></p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Kode</th><th>Pelanggan</th><th>Film &amp; jadwal</th><th>Kursi</th>
                            <th>Total</th><th>Status</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td>
                                    <strong><?= $e($b['kode_booking']) ?></strong>
                                    <small><?= $e(date('d/m/Y H:i', strtotime($b['created_at']))) ?></small>
                                </td>
                                <td>
                                    <?= $e($b['nama_user']) ?>
                                    <small><?= $e($b['email']) ?></small>
                                </td>
                                <td>
                                    <?= $e($b['judul']) ?>
                                    <small><?= $e(date('d/m/Y', strtotime($b['tanggal']))) ?> · <?= $e(substr($b['jam_mulai'], 0, 5)) ?> · <?= $e($b['nama_ruangan']) ?></small>
                                </td>
                                <td><?= $e($b['kursi'] ?: '-') ?></td>
                                <td>
                                    <strong><?= $e($rp($b['total_harga'])) ?></strong>
                                    <small><?= $e($payment[$b['metode_bayar']] ?? $b['metode_bayar']) ?></small>
                                </td>
                                <td><span class="admin-status is-<?= $e($b['status']) ?>"><?= $e($statusLabel[$b['status']]) ?></span></td>
                                <td>
                                    <?php if ($b['status'] === 'paid' && (int) $b['belum_tayang'] === 1): ?>
                                        <form method="POST" action="index.php?page=admin/booking-cancel"
                                              onsubmit="return confirm('Batalkan pemesanan <?= $e($b['kode_booking']) ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                            <input type="hidden" name="back" value="<?= $e($url($page)) ?>">
                                            <button class="admin-button is-small is-danger" type="submit">Batalkan</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="admin-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="admin-pagination" aria-label="Halaman pemesanan">
                    <span><?= $e(number_format($totalRows, 0, ',', '.')) ?> pemesanan · halaman <?= $page ?> dari <?= $totalPages ?></span>
                    <div>
                        <?php if ($page > 1): ?>
                            <a href="<?= $e($url($page - 1)) ?>">‹ Sebelumnya</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= $e($url($page + 1)) ?>">Berikutnya ›</a>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</section>
