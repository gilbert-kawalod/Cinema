<?php

class AdminController
{
    public function index(): void
    {
        $this->render('dashboard', 'Dashboard');
    }

    public function manage(): void
    {
        $this->render('manage', 'Kelola Bioskop');
    }

    public function bookings(): void
    {
        $this->render('bookings', 'Pemesanan');
    }

    private function render(string $view, string $pageTitle): void
    {
        $activePage = $view;
        $contentView = BASE_PATH . '/app/Views/admin/' . $view . '.php';

        require BASE_PATH . '/app/Views/layouts/admin.php';
    }
}