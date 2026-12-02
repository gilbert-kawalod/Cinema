<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= htmlspecialchars(APP_BASE_URL . '/', ENT_QUOTES, 'UTF-8') ?>">
    <title>History | Moviplex</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/navbar.css') ?>">
    <link rel="stylesheet" href="assets/css/history.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/history.css') ?>">
</head>
<body>
    <?php require BASE_PATH . '/app/Views/layouts/navbar.php'; ?>

    <main class="history-content">
        <h1>History</h1>
        <?php
        $paymentLabels = [
            'transfer' => 'Transfer bank',
            'qris' => 'QRIS',
            'ewallet' => 'E-wallet',
            'tunai' => 'Tunai',
        ];
        $statusLabels = [
            'paid' => 'Paid',
            'cancelled' => 'Cancelled',
        ];
        ?>
        <?php if ($bookings === []): ?>
            <p>Belum ada riwayat pemesanan.</p>
        <?php else: ?>
            <?php foreach ($bookings as $booking): ?>
                <article class="history-item">
                    <header class="history-item-header">
                        <div>
                            <h2><?= htmlspecialchars($booking['judul'], ENT_QUOTES, 'UTF-8') ?></h2>
                            <p class="history-code">Kode booking: <?= htmlspecialchars($booking['kode_booking'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <span class="history-status <?= $booking['status'] === 'paid' ? 'is-paid' : 'is-cancelled' ?>">
                            <?= htmlspecialchars($statusLabels[$booking['status']] ?? ucfirst($booking['status']), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </header>
                    <dl class="history-details">
                        <div class="history-detail">
                            <dt>Jadwal</dt>
                            <dd>
                                <?= htmlspecialchars(date('d/m/Y', strtotime($booking['tanggal'])), ENT_QUOTES, 'UTF-8') ?>
                                · <?= htmlspecialchars(substr($booking['jam_mulai'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                            </dd>
                        </div>
                        <div class="history-detail">
                            <dt>Studio</dt>
                            <dd><?= htmlspecialchars($booking['nama_ruangan'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="history-detail">
                            <dt>Kursi</dt>
                            <dd><?= htmlspecialchars($booking['kursi'] ?: '-', ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="history-detail">
                            <dt>Metode bayar</dt>
                            <dd><?= htmlspecialchars($paymentLabels[$booking['metode_bayar']] ?? ucfirst($booking['metode_bayar']), ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="history-detail history-detail-total">
                            <dt>Total</dt>
                            <dd>Rp<?= number_format((float) $booking['total_harga'], 0, ',', '.') ?></dd>
                        </div>
                    </dl>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
</body>
</html>
