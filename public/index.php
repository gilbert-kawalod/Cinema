<?php
 
session_start();
define('BASE_PATH', dirname(__DIR__));
$publicDirectory = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/public/index.php'));
$applicationDirectory = dirname($publicDirectory);
define('APP_BASE_URL', $applicationDirectory === '/' ? '' : rtrim($applicationDirectory, '/'));
 
require BASE_PATH . '/config/database.php';
require BASE_PATH . '/app/Core/Auth.php';
require BASE_PATH . '/app/Core/ImageResolver.php';
require BASE_PATH . '/app/models/User.php';
require BASE_PATH . '/app/models/Film.php';
require BASE_PATH . '/app/models/Booking.php';
require BASE_PATH . '/app/models/Admin.php';
require BASE_PATH . '/app/Controller/AuthController.php';
require BASE_PATH . '/app/Controller/RegisterController.php';
require BASE_PATH . '/app/Controller/AdminController.php';
require BASE_PATH . '/app/Controller/UserController.php';
require BASE_PATH . '/app/Controller/BookingController.php';
 
 
$page = $_GET['page'] ?? ('login');
 
if ($page === 'login' && Auth::check()) {
    $destination = ($_SESSION['user']['role'] ?? '') === 'admin' ? 'admin/dashboard' : 'home';
    header('Location: ' . APP_BASE_URL . '/' . $destination);
    exit;
}

switch($page) {
    case 'login':
        (new AuthController)->showLogin();
        break;
    case 'login-process':
        (new AuthController)->loginProcess();
        break;
    case 'register':
        (new RegisterController)->showRegister();
        break;
    case 'register-process':
        (new RegisterController)->registerProcess();
        break;
    case 'logout':
        Auth::requireLogin();
        (new AuthController)->logout();
        break;
    case 'admin/dashboard':
        Auth::requireRole('admin');
        (new AdminController)->index();
        break;
    case 'admin/manage':
        Auth::requireRole('admin');
        (new AdminController)->manage();
        break;
    case 'admin/films':
        Auth::requireRole('admin');
        (new AdminController)->films();
        break;
    case 'admin/showtimes':
        Auth::requireRole('admin');
        (new AdminController)->showtimes();
        break;
    case 'admin/studios':
        Auth::requireRole('admin');
        (new AdminController)->studios();
        break;
    case 'admin/bookings':
        Auth::requireRole('admin');
        (new AdminController)->bookings();
        break;
    case 'admin/booking-cancel':
        Auth::requireRole('admin');
        (new AdminController)->cancelBooking();
        break;
    case 'booking':
        Auth::requireLogin();
        (new BookingController)->index();
        break;
    case 'history':
        Auth::requireRole('user');
        (new BookingController)->history();
        break;
    case 'home':
        (new UserController)->index();
        break;
    case 'about':
        require BASE_PATH . '/app/Views/user/about.php';
        break;
    default:
        http_response_code(404);
        echo 'Halaman tidak ditemukan.';
        break;
}