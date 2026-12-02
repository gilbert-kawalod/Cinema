<?php

class RegisterController
{
    public function showRegister(): void
    {
        require BASE_PATH . '/app/Views/register.php';
    }

    public function registerProcess(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }

        if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Token CSRF tidak valid.');
        }

        $name = $_POST['nama'] ?? null;
        $email = $_POST['email'] ?? null;
        $password = $_POST['password'] ?? null;
        $confirmation = $_POST['confirm_password'] ?? null;
        $phone = $_POST['no_hp'] ?? '';

        if (
            !is_string($name)
            || !is_string($email)
            || !is_string($password)
            || !is_string($confirmation)
            || !is_string($phone)
        ) {
            $this->redirectWithError('Data pendaftaran tidak valid.');
        }

        $name = trim($name);
        $email = trim($email);
        $phone = trim($phone);

        if ($name === '' || $email === '' || $password === '') {
            $this->redirectWithError('Nama, email, dan password wajib diisi.');
        }
        if (!$this->isWithinLength($name, 100) || !$this->isWithinLength($email, 100)) {
            $this->redirectWithError('Nama dan email maksimal 100 karakter.');
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->redirectWithError('Format email tidak valid.');
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $this->redirectWithError('Password harus 8 sampai 72 byte.');
        }
        if ($password !== $confirmation) {
            $this->redirectWithError('Konfirmasi password tidak cocok.');
        }
        if ($phone !== '' && !$this->isWithinLength($phone, 20)) {
            $this->redirectWithError('Nomor HP maksimal 20 karakter.');
        }

        $user = new User();
        if (!$user->register($name, $email, $password, $phone === '' ? null : $phone)) {
            $this->redirectWithError('Email sudah terdaftar.');
        }

        unset($_SESSION['csrf_token']);
        $_SESSION['register-success'] = 'Pendaftaran berhasil. Silakan login.';
        header('Location: ' . APP_BASE_URL . '/login');
        exit;
    }

    private function isWithinLength(string $value, int $maxLength): bool
    {
        $length = preg_match_all('/./us', $value);
        return $length !== false && $length <= $maxLength;
    }

    private function redirectWithError(string $message): void
    {
        $_SESSION['register-error'] = $message;
        header('Location: ' . APP_BASE_URL . '/register');
        exit;
    }
}
