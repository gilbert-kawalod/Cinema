<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="admin-page">
    <h1>Jadwal Tayang</h1>
    <p class="admin-intro">Jadwal lampau otomatis dinonaktifkan dan tetap tersimpan sebagai riwayat pemesanan.</p>

    <?php if ($flash): ?>
        <div class="admin-alert is-<?= $e($flash[0]) ?>" role="alert"><?= $e($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($expiredShowtimesSoftDeleted > 0): ?>
        <div class="admin-alert is-success" role="status"><?= (int) $expiredShowtimesSoftDeleted ?> jadwal lampau ditandai nonaktif; riwayatnya tetap tersimpan.</div>
    <?php endif; ?>

    <section class="admin-card admin-manage-section">
        <h2><?= $showtimeEdit !== null ? 'Ubah jadwal' : 'Tambah jadwal' ?></h2>
        <?php if ($films === [] || $rooms === []): ?>
            <p class="admin-note">Untuk membuat jadwal, dibutuhkan minimal satu film berstatus Sedang tayang dan satu studio.</p>
        <?php endif; ?>
        <form class="admin-manage-form" method="POST" action="index.php?page=admin/showtimes<?= $dateFilter !== null ? '&amp;tanggal=' . $e($dateFilter) : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
            <input type="hidden" name="action" value="save_showtime">
            <?php if ($showtimeEdit !== null): ?>
                <input type="hidden" name="id" value="<?= (int) $showtimeEdit['id'] ?>">
            <?php endif; ?>

            <div class="admin-form-grid">
                <label class="admin-field">Film *
                    <select name="film_id" required>
                        <option value="">Pilih film</option>
                        <?php foreach ($films as $film): ?>
                            <option value="<?= (int) $film['id'] ?>"<?= (int) ($showtimeEdit['film_id'] ?? 0) === (int) $film['id'] ? ' selected' : '' ?>>
                                <?= $e($film['judul']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="admin-field">Studio *
                    <select name="ruangan_id" required>
                        <option value="">Pilih studio</option>
                        <?php foreach ($rooms as $room): ?>
                            <option value="<?= (int) $room['id'] ?>"<?= (int) ($showtimeEdit['ruangan_id'] ?? 0) === (int) $room['id'] ? ' selected' : '' ?>>
                                <?= $e($room['nama_ruangan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="admin-field">Tanggal *
                    <input type="date" name="tanggal" min="<?= $e($today) ?>" required value="<?= $e($dateDefault) ?>">
                </label>
                <label class="admin-field">Jam mulai *
                    <input type="time" name="jam_mulai" required value="<?= $e(isset($showtimeEdit['jam_mulai']) ? substr($showtimeEdit['jam_mulai'], 0, 5) : '') ?>">
                </label>
                <label class="admin-field">Harga tiket (Rp) *
                    <input type="number" name="harga" min="0.01" step="0.01" required value="<?= $e($showtimeEdit['harga'] ?? '') ?>">
                </label>
            </div>
            <div class="admin-form-actions">
                <button class="admin-button" type="submit"<?= $films === [] || $rooms === [] ? ' disabled' : '' ?>>
                    <?= $showtimeEdit !== null ? 'Simpan perubahan' : 'Tambah jadwal' ?>
                </button>
                <?php if ($showtimeEdit !== null): ?>
                    <a class="admin-button is-ghost" href="index.php?page=admin/showtimes">Batal edit</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="admin-card admin-table-card">
        <div class="admin-card-head">
            <h2>Daftar jadwal</h2>
        </div>
        <form class="admin-filter" method="GET" action="index.php">
            <input type="hidden" name="page" value="admin/showtimes">
            <input type="date" name="tanggal" min="<?= $e($today) ?>" value="<?= $e($dateFilter ?? '') ?>" aria-label="Filter tanggal jadwal">
            <button class="admin-button" type="submit">Filter</button>
            <?php if ($dateFilter !== null): ?>
                <a class="admin-button is-ghost" href="index.php?page=admin/showtimes">Semua tanggal</a>
            <?php endif; ?>
        </form>

        <?php if ($showtimes === []): ?>
            <p class="admin-empty"><?= $dateFilter !== null ? 'Tidak ada jadwal pada tanggal ini.' : 'Belum ada jadwal tayang.' ?></p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Tanggal</th><th>Jam</th><th>Film</th><th>Studio</th><th>Harga</th><th>Pemesanan</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($showtimes as $showtime): ?>
                            <?php $hasBookings = (int) $showtime['booking_count'] > 0; ?>
                            <tr>
                                <td><?= $e(date('d/m/Y', strtotime($showtime['tanggal']))) ?></td>
                                <td><?= $e(substr($showtime['jam_mulai'], 0, 5)) ?></td>
                                <td><?= $e($showtime['judul']) ?></td>
                                <td><?= $e($showtime['nama_ruangan']) ?></td>
                                <td>Rp<?= $e(number_format((float) $showtime['harga'], 0, ',', '.')) ?></td>
                                <td><?= (int) $showtime['booking_count'] ?></td>
                                <td>
                                    <div class="admin-row-actions">
                                        <?php if ($hasBookings): ?>
                                            <button class="admin-button is-small" type="button" disabled title="Jadwal sudah memiliki pemesanan.">Edit</button>
                                        <?php else: ?>
                                            <a class="admin-button is-small" href="index.php?page=admin/showtimes&amp;edit_showtime=<?= (int) $showtime['id'] ?><?= $dateFilter !== null ? '&amp;tanggal=' . $e($dateFilter) : '' ?>">Edit</a>
                                        <?php endif; ?>
                                        <form method="POST" action="index.php?page=admin/showtimes<?= $dateFilter !== null ? '&amp;tanggal=' . $e($dateFilter) : '' ?>"
                                              onsubmit="return confirm('Nonaktifkan jadwal ini? Riwayat pemesanan tetap tersimpan.');">
                                            <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
                                            <input type="hidden" name="action" value="delete_showtime">
                                            <input type="hidden" name="id" value="<?= (int) $showtime['id'] ?>">
                                            <button class="admin-button is-small is-danger" type="submit"<?= $hasBookings ? ' disabled title="Jadwal sudah memiliki pemesanan."' : '' ?>>Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
