<?php
class AdminController
{
    private const PER_PAGE = 10;

    public function index(): void
    {
        $admin = new Admin();

        $summary = $admin->summary();
        $showtimes = $admin->todaysShowtimes();
        $revenue = $admin->revenueLast7Days();
        $topFilms = $admin->topFilms();
        $recentBookings = $admin->recentBookings();
        $today = $admin->today();

        $seatsSold = array_sum(array_column($showtimes, 'terjual'));
        $seatsTotal = array_sum(array_column($showtimes, 'kapasitas'));
        $occupancy = $seatsTotal > 0 ? $seatsSold / $seatsTotal * 100 : 0;

        $this->render('dashboard', 'Dashboard', compact(
            'today', 'summary', 'showtimes', 'revenue', 'topFilms',
            'recentBookings', 'seatsSold', 'seatsTotal', 'occupancy'
        ));
    }

    public function manage(): void
    {
        $this->render('manage', 'Kelola Bioskop');
    }

    public function bookings(): void
    {
        $admin = new Admin();

        $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $status = $_GET['status'] ?? '';
        $status = in_array($status, ['paid', 'cancelled'], true) ? $status : '';

        $totalRows = $admin->countBookings($search, $status);
        $totalPages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $page = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $page = min($page, $totalPages);

        $bookings = $admin->findBookings($search, $status, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $summary = $admin->bookingSummary();

        $flash = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);

        $this->render('bookings', 'Pemesanan', compact(
            'search', 'status', 'bookings', 'summary', 'totalRows', 'totalPages', 'page', 'flash'
        ));
    }

    public function cancelBooking(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method not allowed');
        }
        if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Token CSRF tidak valid.');
        }

        $bookingId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $result = is_int($bookingId) && $bookingId > 0
            ? (new Admin())->cancelBooking($bookingId)
            : 'not_found';

        $messages = [
            'ok' => ['success', 'Pemesanan dibatalkan dan kursi dibuka kembali.'],
            'already_cancelled' => ['error', 'Pemesanan ini sudah dibatalkan.'],
            'already_started' => ['error', 'Tidak bisa dibatalkan: film sudah mulai tayang.'],
            'not_found' => ['error', 'Pemesanan tidak ditemukan.'],
        ];
        $_SESSION['admin_flash'] = $messages[$result];

        $back = is_string($_POST['back'] ?? null) && str_starts_with($_POST['back'], 'index.php?page=admin/bookings')
            ? $_POST['back']
            : 'index.php?page=admin/bookings';
        header('Location: ' . $back);
        exit;
    }

    private function render(string $view, string $pageTitle, array $data = []): void
    {
        $activePage = $view;
        $contentView = BASE_PATH . '/app/Views/admin/' . $view . '.php';
        $adminName = (new Admin())->findName((int) $_SESSION['user']['id']);

        extract($data, EXTR_SKIP);
        require BASE_PATH . '/app/Views/layouts/admin.php';
    }
}
