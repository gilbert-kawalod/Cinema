<?php

class AdminController {
    public function index(): void{
        require BASE_PATH . '/app/Views/admin/dashboard.php';
    }
}