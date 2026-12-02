<?php

class BookingController
{
    private const PAYMENT_METHODS = [
        'transfer' => 'Transfer bank',
        'qris' => 'QRIS',
        'ewallet' => 'E-wallet',
        'tunai' => 'Tunai',
    ];

    public function index(): void
    {
        $filmId = filter_var($_GET['film_id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($filmId) || $filmId < 1) {
            http_response_code(400);
            exit('Film tidak valid.');
        }

        $bookingStep = $_GET['step'] ?? 'schedule';
        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($bookingStep, ['schedule', 'seats', 'payment'], true)) {
            http_response_code(400);
            exit('Tahap pemesanan tidak valid.');
        }
        if (!in_array($requestMethod, ['GET', 'POST'], true)) {
            http_response_code(405);
            exit('Metode request tidak valid.');
        }
        if ($requestMethod === 'POST' && $bookingStep !== 'payment') {
            http_response_code(405);
            exit('Metode request tidak valid.');
        }
        if ($requestMethod === 'POST' && !Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Sesi tidak valid. Muat ulang halaman pembayaran.');
        }

        $filmModel = new Film();
        $film = $filmModel->findForBooking($filmId);
        if ($film === null) {
            http_response_code(404);
            exit('Film tidak ditemukan.');
        }

        $selectedShowtimeId = null;
        $selectedSeats = [];
        $showtimesByDate = [];
        $occupiedSeats = [];
        $showtime = null;
        $paymentMethod = null;
        $paymentMethods = self::PAYMENT_METHODS;
        $paymentError = null;
        $paymentUnavailable = false;
        $paymentScheduleUnavailable = false;
        $bookingResult = null;

        if ($bookingStep === 'seats' || $bookingStep === 'payment') {
            $requestData = $requestMethod === 'POST' ? $_POST : $_GET;
            $selectedShowtimeId = filter_var($requestData['showtime_id'] ?? null, FILTER_VALIDATE_INT);
            if (!is_int($selectedShowtimeId) || $selectedShowtimeId < 1) {
                http_response_code(400);
                exit('Jadwal tidak valid.');
            }

            $bookingModel = new Booking();
            $showtime = $bookingModel->findShowtimeForFilm($filmId, $selectedShowtimeId);
            if ($showtime === null) {
                http_response_code(404);
                exit('Jadwal tidak ditemukan.');
            }

            $selectedSeats = $this->parseSeatSelection(
                $requestData['seats'] ?? null,
                $showtime,
                $bookingStep === 'payment'
            );
            if ($selectedSeats === null) {
                http_response_code(400);
                exit('Pilihan kursi tidak valid.');
            }

            $occupiedSeats = $bookingModel->findOccupiedSeats($selectedShowtimeId);
            $occupiedSeatLookup = array_fill_keys($occupiedSeats, true);
            $seatConflict = array_filter(
                $selectedSeats,
                static fn (string $seatCode): bool => isset($occupiedSeatLookup[$seatCode])
            );
            if ($bookingStep === 'seats') {
                $selectedSeats = array_values(array_diff($selectedSeats, $occupiedSeats));
            } else {
                $paymentUnavailable = $seatConflict !== [];
                if ($paymentUnavailable) {
                    $paymentError = 'Salah satu kursi sudah terisi. Kembali dan pilih kursi lain.';
                    http_response_code(409);
                }

                if ($requestMethod === 'POST' && !$paymentUnavailable) {
                    $requestedMethod = $_POST['payment_method'] ?? null;
                    if (!is_string($requestedMethod) || !array_key_exists($requestedMethod, $paymentMethods)) {
                        $paymentError = 'Pilih metode pembayaran yang tersedia.';
                        http_response_code(400);
                    } else {
                        $paymentMethod = $requestedMethod;
                    }

                    if (!$paymentUnavailable && $paymentError === null) {
                        try {
                            $bookingResult = $bookingModel->createPaidBooking(
                                (int) $_SESSION['user']['id'],
                                $filmId,
                                $selectedShowtimeId,
                                $selectedSeats,
                                $paymentMethod
                            );
                            $bookingStep = 'complete';
                        } catch (BookingSeatConflictException $error) {
                            $paymentUnavailable = true;
                            $paymentError = 'Salah satu kursi baru saja dipesan. Kembali dan pilih kursi lain.';
                            http_response_code(409);
                        } catch (BookingScheduleUnavailableException $error) {
                            $paymentUnavailable = true;
                            $paymentScheduleUnavailable = true;
                            $paymentError = 'Jadwal ini sudah tidak tersedia. Silakan pilih jadwal lain.';
                            http_response_code(409);
                        }
                    }
                }
            }
        } else {
            $showtimes = $filmModel->findShowtimes($filmId);
            foreach ($showtimes as $showtimeOption) {
                $showtimesByDate[$showtimeOption['tanggal']][] = $showtimeOption;
            }

            $requestedShowtimeId = filter_var($_GET['showtime_id'] ?? null, FILTER_VALIDATE_INT);
            if (is_int($requestedShowtimeId) && $requestedShowtimeId > 0) {
                foreach ($showtimes as $showtimeOption) {
                    if ((int) $showtimeOption['id'] === $requestedShowtimeId) {
                        $selectedShowtimeId = $requestedShowtimeId;
                        break;
                    }
                }
            }
        }

        $paymentTotal = $showtime === null ? 0 : (float) $showtime['harga'] * count($selectedSeats);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            require BASE_PATH . '/app/Views/user/booking-modal.php';
            return;
        }

        require BASE_PATH . '/app/Views/user/booking-page.php';
    }

    private function parseSeatSelection($requestedSeats, array $showtime, bool $required): ?array
    {
        if ($requestedSeats === null) {
            return $required ? null : [];
        }
        if (!is_array($requestedSeats) || $requestedSeats === []) {
            return null;
        }

        $rowCount = (int) $showtime['jumlah_baris'];
        $columnCount = (int) $showtime['jumlah_kolom'];
        if (count($requestedSeats) > $rowCount * $columnCount) {
            return null;
        }

        $selectedSeats = [];
        foreach ($requestedSeats as $seatCode) {
            if (
                !is_string($seatCode)
                || preg_match('/^([A-Z])([1-9][0-9]*)$/D', $seatCode, $parts) !== 1
            ) {
                return null;
            }

            $rowIndex = ord($parts[1]) - ord('A');
            $column = (int) $parts[2];
            if ($rowIndex >= $rowCount || $column > $columnCount || isset($selectedSeats[$seatCode])) {
                return null;
            }

            $selectedSeats[$seatCode] = $seatCode;
        }

        return array_values($selectedSeats);
    }

    public function history(): void
    {
        $bookings = (new Booking())->findHistoryForUser((int) $_SESSION['user']['id']);
        require BASE_PATH . '/app/Views/user/history.php';
    }
}
