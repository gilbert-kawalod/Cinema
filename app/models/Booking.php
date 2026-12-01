<?php

class Booking
{
    public function findShowtimeForFilm(int $filmId, int $showtimeId): ?array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT jt.id, jt.tanggal, jt.jam_mulai, jt.harga,
                    r.nama_ruangan, r.jumlah_baris, r.jumlah_kolom
             FROM jadwal_tayang jt
             JOIN ruangan r ON r.id = jt.ruangan_id
             WHERE jt.film_id = ? AND jt.id = ? AND jt.tanggal >= CURDATE()'
        );
        $stmt->execute([$filmId, $showtimeId]);
        $showtime = $stmt->fetch(PDO::FETCH_ASSOC);

        return $showtime ?: null;
    }

    public function findOccupiedSeats(int $showtimeId): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "SELECT dp.kode_kursi
             FROM detail_pemesanan dp
             JOIN pemesanan p ON p.id = dp.pemesanan_id
             WHERE dp.jadwal_id = ? AND p.status = 'paid'"
        );
        $stmt->execute([$showtimeId]);

        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'kode_kursi');
    }

    public function findHistoryForUser(int $userId): array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "SELECT p.kode_booking, p.total_harga, p.status,
                    f.judul, jt.tanggal, jt.jam_mulai,
                    (
                        SELECT GROUP_CONCAT(dp.kode_kursi ORDER BY dp.kode_kursi SEPARATOR ', ')
                        FROM detail_pemesanan dp
                        WHERE dp.pemesanan_id = p.id
                    ) AS kursi
             FROM pemesanan p
             JOIN jadwal_tayang jt ON jt.id = p.jadwal_id
             JOIN films f ON f.id = jt.film_id
             WHERE p.user_id = ?
             ORDER BY p.created_at DESC"
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
