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
             WHERE jt.deleted_at IS NULL AND jt.tanggal = CURDATE()
             ORDER BY jt.jam_mulai, r.nama_ruangan"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function managementFilms(): array
    {
        global $pdo;

        return $pdo->query(
            'SELECT f.*,
                    (SELECT COUNT(*) FROM jadwal_tayang jt WHERE jt.film_id = f.id AND jt.deleted_at IS NULL) AS jadwal_count
             FROM films f
             ORDER BY f.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function nowShowingFilms(): array
    {
        global $pdo;

        return $pdo->query(
            "SELECT id, judul
             FROM films
             WHERE status = 'now_showing'
             ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findManagementFilm(int $filmId): ?array
    {
        global $pdo;

        $stmt = $pdo->prepare('SELECT * FROM films WHERE id = ?');
        $stmt->execute([$filmId]);
        $film = $stmt->fetch(PDO::FETCH_ASSOC);

        return $film ?: null;
    }

    public function saveManagementFilm(array $film, ?int $filmId): string
    {
        global $pdo;

        $values = [
            $film['judul'],
            $film['sinopsis'],
            $film['genre'],
            $film['durasi'],
            $film['rating_usia'],
            $film['poster'],
            $film['banner'],
            $film['trailer_url'],
            $film['status'],
        ];

        if ($filmId === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO films (judul, sinopsis, genre, durasi, rating_usia, poster, banner, trailer_url, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute($values);

            return 'ok';
        }

        $pdo->beginTransaction();
        try {
            $exists = $pdo->prepare('SELECT id FROM films WHERE id = ? FOR UPDATE');
            $exists->execute([$filmId]);
            if ($exists->fetchColumn() === false) {
                $pdo->rollBack();
                return 'not_found';
            }

            $values[] = $filmId;
            $stmt = $pdo->prepare(
                'UPDATE films
                 SET judul = ?, sinopsis = ?, genre = ?, durasi = ?, rating_usia = ?,
                     poster = ?, banner = ?, trailer_url = ?, status = ?
                 WHERE id = ?'
            );
            $stmt->execute($values);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return 'ok';
    }

    public function deleteManagementFilm(int $filmId): string
    {
        global $pdo;

        $pdo->beginTransaction();
        try {
            $film = $pdo->prepare('SELECT id FROM films WHERE id = ? FOR UPDATE');
            $film->execute([$filmId]);
            if ($film->fetchColumn() === false) {
                $pdo->rollBack();
                return 'not_found';
            }

            $showtimes = $pdo->prepare('SELECT id FROM jadwal_tayang WHERE film_id = ? FOR UPDATE');
            $showtimes->execute([$filmId]);
            $showtimes->fetchAll(PDO::FETCH_COLUMN);

            $bookings = $pdo->prepare(
                'SELECT EXISTS (
                    SELECT 1 FROM pemesanan p
                    JOIN jadwal_tayang jt ON jt.id = p.jadwal_id
                    WHERE jt.film_id = ?
                 ) OR EXISTS (
                    SELECT 1 FROM detail_pemesanan dp
                    JOIN jadwal_tayang jt ON jt.id = dp.jadwal_id
                    WHERE jt.film_id = ?
                 )'
            );
            $bookings->execute([$filmId, $filmId]);
            if ((bool) $bookings->fetchColumn()) {
                $pdo->rollBack();
                return 'has_bookings';
            }

            $pdo->prepare('DELETE FROM jadwal_tayang WHERE film_id = ?')->execute([$filmId]);
            $pdo->prepare('DELETE FROM films WHERE id = ?')->execute([$filmId]);
            $pdo->commit();
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($this->mysqlErrorCode($error) === 1451) {
                return 'in_use';
            }
            throw $error;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return 'ok';
    }

    public function softDeleteExpiredShowtimes(): int
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'UPDATE jadwal_tayang
             SET deleted_at = NOW()
             WHERE deleted_at IS NULL
               AND (tanggal < CURDATE() OR (tanggal = CURDATE() AND jam_mulai <= CURTIME()))'
        );
        $stmt->execute();

        return $stmt->rowCount();
    }

    public function managementRooms(): array
    {
        global $pdo;

        return $pdo->query(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM jadwal_tayang jt WHERE jt.ruangan_id = r.id AND jt.deleted_at IS NULL) AS jadwal_count,
                    (SELECT COUNT(*) FROM jadwal_tayang jt
                     WHERE jt.ruangan_id = r.id
                       AND (jt.deleted_at IS NULL
                            OR EXISTS (SELECT 1 FROM pemesanan p WHERE p.jadwal_id = jt.id)
                            OR EXISTS (SELECT 1 FROM detail_pemesanan dp WHERE dp.jadwal_id = jt.id)
                       )) AS protected_jadwal_count
             FROM ruangan r
             ORDER BY r.id DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findManagementRoom(int $roomId): ?array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM jadwal_tayang jt WHERE jt.ruangan_id = r.id AND jt.deleted_at IS NULL) AS jadwal_count,
                    (SELECT COUNT(*) FROM jadwal_tayang jt
                     WHERE jt.ruangan_id = r.id
                       AND (jt.deleted_at IS NULL
                            OR EXISTS (SELECT 1 FROM pemesanan p WHERE p.jadwal_id = jt.id)
                            OR EXISTS (SELECT 1 FROM detail_pemesanan dp WHERE dp.jadwal_id = jt.id)
                       )) AS protected_jadwal_count
             FROM ruangan r
             WHERE r.id = ?'
        );
        $stmt->execute([$roomId]);
        $room = $stmt->fetch(PDO::FETCH_ASSOC);

        return $room ?: null;
    }

    public function saveManagementRoom(array $room, ?int $roomId): string
    {
        global $pdo;

        if ($roomId === null) {
            $stmt = $pdo->prepare(
                'INSERT INTO ruangan (nama_ruangan, jumlah_baris, jumlah_kolom) VALUES (?, ?, ?)'
            );
            $stmt->execute([$room['nama_ruangan'], $room['jumlah_baris'], $room['jumlah_kolom']]);

            return 'ok';
        }

        $pdo->beginTransaction();
        try {
            $current = $pdo->prepare('SELECT jumlah_baris, jumlah_kolom FROM ruangan WHERE id = ? FOR UPDATE');
            $current->execute([$roomId]);
            $dimensions = $current->fetch(PDO::FETCH_ASSOC);
            if (!$dimensions) {
                $pdo->rollBack();
                return 'not_found';
            }

            if (
                (int) $dimensions['jumlah_baris'] !== $room['jumlah_baris']
                || (int) $dimensions['jumlah_kolom'] !== $room['jumlah_kolom']
            ) {
                $showtimes = $pdo->prepare(
                    'SELECT 1 FROM jadwal_tayang jt
                     WHERE jt.ruangan_id = ?
                       AND (jt.deleted_at IS NULL
                            OR EXISTS (SELECT 1 FROM pemesanan p WHERE p.jadwal_id = jt.id)
                            OR EXISTS (SELECT 1 FROM detail_pemesanan dp WHERE dp.jadwal_id = jt.id))
                     LIMIT 1'
                );
                $showtimes->execute([$roomId]);
                if ($showtimes->fetchColumn() !== false) {
                    $pdo->rollBack();
                    return 'has_showtimes';
                }
            }

            $stmt = $pdo->prepare(
                'UPDATE ruangan SET nama_ruangan = ?, jumlah_baris = ?, jumlah_kolom = ? WHERE id = ?'
            );
            $stmt->execute([$room['nama_ruangan'], $room['jumlah_baris'], $room['jumlah_kolom'], $roomId]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return 'ok';
    }

    public function deleteManagementRoom(int $roomId): string
    {
        global $pdo;

        $pdo->beginTransaction();
        try {
            $room = $pdo->prepare('SELECT id FROM ruangan WHERE id = ? FOR UPDATE');
            $room->execute([$roomId]);
            if ($room->fetchColumn() === false) {
                $pdo->rollBack();
                return 'not_found';
            }

            $protected = $pdo->prepare(
                'SELECT 1 FROM jadwal_tayang jt
                 WHERE jt.ruangan_id = ?
                   AND (jt.deleted_at IS NULL
                        OR EXISTS (SELECT 1 FROM pemesanan p WHERE p.jadwal_id = jt.id)
                        OR EXISTS (SELECT 1 FROM detail_pemesanan dp WHERE dp.jadwal_id = jt.id))
                 LIMIT 1'
            );
            $protected->execute([$roomId]);
            if ($protected->fetchColumn() !== false) {
                $pdo->rollBack();
                return 'in_use';
            }

            $pdo->prepare('DELETE FROM jadwal_tayang WHERE ruangan_id = ?')->execute([$roomId]);
            $pdo->prepare('DELETE FROM ruangan WHERE id = ?')->execute([$roomId]);
            $pdo->commit();
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($this->mysqlErrorCode($error) === 1451) {
                return 'in_use';
            }
            throw $error;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return 'ok';
    }

    public function managementShowtimes(?string $date = null): array
    {
        global $pdo;

        $dateCondition = $date === null ? '' : 'AND jt.tanggal = ?';
        $stmt = $pdo->prepare(
            'SELECT jt.id, jt.film_id, jt.ruangan_id, jt.tanggal, jt.jam_mulai, jt.harga,
                    f.judul, r.nama_ruangan,
                    (SELECT COUNT(*) FROM pemesanan p WHERE p.jadwal_id = jt.id) AS booking_count
             FROM jadwal_tayang jt
             JOIN films f ON f.id = jt.film_id
             JOIN ruangan r ON r.id = jt.ruangan_id
             WHERE jt.deleted_at IS NULL
               AND (jt.tanggal > CURDATE() OR (jt.tanggal = CURDATE() AND jt.jam_mulai > CURTIME()))
             ' . $dateCondition . '
             ORDER BY jt.tanggal, jt.jam_mulai, jt.id'
        );
        $stmt->execute($date === null ? [] : [$date]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findManagementShowtime(int $showtimeId): ?array
    {
        global $pdo;

        $stmt = $pdo->prepare('SELECT * FROM jadwal_tayang WHERE id = ? AND deleted_at IS NULL');
        $stmt->execute([$showtimeId]);
        $showtime = $stmt->fetch(PDO::FETCH_ASSOC);

        return $showtime ?: null;
    }

    public function saveManagementShowtime(array $showtime, ?int $showtimeId): string
    {
        global $pdo;

        if (!$this->isUpcomingShowtime($showtime['tanggal'], $showtime['jam_mulai'])) {
            return 'past';
        }

        if ($showtimeId === null) {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO jadwal_tayang (film_id, ruangan_id, tanggal, jam_mulai, harga)
                     SELECT f.id, ?, ?, ?, ?
                     FROM films f
                     WHERE f.id = ? AND f.status = 'now_showing'"
                );
                $stmt->execute([
                    $showtime['ruangan_id'],
                    $showtime['tanggal'],
                    $showtime['jam_mulai'],
                    $showtime['harga'],
                    $showtime['film_id'],
                ]);
                if ($stmt->rowCount() === 0) {
                    return 'film_not_showing';
                }
            } catch (PDOException $error) {
                $result = $this->showtimeWriteError($error);
                if ($result !== null) {
                    return $result;
                }
                throw $error;
            }

            return 'ok';
        }

        $pdo->beginTransaction();
        try {
            $exists = $pdo->prepare('SELECT id FROM jadwal_tayang WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
            $exists->execute([$showtimeId]);
            if ($exists->fetchColumn() === false) {
                $pdo->rollBack();
                return 'not_found';
            }

            $bookings = $pdo->prepare('SELECT 1 FROM pemesanan WHERE jadwal_id = ? LIMIT 1');
            $bookings->execute([$showtimeId]);
            if ($bookings->fetchColumn() !== false) {
                $pdo->rollBack();
                return 'has_bookings';
            }

            $stmt = $pdo->prepare(
                'UPDATE jadwal_tayang
                 SET film_id = ?, ruangan_id = ?, tanggal = ?, jam_mulai = ?, harga = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $showtime['film_id'],
                $showtime['ruangan_id'],
                $showtime['tanggal'],
                $showtime['jam_mulai'],
                $showtime['harga'],
                $showtimeId,
            ]);
            $pdo->commit();
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $result = $this->showtimeWriteError($error);
            if ($result !== null) {
                return $result;
            }
            throw $error;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return 'ok';
    }

    private function isUpcomingShowtime(string $date, string $time): bool
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT (? > CURDATE() OR (? = CURDATE() AND ? > CURTIME()))'
        );
        $stmt->execute([$date, $date, $time]);

        return (bool) $stmt->fetchColumn();
    }

    public function deleteManagementShowtime(int $showtimeId): string
    {
        global $pdo;

        $pdo->beginTransaction();
        try {
            $showtime = $pdo->prepare(
                'SELECT id FROM jadwal_tayang WHERE id = ? AND deleted_at IS NULL FOR UPDATE'
            );
            $showtime->execute([$showtimeId]);
            if ($showtime->fetchColumn() === false) {
                $pdo->rollBack();
                return 'not_found';
            }

            $dependencies = $pdo->prepare(
                'SELECT EXISTS (SELECT 1 FROM pemesanan WHERE jadwal_id = ?)
                      OR EXISTS (SELECT 1 FROM detail_pemesanan WHERE jadwal_id = ?)'
            );
            $dependencies->execute([$showtimeId, $showtimeId]);
            if ((bool) $dependencies->fetchColumn()) {
                $pdo->rollBack();
                return 'in_use';
            }

            $pdo->prepare('UPDATE jadwal_tayang SET deleted_at = NOW() WHERE id = ?')
                ->execute([$showtimeId]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }

        return 'ok';
    }

    private function showtimeWriteError(PDOException $error): ?string
    {
        return match ($this->mysqlErrorCode($error)) {
            1062 => 'conflict',
            1452 => 'invalid_reference',
            default => null,
        };
    }

    private function mysqlErrorCode(PDOException $error): int
    {
        return (int) ($error->errorInfo[1] ?? 0);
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
