<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - Moviplex Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/admin.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/admin.css') ?>">
</head>
<body>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="index.php?page=admin/dashboard">
                <img src="../moviplex_logo_white.png" alt="Moviplex">
            </a>

            <nav class="admin-nav" aria-label="Navigasi admin">
                <a href="index.php?page=admin/dashboard"<?= $activePage === 'dashboard' ? ' aria-current="page"' : '' ?>>
                    Dashboard
                </a>
                <a href="index.php?page=admin/films"<?= $activePage === 'films' ? ' aria-current="page"' : '' ?>>
                    Film
                </a>
                <a href="index.php?page=admin/showtimes"<?= $activePage === 'showtimes' ? ' aria-current="page"' : '' ?>>
                    Jadwal
                </a>
                <a href="index.php?page=admin/studios"<?= $activePage === 'studios' ? ' aria-current="page"' : '' ?>>
                    Studio
                </a>
                <a href="index.php?page=admin/bookings"<?= $activePage === 'bookings' ? ' aria-current="page"' : '' ?>>
                    Pemesanan
                </a>
            </nav>

            <form class="admin-logout-form" method="POST" action="index.php?page=logout">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <button class="admin-logout" type="submit">Logout</button>
            </form>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar">
                <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="admin-user"><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
            </header>
            <?php require $contentView; ?>
        </main>
    </div>
</body>
</html>
