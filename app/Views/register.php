<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar</title>
</head>
<body>
    <?php if (isset($_SESSION['register-error'])): ?>
        <p role="alert"><?= htmlspecialchars($_SESSION['register-error'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php unset($_SESSION['register-error']); ?>
    <?php endif; ?>
    <form method="POST" action="index.php?page=register-process">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <label>Nama<br>
            <input type="text" name="nama" maxlength="100" autocomplete="name" required>
        </label><br>
        <label>Email<br>
            <input type="email" name="email" maxlength="100" autocomplete="email" required>
        </label><br>
        <label>Password<br>
            <input type="password" name="password" minlength="8" autocomplete="new-password" required>
        </label><br>
        <label>Konfirmasi password<br>
            <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
        </label><br>
        <label>Nomor HP (opsional)<br>
            <input type="tel" name="no_hp" maxlength="20" autocomplete="tel">
        </label><br>
        <button type="submit">Daftar</button>
    </form>
    <p>Sudah punya akun? <a href="index.php?page=login">Masuk</a></p>
</body>
</html>