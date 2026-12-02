<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= htmlspecialchars(APP_BASE_URL . '/', ENT_QUOTES, 'UTF-8') ?>">
    <title>Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/navbar.css') ?>">
    <link rel="stylesheet" href="assets/css/logindngregister.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/logindngregister.css') ?>">
</head>
<body class="auth-layout">
    <?php require BASE_PATH . '/app/Views/layouts/navbar.php'; ?>

    <main class="auth-page">
        <section class="auth-card">
            <header class="auth-header">
                <h1>Masuk</h1>
                <p>Masuk ke akun kamu untuk memesan tiket.</p>
            </header>
 
            <?php if (isset($_SESSION['login-error'])): ?>
                <p class="auth-alert is-error" role="alert"><?= htmlspecialchars($_SESSION['login-error'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php unset($_SESSION['login-error']); ?>
            <?php endif; ?>
            <?php if (isset($_SESSION['register-success'])): ?>
                <p class="auth-alert is-success" role="status"><?= htmlspecialchars($_SESSION['register-success'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php unset($_SESSION['register-success']); ?>
            <?php endif; ?>
 
            <form class="auth-form" method="POST" action="login-process">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label class="form-field">Email
                    <input type="text" name="identifier" autocomplete="username" required>
                </label>
                <label class="form-field">Password
                    <input type="password" name="password" autocomplete="current-password" required>
                </label>
                <button class="auth-button" type="submit">Masuk</button>
            </form>
 
            <p class="auth-switch">Belum punya akun? <a href="register">Daftar</a></p>
        </section>
    </main>
    <script src="assets/js/home.js"></script>
</body>
</html>