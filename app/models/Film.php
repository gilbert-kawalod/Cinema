<?php

class Film
{
    public function findForBooking(int $filmId): ?array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT id, judul, sinopsis, genre, durasi, rating_usia, poster
             FROM films
             WHERE id = ?'
        );
        $stmt->execute([$filmId]);
        $film = $stmt->fetch(PDO::FETCH_ASSOC);

        return $film ?: null;
    }

    public function findShowtimes(int $filmId): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT jt.id, jt.tanggal, jt.jam_mulai, jt.harga, r.nama_ruangan
             FROM jadwal_tayang jt
             JOIN ruangan r ON r.id = jt.ruangan_id
             WHERE jt.film_id = ?
               AND jt.deleted_at IS NULL
               AND (jt.tanggal > CURDATE() OR (jt.tanggal = CURDATE() AND jt.jam_mulai > CURTIME()))
             ORDER BY jt.tanggal, jt.jam_mulai, r.nama_ruangan'
        );
        $stmt->execute([$filmId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByStatus(string $status): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT id, judul, genre, durasi, poster, banner
             FROM films
             WHERE status = ?
             ORDER BY id DESC'
        );
        $stmt->execute([$status]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
