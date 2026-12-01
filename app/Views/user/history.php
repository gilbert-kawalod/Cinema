<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History | Moviplex</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/history.css">
</head>
<body>
    <?php require BASE_PATH . '/app/Views/layouts/navbar.php'; ?>

    <main class="history-content">
        <h1>History</h1>
        <?php if ($bookings === []): ?>
            <p>Belum ada riwayat pemesanan.</p>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <article class="history-item">
                    <h2><?= htmlspecialchars($booking['judul'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p>Kode booking: <?= htmlspecialchars($booking['kode_booking'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p>
                        <?= htmlspecialchars(date('d-m-Y', strtotime($booking['tanggal'])), ENT_QUOTES, 'UTF-8') ?>
                        · <?= htmlspecialchars($booking['jam_mulai'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <p>Kursi: <?= htmlspecialchars($booking['kursi'] ?: '-', ENT_QUOTES, 'UTF-8') ?></p>
                    <p>Status: <?= htmlspecialchars($booking['status'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p>Total: Rp<?= number_format((float) $booking['total_harga'], 0, ',', '.') ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
