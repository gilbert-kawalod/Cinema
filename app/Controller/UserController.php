<?php

class UserController{
    public function index(): void{
        $filmModel = new Film();
        $films = $filmModel->findByStatus('now_showing');
        $upcomingFilms = $filmModel->findByStatus('coming_soon');

        require BASE_PATH . '/app/Views/user/home.php';
    }
}