<?php
class Admin
{
    public function today(): string
    {
        global $pdo;

        return (string) $pdo->query('SELECT CURDATE()')->fetchColumn();
    }

    public function findName(int $adminId): string
    {
        global $pdo;

        $stmt = $pdo->prepare("SELECT COALESCE(NULLIF(nama, ''), username) FROM admin WHERE id = ?");
        $stmt->execute([$adminId]);

        return (string) ($stmt->fetchColumn() ?: 'Admin');
    }

    public function summary(): array
    {
        global $pdo;

        $row = $pdo->query(
            "SELECT
                COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN total_harga END), 0) AS pendapatan_hari_ini,
                COALESCE(SUM(DATE(created_at) = CURDATE()), 0) AS pemesanan_hari_ini,
                COALESCE(SUM(CASE WHEN DATE_FORMAT(created_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
                                  THEN total_harga END), 0) AS pendapatan_bulan_ini
             FROM pemesanan
             WHERE status = 'paid'"
        )->fetch(PDO::FETCH_ASSOC);

        $row['tiket_hari_ini'] = $pdo->query(
            "SELECT COUNT(*)
             FROM detail_pemesanan dp
             JOIN pemesanan p ON p.id = dp.pemesanan_id
             WHERE p.status = 'paid' AND DATE(p.created_at) = CURDATE()"
        )->fetchColumn();

        return array_map('floatval', $row);
    }

    public function revenueLast7Days(): array
    {
        global $pdo;

        $rows = $pdo->query(
            "SELECT DATE(created_at) AS hari, SUM(total_harga) AS total
             FROM pemesanan
             WHERE status = 'paid' AND created_at >= CURDATE() - INTERVAL 6 DAY
             GROUP BY DATE(created_at)"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $today = $this->today();
        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime($today . " -$i day"));
            $series[] = ['tanggal' => $date, 'total' => (float) ($rows[$date] ?? 0)];
        }

        return $series;
    }

    public function topFilms(int $limit = 5): array
    {
        global $pdo;

        return $pdo->query(
            "SELECT f.judul, f.genre, COUNT(dp.id) AS tiket
             FROM detail_pemesanan dp
             JOIN pemesanan p ON p.id = dp.pemesanan_id
             JOIN jadwal_tayang jt ON jt.id = p.jadwal_id
             JOIN films f ON f.id = jt.film_id
             WHERE p.status = 'paid' AND p.created_at >= CURDATE() - INTERVAL 29 DAY
             GROUP BY f.id, f.judul, f.genre
             ORDER BY tiket DESC
             LIMIT " . (int) $limit
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function todaysShowtimes(): array
    {
        global $pdo;

        return $pdo->query(
            "SELECT jt.jam_mulai, f.judul, r.nama_ruangan,
                    r.jumlah_baris * r.jumlah_kolom AS kapasitas,
                    (SELECT COUNT(*)
                     FROM detail_pemesanan dp
                     JOIN pemesanan p ON p.id = dp.pemesanan_id
                     WHERE dp.jadwal_id = jt.id AND p.status = 'paid') AS terjual,
                    CASE
                        WHEN NOW() < TIMESTAMP(jt.tanggal, jt.jam_mulai) THEN 'upcoming'
                        WHEN NOW() < TIMESTAMPADD(MINUTE, COALESCE(f.durasi, 120), TIMESTAMP(jt.tanggal, jt.jam_mulai)) THEN 'playing'
                        ELSE 'done'
                    END AS status_tayang
             FROM jadwal_tayang jt
             JOIN films f ON f.id = jt.film_id
             JOIN ruangan r ON r.id = jt.ruangan_id
             WHERE jt.tanggal = CURDATE()
             ORDER BY jt.jam_mulai, r.nama_ruangan"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recentBookings(int $limit = 6): array
    {
        return $this->findBookings('', '', $limit, 0);
    }

    public function bookingSummary(): array
    {
        global $pdo;

        $row = $pdo->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'paid'), 0) AS lunas,
                    COALESCE(SUM(status = 'cancelled'), 0) AS batal,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN total_harga END), 0) AS pendapatan
             FROM pemesanan"
        )->fetch(PDO::FETCH_ASSOC);

        return array_map('floatval', $row);
    }

    private function bookingFilter(string $search, string $status): array
    {
        $where = ['1 = 1'];
        $params = [];

        if ($search !== '') {
            $like = '%' . addcslashes($search, '\\%_') . '%';
            $where[] = '(p.kode_booking LIKE ? OR u.nama LIKE ? OR u.email LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($status !== '') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }

        return [implode(' AND ', $where), $params];
    }

    public function countBookings(string $search, string $status): int
    {
        global $pdo;

        [$where, $params] = $this->bookingFilter($search, $status);
        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM pemesanan p
             JOIN users u ON u.id = p.user_id
             WHERE $where"
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function findBookings(string $search, string $status, int $limit, int $offset): array
    {
        global $pdo;

        [$where, $params] = $this->bookingFilter($search, $status);
        $stmt = $pdo->prepare(
            "SELECT p.id, p.kode_booking, p.total_harga, p.status, p.metode_bayar, p.created_at,
                    u.nama AS nama_user, u.email,
                    f.judul, jt.tanggal, jt.jam_mulai, r.nama_ruangan,
                    (SELECT GROUP_CONCAT(dp.kode_kursi ORDER BY LENGTH(dp.kode_kursi), dp.kode_kursi SEPARATOR ', ')
                     FROM detail_pemesanan dp WHERE dp.pemesanan_id = p.id) AS kursi,
                    (jt.tanggal > CURDATE() OR (jt.tanggal = CURDATE() AND jt.jam_mulai > CURTIME())) AS belum_tayang
             FROM pemesanan p
             JOIN users u ON u.id = p.user_id
             JOIN jadwal_tayang jt ON jt.id = p.jadwal_id
             JOIN films f ON f.id = jt.film_id
             JOIN ruangan r ON r.id = jt.ruangan_id
             WHERE $where
             ORDER BY p.created_at DESC, p.id DESC
             LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cancelBooking(int $bookingId): string
    {
        global $pdo;

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "SELECT p.status,
                        (jt.tanggal > CURDATE() OR (jt.tanggal = CURDATE() AND jt.jam_mulai > CURTIME())) AS belum_tayang
                 FROM pemesanan p
                 JOIN jadwal_tayang jt ON jt.id = p.jadwal_id
                 WHERE p.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            $result = 'ok';
            if (!$booking) {
                $result = 'not_found';
            } elseif ($booking['status'] === 'cancelled') {
                $result = 'already_cancelled';
            } elseif (!(int) $booking['belum_tayang']) {
                $result = 'already_started';
            }

            if ($result !== 'ok') {
                $pdo->rollBack();
                return $result;
            }

            $pdo->prepare("UPDATE pemesanan SET status = 'cancelled' WHERE id = ?")->execute([$bookingId]);
            $pdo->prepare('DELETE FROM detail_pemesanan WHERE pemesanan_id = ?')->execute([$bookingId]);
            $pdo->commit();

            return 'ok';
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
    }
}
