<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - Moviplex Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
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
                <a href="index.php?page=admin/manage"<?= $activePage === 'manage' ? ' aria-current="page"' : '' ?>>
                    Kelola Bioskop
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
                <span>Moviplex</span>
                <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
            </header>
            <?php require $contentView; ?>
        </main>
    </div>
</body>
</html>
