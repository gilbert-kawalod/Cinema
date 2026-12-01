<?php

class Film
{
    public function findByStatus(string $status): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT judul, genre, durasi, poster, banner
             FROM films
             WHERE status = ?
             ORDER BY id DESC'
        );
        $stmt->execute([$status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
