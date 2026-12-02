<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= htmlspecialchars(APP_BASE_URL . '/', ENT_QUOTES, 'UTF-8') ?>">
    <title>Pesan Tiket | Moviplex</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/booking.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/booking.css') ?>">
</head>
<body data-booking-standalone>
    <main class="booking-page">
        <?php require BASE_PATH . '/app/Views/user/booking-modal.php'; ?>
    </main>
    <script src="assets/js/booking.js?v=<?= filemtime(BASE_PATH . '/public/assets/js/booking.js') ?>" defer></script>
</body>
</html>
