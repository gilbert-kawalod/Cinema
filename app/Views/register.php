<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= htmlspecialchars(APP_BASE_URL . '/', ENT_QUOTES, 'UTF-8') ?>">
    <title>Daftar</title>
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
                <h1>Daftar</h1>
                <p>Buat akun baru untuk mulai memesan tiket.</p>
            </header>
 
            <?php if (isset($_SESSION['register-error'])): ?>
                <p class="auth-alert is-error" role="alert"><?= htmlspecialchars($_SESSION['register-error'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php unset($_SESSION['register-error']); ?>
            <?php endif; ?>
 
            <form class="auth-form" method="POST" action="register-process">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label class="form-field">Nama
                    <input type="text" name="nama" maxlength="100" autocomplete="name" required>
                </label>
                <label class="form-field">Email
                    <input type="email" name="email" maxlength="100" autocomplete="email" required>
                </label>
                <label class="form-field">Password
                    <input type="password" name="password" minlength="8" autocomplete="new-password" required>
                    <small>Minimal 8 karakter.</small>
                </label>
                <label class="form-field">Konfirmasi password
                    <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                </label>
                <label class="form-field">Nomor HP (opsional)
                    <input type="tel" name="no_hp" maxlength="20" autocomplete="tel">
                </label>
                <button class="auth-button" type="submit">Daftar</button>
            </form>
 
            <p class="auth-switch">Sudah punya akun? <a href="login">Masuk</a></p>
        </section>
    </main>
    <script src="assets/js/home.js"></script>
</body>
</html>