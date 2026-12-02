<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="admin-page">
    <h1>Studio</h1>
    <p class="admin-intro">Atur nama studio dan kapasitas tempat duduk.</p>

    <?php if ($flash): ?>
        <div class="admin-alert is-<?= $e($flash[0]) ?>" role="alert"><?= $e($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($expiredShowtimesSoftDeleted > 0): ?>
        <div class="admin-alert is-success" role="status"><?= (int) $expiredShowtimesSoftDeleted ?> jadwal lampau ditandai nonaktif; riwayatnya tetap tersimpan.</div>
    <?php endif; ?>

    <section class="admin-card admin-manage-section">
        <h2><?= $roomEdit !== null ? 'Ubah studio' : 'Tambah studio' ?></h2>
        <form class="admin-manage-form" method="POST" action="index.php?page=admin/studios">
            <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
            <input type="hidden" name="action" value="save_room">
            <?php if ($roomEdit !== null): ?>
                <input type="hidden" name="id" value="<?= (int) $roomEdit['id'] ?>">
            <?php endif; ?>

            <div class="admin-form-grid">
                <label class="admin-field">Nama studio *
                    <input type="text" name="nama_ruangan" maxlength="50" required value="<?= $e($roomEdit['nama_ruangan'] ?? '') ?>">
                </label>
                <label class="admin-field">Jumlah baris * (1-26)
                    <input type="number" name="jumlah_baris" min="1" max="26" required value="<?= $e($roomEdit['jumlah_baris'] ?? '') ?>"<?= (int) ($roomEdit['protected_jadwal_count'] ?? 0) > 0 ? ' readonly' : '' ?>>
                </label>
                <label class="admin-field">Kursi per baris *
                    <input type="number" name="jumlah_kolom" min="1" max="255" required value="<?= $e($roomEdit['jumlah_kolom'] ?? '') ?>"<?= (int) ($roomEdit['protected_jadwal_count'] ?? 0) > 0 ? ' readonly' : '' ?>>
                </label>
            </div>
            <?php if ((int) ($roomEdit['protected_jadwal_count'] ?? 0) > 0): ?>
                <p class="admin-note">Ukuran kursi terkunci karena masih dipakai jadwal aktif atau riwayat pemesanan.</p>
            <?php endif; ?>
            <div class="admin-form-actions">
                <button class="admin-button" type="submit"><?= $roomEdit !== null ? 'Simpan perubahan' : 'Tambah studio' ?></button>
                <?php if ($roomEdit !== null): ?>
                    <a class="admin-button is-ghost" href="index.php?page=admin/studios">Batal edit</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($rooms === []): ?>
            <p class="admin-empty">Belum ada studio.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Nama studio</th><th>Ukuran kursi</th><th>Kapasitas</th><th>Jadwal</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room): ?>
                            <?php $hasProtectedShowtimes = (int) $room['protected_jadwal_count'] > 0; ?>
                            <tr>
                                <td><strong><?= $e($room['nama_ruangan']) ?></strong></td>
                                <td><?= (int) $room['jumlah_baris'] ?> x <?= (int) $room['jumlah_kolom'] ?></td>
                                <td><?= (int) $room['jumlah_baris'] * (int) $room['jumlah_kolom'] ?></td>
                                <td><?= (int) $room['jadwal_count'] ?></td>
                                <td>
                                    <div class="admin-row-actions">
                                        <a class="admin-button is-small" href="index.php?page=admin/studios&amp;edit_room=<?= (int) $room['id'] ?>">Edit</a>
                                        <form method="POST" action="index.php?page=admin/studios"
                                              onsubmit="return confirm('Hapus studio ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
                                            <input type="hidden" name="action" value="delete_room">
                                            <input type="hidden" name="id" value="<?= (int) $room['id'] ?>">
                                            <button class="admin-button is-small is-danger" type="submit"<?= $hasProtectedShowtimes ? ' disabled title="Studio masih dipakai jadwal aktif atau riwayat pemesanan."' : '' ?>>Hapus</button>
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
