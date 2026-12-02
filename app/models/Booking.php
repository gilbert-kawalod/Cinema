<?php

class BookingSeatConflictException extends RuntimeException
{
}

class BookingScheduleUnavailableException extends RuntimeException
{
}

class Booking
{
    public function createPaidBooking(
        int $userId,
        int $filmId,
        int $showtimeId,
        array $seatCodes,
        string $paymentMethod
    ): array {
        global $pdo;

        if ($userId < 1 || $filmId < 1 || $showtimeId < 1 || $seatCodes === []) {
            throw new InvalidArgumentException('Booking details are incomplete.');
        }
        if (!in_array($paymentMethod, ['transfer', 'qris', 'ewallet', 'tunai'], true)) {
            throw new InvalidArgumentException('Payment method is invalid.');
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT jt.id, jt.tanggal, jt.jam_mulai, jt.harga,
                        f.judul, r.nama_ruangan, r.jumlah_baris, r.jumlah_kolom
                 FROM jadwal_tayang jt
                 JOIN films f ON f.id = jt.film_id
                 JOIN ruangan r ON r.id = jt.ruangan_id
                 WHERE jt.id = ? AND jt.film_id = ?
                   AND jt.deleted_at IS NULL
                   AND (jt.tanggal > CURDATE() OR (jt.tanggal = CURDATE() AND jt.jam_mulai > CURTIME()))
                 FOR UPDATE'
            );
            $stmt->execute([$showtimeId, $filmId]);
            $showtime = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$showtime) {
                throw new BookingScheduleUnavailableException('Showtime is no longer available.');
            }

            $rowCount = (int) $showtime['jumlah_baris'];
            $columnCount = (int) $showtime['jumlah_kolom'];
            $uniqueSeats = [];
            foreach ($seatCodes as $seatCode) {
                if (
                    !is_string($seatCode)
                    || preg_match('/^([A-Z])([1-9][0-9]*)$/D', $seatCode, $parts) !== 1
                ) {
                    throw new InvalidArgumentException('Seat selection is invalid.');
                }

                $rowIndex = ord($parts[1]) - ord('A');
                $column = (int) $parts[2];
                if (
                    $rowIndex >= $rowCount
                    || $column > $columnCount
                    || isset($uniqueSeats[$seatCode])
                ) {
                    throw new InvalidArgumentException('Seat selection is invalid.');
                }
                $uniqueSeats[$seatCode] = true;
            }

            $occupiedStmt = $pdo->prepare(
                "SELECT dp.kode_kursi
                 FROM detail_pemesanan dp
                 JOIN pemesanan p ON p.id = dp.pemesanan_id
                 WHERE dp.jadwal_id = ? AND p.status = 'paid'
                 FOR UPDATE"
            );
            $occupiedStmt->execute([$showtimeId]);
            $occupiedSeats = array_column($occupiedStmt->fetchAll(PDO::FETCH_ASSOC), 'kode_kursi');
            if (array_intersect($seatCodes, $occupiedSeats) !== []) {
                throw new BookingSeatConflictException('One or more selected seats are already booked.');
            }

            [$wholePrice, $fractionalPrice] = array_pad(explode('.', (string) $showtime['harga'], 2), 2, '0');
            $priceInCents = ((int) $wholePrice * 100) + (int) str_pad(substr($fractionalPrice, 0, 2), 2, '0');
            $totalInCents = $priceInCents * count($seatCodes);
            $totalPrice = intdiv($totalInCents, 100) . '.' . str_pad((string) ($totalInCents % 100), 2, '0', STR_PAD_LEFT);
            $bookingCode = 'CNM-' . strtoupper(bin2hex(random_bytes(4)));

            $bookingStmt = $pdo->prepare(
                "INSERT INTO pemesanan (user_id, jadwal_id, kode_booking, total_harga, status, metode_bayar)
                 VALUES (?, ?, ?, ?, 'paid', ?)"
            );
            $bookingStmt->execute([$userId, $showtimeId, $bookingCode, $totalPrice, $paymentMethod]);
            $bookingId = (int) $pdo->lastInsertId();

            $seatStmt = $pdo->prepare(
                'INSERT INTO detail_pemesanan (pemesanan_id, jadwal_id, kode_kursi, harga)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($seatCodes as $seatCode) {
                $seatStmt->execute([$bookingId, $showtimeId, $seatCode, $showtime['harga']]);
            }

            $pdo->commit();

            return [
                'kode_booking' => $bookingCode,
                'total_harga' => $totalPrice,
                'metode_bayar' => $paymentMethod,
                'judul' => $showtime['judul'],
                'tanggal' => $showtime['tanggal'],
                'jam_mulai' => $showtime['jam_mulai'],
                'nama_ruangan' => $showtime['nama_ruangan'],
                'kursi' => implode(', ', $seatCodes),
                'jumlah_tiket' => count($seatCodes),
            ];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($error instanceof PDOException && (int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new BookingSeatConflictException('One or more selected seats are already booked.', 0, $error);
            }

            throw $error;
        }
    }

    public function findShowtimeForFilm(int $filmId, int $showtimeId): ?array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            'SELECT jt.id, jt.tanggal, jt.jam_mulai, jt.harga,
                    r.nama_ruangan, r.jumlah_baris, r.jumlah_kolom
             FROM jadwal_tayang jt
             JOIN ruangan r ON r.id = jt.ruangan_id
             WHERE jt.film_id = ? AND jt.id = ?
               AND jt.deleted_at IS NULL
               AND (jt.tanggal > CURDATE() OR (jt.tanggal = CURDATE() AND jt.jam_mulai > CURTIME()))'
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
            "SELECT p.kode_booking, p.total_harga, p.status, p.metode_bayar,
                   f.judul, jt.tanggal, jt.jam_mulai, r.nama_ruangan,
                    (
                        SELECT GROUP_CONCAT(dp.kode_kursi ORDER BY dp.kode_kursi SEPARATOR ', ')
                        FROM detail_pemesanan dp
                        WHERE dp.pemesanan_id = p.id
                    ) AS kursi
             FROM pemesanan p
             JOIN jadwal_tayang jt ON jt.id = p.jadwal_id
             JOIN films f ON f.id = jt.film_id
             JOIN ruangan r ON r.id = jt.ruangan_id
             WHERE p.user_id = ?
             ORDER BY p.created_at DESC"
        );
        $stmt->execute([$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
