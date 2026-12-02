<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$filmStatuses = ['now_showing' => 'Sedang tayang', 'coming_soon' => 'Akan datang'];
$posterPreview = $filmEdit !== null ? ImageResolver::resolve($filmEdit['poster']) : '';
$bannerPreview = $filmEdit !== null ? ImageResolver::resolve($filmEdit['banner']) : '';
?>
<section class="admin-page">
    <h1>Film</h1>
    <p class="admin-intro">Tambah dan kelola informasi film.</p>

    <?php if ($flash): ?>
        <div class="admin-alert is-<?= $e($flash[0]) ?>" role="alert"><?= $e($flash[1]) ?></div>
    <?php endif; ?>
    <?php if ($expiredShowtimesSoftDeleted > 0): ?>
        <div class="admin-alert is-success" role="status"><?= (int) $expiredShowtimesSoftDeleted ?> jadwal lampau ditandai nonaktif; riwayatnya tetap tersimpan.</div>
    <?php endif; ?>

    <section class="admin-card admin-manage-section">
        <h2><?= $filmEdit !== null ? 'Ubah film' : 'Tambah film' ?></h2>
        <form class="admin-manage-form" method="POST" enctype="multipart/form-data" action="index.php?page=admin/films">
            <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
            <input type="hidden" name="action" value="save_film">
            <?php if ($filmEdit !== null): ?>
                <input type="hidden" name="id" value="<?= (int) $filmEdit['id'] ?>">
            <?php endif; ?>

            <div class="admin-form-grid">
                <label class="admin-field">Judul *
                    <input type="text" name="judul" maxlength="150" required value="<?= $e($filmEdit['judul'] ?? '') ?>">
                </label>
                <label class="admin-field">Genre
                    <input type="text" name="genre" maxlength="100" value="<?= $e($filmEdit['genre'] ?? '') ?>">
                </label>
                <label class="admin-field">Durasi (menit)
                    <input type="number" name="durasi" min="1" value="<?= $e($filmEdit['durasi'] ?? '') ?>">
                </label>
                <label class="admin-field">Rating usia
                    <input type="text" name="rating_usia" maxlength="10" placeholder="Contoh: 13+" value="<?= $e($filmEdit['rating_usia'] ?? '') ?>">
                </label>
                <label class="admin-field">Status *
                    <select name="status" required>
                        <?php foreach ($filmStatuses as $value => $label): ?>
                            <option value="<?= $e($value) ?>"<?= ($filmEdit['status'] ?? 'coming_soon') === $value ? ' selected' : '' ?>>
                                <?= $e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="admin-field">URL trailer
                    <input type="url" name="trailer_url" maxlength="500" placeholder="https://" value="<?= $e($filmEdit['trailer_url'] ?? '') ?>">
                </label>
                <label class="admin-field">Poster * (JPG, PNG, WebP)
                    <input type="file" name="poster" accept="image/jpeg,image/png,image/webp"<?= $filmEdit === null ? ' required' : '' ?>>
                    <small>Maksimal 8 MB.</small>
                    <?php if ($posterPreview !== ''): ?>
                        <span class="admin-current-image">
                            <img src="<?= $e($posterPreview) ?>" alt="Poster film saat ini">
                            Poster saat ini
                        </span>
                    <?php endif; ?>
                </label>
                <label class="admin-field">Banner (JPG, PNG, WebP)
                    <input type="file" name="banner" accept="image/jpeg,image/png,image/webp">
                    <small>Maksimal 8 MB.</small>
                    <?php if ($bannerPreview !== ''): ?>
                        <span class="admin-current-image is-banner">
                            <img src="<?= $e($bannerPreview) ?>" alt="Banner film saat ini">
                            Banner saat ini
                        </span>
                    <?php endif; ?>
                </label>
                <label class="admin-field is-full">Sinopsis
                    <textarea name="sinopsis" rows="4" maxlength="5000"><?= $e($filmEdit['sinopsis'] ?? '') ?></textarea>
                </label>
            </div>
            <div class="admin-form-actions">
                <button class="admin-button" type="submit"><?= $filmEdit !== null ? 'Simpan perubahan' : 'Tambah film' ?></button>
                <?php if ($filmEdit !== null): ?>
                    <a class="admin-button is-ghost" href="index.php?page=admin/films">Batal edit</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($films === []): ?>
            <p class="admin-empty">Belum ada film.</p>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Judul</th><th>Genre</th><th>Durasi</th><th>Status</th><th>Jadwal</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($films as $film): ?>
                            <tr>
                                <td><strong><?= $e($film['judul']) ?></strong></td>
                                <td><?= $e($film['genre'] ?: '-') ?></td>
                                <td><?= $film['durasi'] !== null ? (int) $film['durasi'] . ' menit' : '-' ?></td>
                                <td><?= $e($filmStatuses[$film['status']] ?? $film['status']) ?></td>
                                <td><?= (int) $film['jadwal_count'] ?></td>
                                <td>
                                    <div class="admin-row-actions">
                                        <a class="admin-button is-small" href="index.php?page=admin/films&amp;edit_film=<?= (int) $film['id'] ?>">Edit</a>
                                        <form method="POST" action="index.php?page=admin/films"
                                              onsubmit="return confirm('Hapus film beserta jadwalnya? Penghapusan dibatalkan jika masih ada pemesanan.');">
                                            <input type="hidden" name="csrf_token" value="<?= $e(Auth::csrfToken()) ?>">
                                            <input type="hidden" name="action" value="delete_film">
                                            <input type="hidden" name="id" value="<?= (int) $film['id'] ?>">
                                            <button class="admin-button is-small is-danger" type="submit">Hapus</button>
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
