<?php $currentPage = $_GET['page'] ?? 'home'; ?>
<header class="site-header">
    <nav class="navbar-inner" aria-label="Navigasi utama">
        <a class="brand" href="index.php?page=home" aria-label="Moviplex - Home">
            <img src="../moviplex_logo_white.png" alt="Moviplex">
        </a>

        <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="primary-navigation" data-menu-toggle>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <div class="nav-menu" id="primary-navigation">
            <div class="primary-nav">
<<<<<<< HEAD
                <a href="index.php?page=home"<?= $currentPage === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
                <a href="index.php?page=home#films">Films</a>
                <a href="index.php?page=about"<?= $currentPage === 'about' ? ' aria-current="page"' : '' ?>>About Us</a>
=======
                <a href="index.php?page=home" aria-current="page">Home</a>
                <a href="#about-us">About Us</a>
>>>>>>> 35276740599d4b9818acd4f0a6324ef5487197df
            </div>

            <div class="account-nav">
                <?php if (!Auth::check()): ?>
                    <a class="register-link" href="index.php?page=register">Register</a>
                    <a class="login-link" href="index.php?page=login">Login</a>
                <?php else: ?>
                    <div class="account-actions">
                        <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                            <a class="login-link" href="index.php?page=admin/dashboard">Dashboard</a>
                        <?php else: ?>
                            <a class="icon-link" href="index.php?page=history" aria-label="History" title="History">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/>
                                    <path d="M3 3v5h5M12 7v5l3 2"/>
                                </svg>
                            </a>
                        <?php endif; ?>
                        <form class="logout-form" method="POST" action="index.php?page=logout">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            <button class="logout-button" type="submit" aria-label="Logout" title="Logout">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M10 17l5-5-5-5M15 12H3"/>
                                    <path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>