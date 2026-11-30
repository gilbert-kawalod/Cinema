<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
</head>
<body>
    <?php if (isset($_SESSION['login-error'])): ?>
        <p role="alert"><?= htmlspecialchars($_SESSION['login-error'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php unset($_SESSION['login-error']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['register-success'])): ?>
        <p role="status"><?= htmlspecialchars($_SESSION['register-success'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php unset($_SESSION['register-success']); ?>
    <?php endif; ?>
    <form method="POST" action="index.php?page=login-process">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <label>Email<br>
            <input type="text" name="identifier" autocomplete="username" required>
        </label><br>
        <label>Password<br>
            <input type="password" name="password" autocomplete="current-password" required>
        </label><br>
        <button>Masuk</button>
    </form>
    <p>Belum punya akun? <a href="index.php?page=register">Daftar</a></p>
</body>
</html>