<?php
$pdo = new PDO(
    'mysql:host=localhost;dbname=cinema;charset=utf8mb4',
    'root',   // username MySQL (default XAMPP = root)
    ''
);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);