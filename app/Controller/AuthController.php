<?php

class AuthController 
{
    public function showLogin(): void 
    {
        require BASE_PATH . '/app/Views/login.php';
    }
    public function loginProcess(): void {

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            exit('Method not allowed');
        }

        if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Token CSRF tidak valid.');
        }

        $identifier = $_POST['identifier'] ?? null;
        $password = $_POST['password'] ?? null;


        if (!is_string($identifier) || !is_string($password) || trim($identifier) === '' || $password === '') {
            $_SESSION['login-error'] = "Email atau password tidak boleh kosong";
        } else {
            $account = (new User())->authenticate(trim($identifier), $password);
            if ($account === null) {
                $_SESSION['login-error'] = "Email atau password salah.";
            } else {
                session_regenerate_id(true);
                unset($_SESSION['csrf_token']);
                $_SESSION['user'] = $account;

                $destination = $account['role'] === 'admin' ? 'admin/dashboard' : 'home';
                header('Location: index.php?page=' . $destination);
                exit;
            }
        }

        header('Location: index.php?page=login');
        exit;
    }
}