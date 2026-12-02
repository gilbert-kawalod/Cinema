<?php
class AdminController
{
    private const PER_PAGE = 10;
    private const MAX_FILM_IMAGE_BYTES = 8388608;

    public function index(): void
    {
        $admin = new Admin();

        $summary = $admin->summary();
        $showtimes = $admin->todaysShowtimes();
        $revenue = $admin->revenueLast7Days();
        $topFilms = $admin->topFilms();
        $recentBookings = $admin->recentBookings();
        $today = $admin->today();

        $seatsSold = array_sum(array_column($showtimes, 'terjual'));
        $seatsTotal = array_sum(array_column($showtimes, 'kapasitas'));
        $occupancy = $seatsTotal > 0 ? $seatsSold / $seatsTotal * 100 : 0;

        $this->render('dashboard', 'Dashboard', compact(
            'today', 'summary', 'showtimes', 'revenue', 'topFilms',
            'recentBookings', 'seatsSold', 'seatsTotal', 'occupancy'
        ));
    }

    public function manage(): void
    {
        header('Location: index.php?page=admin/films');
        exit;
    }

    public function films(): void
    {
        $this->managementPage('films');
    }

    public function showtimes(): void
    {
        $this->managementPage('showtimes');
    }

    public function studios(): void
    {
        $this->managementPage('studios');
    }

    private function managementPage(string $section): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'POST') {
            $this->handleManagementPost($section);
        }
        if ($method !== 'GET') {
            header('Allow: GET, POST');
            http_response_code(405);
            exit('Metode request tidak valid.');
        }

        $admin = new Admin();
        $expiredShowtimesSoftDeleted = $admin->softDeleteExpiredShowtimes();
        $titles = [
            'films' => 'Film',
            'showtimes' => 'Jadwal Tayang',
            'studios' => 'Studio',
        ];
        $data = match ($section) {
            'films' => $this->filmManagementData($admin),
            'showtimes' => $this->showtimeManagementData($admin),
            'studios' => $this->studioManagementData($admin),
        };
        $data['expiredShowtimesSoftDeleted'] = $expiredShowtimesSoftDeleted;
        $flash = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);

        $data['flash'] = $flash;
        $this->render($section, $titles[$section], $data);
    }

    private function filmManagementData(Admin $admin): array
    {
        $filmEditId = $this->queryId('edit_film');
        $filmEdit = $filmEditId === null ? null : $admin->findManagementFilm($filmEditId);
        if ($filmEditId !== null && $filmEdit === null) {
            $this->redirectManagement('films', 'error', 'Film tidak ditemukan.');
        }

        return [
            'films' => $admin->managementFilms(),
            'filmEdit' => $filmEdit,
        ];
    }

    private function showtimeManagementData(Admin $admin): array
    {
        $dateFilter = $this->queryDate('tanggal');
        $today = $admin->today();
        $showtimeEditId = $this->queryId('edit_showtime');
        $showtimeEdit = $showtimeEditId === null ? null : $admin->findManagementShowtime($showtimeEditId);
        if ($showtimeEditId !== null && $showtimeEdit === null) {
            $this->redirectManagement('showtimes', 'error', 'Jadwal tidak ditemukan.');
        }

        return [
            'films' => $showtimeEdit === null ? $admin->nowShowingFilms() : $admin->managementFilms(),
            'rooms' => $admin->managementRooms(),
            'showtimes' => $admin->managementShowtimes($dateFilter),
            'showtimeEdit' => $showtimeEdit,
            'dateFilter' => $dateFilter,
            'dateDefault' => $showtimeEdit['tanggal'] ?? $dateFilter ?? $today,
            'today' => $today,
        ];
    }

    private function studioManagementData(Admin $admin): array
    {
        $roomEditId = $this->queryId('edit_room');
        $roomEdit = $roomEditId === null ? null : $admin->findManagementRoom($roomEditId);
        if ($roomEditId !== null && $roomEdit === null) {
            $this->redirectManagement('studios', 'error', 'Studio tidak ditemukan.');
        }

        return [
            'rooms' => $admin->managementRooms(),
            'roomEdit' => $roomEdit,
        ];
    }

    public function bookings(): void
    {
        $admin = new Admin();

        $search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
        $status = $_GET['status'] ?? '';
        $status = in_array($status, ['paid', 'cancelled'], true) ? $status : '';

        $totalRows = $admin->countBookings($search, $status);
        $totalPages = max(1, (int) ceil($totalRows / self::PER_PAGE));
        $page = filter_var($_GET['p'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $page = min($page, $totalPages);

        $bookings = $admin->findBookings($search, $status, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $summary = $admin->bookingSummary();

        $flash = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);

        $this->render('bookings', 'Pemesanan', compact(
            'search', 'status', 'bookings', 'summary', 'totalRows', 'totalPages', 'page', 'flash'
        ));
    }

    public function cancelBooking(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method not allowed');
        }
        if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Token CSRF tidak valid.');
        }

        $bookingId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $result = is_int($bookingId) && $bookingId > 0
            ? (new Admin())->cancelBooking($bookingId)
            : 'not_found';

        $messages = [
            'ok' => ['success', 'Pemesanan dibatalkan dan kursi dibuka kembali.'],
            'already_cancelled' => ['error', 'Pemesanan ini sudah dibatalkan.'],
            'already_started' => ['error', 'Tidak bisa dibatalkan: film sudah mulai tayang.'],
            'not_found' => ['error', 'Pemesanan tidak ditemukan.'],
        ];
        $_SESSION['admin_flash'] = $messages[$result];

        $back = is_string($_POST['back'] ?? null) && str_starts_with($_POST['back'], 'index.php?page=admin/bookings')
            ? $_POST['back']
            : 'index.php?page=admin/bookings';
        header('Location: ' . $back);
        exit;
    }

    private function handleManagementPost(string $section): void
    {
        if (!Auth::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Token CSRF tidak valid.');
        }
        $dateFilter = $section === 'showtimes' ? $this->queryDate('tanggal') : null;

        $action = $_POST['action'] ?? null;
        $actionsBySection = [
            'films' => ['save_film', 'delete_film'],
            'showtimes' => ['save_showtime', 'delete_showtime'],
            'studios' => ['save_room', 'delete_room'],
        ];
        if (!is_string($action) || !in_array($action, $actionsBySection[$section], true)) {
            http_response_code(400);
            exit('Aksi pengelolaan tidak valid.');
        }

        $admin = new Admin();
        try {
            $result = match ($action) {
                'save_film' => $this->saveManagementFilmFromPost($admin),
                'delete_film' => $admin->deleteManagementFilm($this->requiredPostId('id')),
                'save_showtime' => $admin->saveManagementShowtime([
                    'film_id' => $this->postInteger('film_id', 'Film', 1, PHP_INT_MAX),
                    'ruangan_id' => $this->postInteger('ruangan_id', 'Studio', 1, PHP_INT_MAX),
                    'tanggal' => $this->postDate('tanggal'),
                    'jam_mulai' => $this->postTime('jam_mulai'),
                    'harga' => $this->postPrice(),
                ], $this->postId('id')),
                'delete_showtime' => $admin->deleteManagementShowtime($this->requiredPostId('id')),
                'save_room' => $admin->saveManagementRoom([
                    'nama_ruangan' => $this->requiredText('nama_ruangan', 'Nama studio', 50),
                    'jumlah_baris' => $this->postInteger('jumlah_baris', 'Jumlah baris', 1, 26),
                    'jumlah_kolom' => $this->postInteger('jumlah_kolom', 'Jumlah kolom', 1, 255),
                ], $this->postId('id')),
                'delete_room' => $admin->deleteManagementRoom($this->requiredPostId('id')),
            };
        } catch (InvalidArgumentException $error) {
            $this->redirectManagement($section, 'error', $error->getMessage(), $dateFilter);
        }

        $messages = [
            'save_film' => [
                'ok' => ['success', 'Film berhasil disimpan.'],
                'not_found' => ['error', 'Film tidak ditemukan.'],
            ],
            'delete_film' => [
                'ok' => ['success', 'Film berhasil dihapus.'],
                'has_bookings' => ['error', 'Film tidak dihapus karena masih ada jadwal dengan pemesanan.'],
                'in_use' => ['error', 'Film tidak bisa dihapus karena masih digunakan data lain.'],
                'not_found' => ['error', 'Film tidak ditemukan.'],
            ],
            'save_showtime' => [
                'ok' => ['success', 'Jadwal tayang berhasil disimpan.'],
                'past' => ['error', 'Jadwal tidak bisa dibuat atau diubah ke waktu yang sudah lewat.'],
                'conflict' => ['error', 'Studio sudah memiliki jadwal pada tanggal dan jam tersebut.'],
                'film_not_showing' => ['error', 'Jadwal baru hanya bisa dibuat untuk film yang sedang tayang.'],
                'invalid_reference' => ['error', 'Film atau studio tidak ditemukan. Muat ulang halaman dan coba lagi.'],
                'has_bookings' => ['error', 'Jadwal yang sudah memiliki pemesanan tidak bisa diubah.'],
                'not_found' => ['error', 'Jadwal tidak ditemukan.'],
            ],
            'delete_showtime' => [
                'ok' => ['success', 'Jadwal tayang dinonaktifkan; riwayatnya tetap tersimpan.'],
                'in_use' => ['error', 'Jadwal tidak bisa dinonaktifkan karena masih memiliki pemesanan.'],
                'not_found' => ['error', 'Jadwal tidak ditemukan.'],
            ],
            'save_room' => [
                'ok' => ['success', 'Studio berhasil disimpan.'],
                'has_showtimes' => ['error', 'Ukuran kursi studio tidak bisa diubah selama masih dipakai jadwal aktif atau riwayat pemesanan.'],
                'not_found' => ['error', 'Studio tidak ditemukan.'],
            ],
            'delete_room' => [
                'ok' => ['success', 'Studio berhasil dihapus.'],
                'in_use' => ['error', 'Studio tidak bisa dihapus karena masih dipakai jadwal aktif atau riwayat pemesanan.'],
                'not_found' => ['error', 'Studio tidak ditemukan.'],
            ],
        ];

        $message = $messages[$action][$result] ?? null;
        if ($message === null) {
            throw new LogicException('Hasil pengelolaan bioskop tidak dikenali.');
        }

        $this->redirectManagement($section, $message[0], $message[1], $dateFilter);
    }

    private function saveManagementFilmFromPost(Admin $admin): string
    {
        $filmId = $this->postId('id');
        $existingFilm = $filmId === null ? null : $admin->findManagementFilm($filmId);
        if ($filmId !== null && $existingFilm === null) {
            return 'not_found';
        }

        $film = [
            'judul' => $this->requiredText('judul', 'Judul', 150),
            'sinopsis' => $this->postText('sinopsis', 'Sinopsis', 5000),
            'genre' => $this->postText('genre', 'Genre', 100),
            'durasi' => $this->postInteger('durasi', 'Durasi', 1, 4294967295, true),
            'rating_usia' => $this->postText('rating_usia', 'Rating usia', 10),
            'trailer_url' => $this->postUrl('trailer_url', 'URL trailer'),
            'status' => $this->postChoice('status', 'Status', ['now_showing', 'coming_soon']),
        ];

        $uploadedFiles = [];
        try {
            $poster = $this->storeFilmImage('poster', $filmId === null, $uploadedFiles);
            $banner = $this->storeFilmImage('banner', false, $uploadedFiles);
            $film['poster'] = $poster ?? $existingFilm['poster'];
            $film['banner'] = $banner ?? ($existingFilm['banner'] ?? null);

            $result = $admin->saveManagementFilm($film, $filmId);
            if ($result !== 'ok' && !$this->cleanupFilmUploads($uploadedFiles)) {
                throw new RuntimeException('Gagal membersihkan file gambar yang belum tersimpan.');
            }

            return $result;
        } catch (Throwable $error) {
            if (!$this->cleanupFilmUploads($uploadedFiles)) {
                throw new RuntimeException('Gagal menyimpan film dan membersihkan file upload sementara.', 0, $error);
            }
            throw $error;
        }
    }

    private function storeFilmImage(string $field, bool $required, array &$storedFiles): ?string
    {
        $file = $_FILES[$field] ?? null;
        if ($file === null) {
            if ($required) {
                throw new InvalidArgumentException('Poster wajib diunggah.');
            }
            return null;
        }
        if (!is_array($file) || !is_int($file['error'] ?? null)) {
            throw new InvalidArgumentException('File gambar tidak valid.');
        }

        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                throw new InvalidArgumentException('Poster wajib diunggah.');
            }
            return null;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $message = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar melebihi batas upload server.',
                UPLOAD_ERR_PARTIAL => 'Upload gambar tidak selesai. Silakan coba lagi.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan file upload.',
                UPLOAD_ERR_EXTENSION => 'Upload gambar dihentikan oleh konfigurasi server.',
                default => 'Upload gambar gagal.',
            };
            throw new InvalidArgumentException($message);
        }

        $temporaryPath = $file['tmp_name'] ?? null;
        if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('File gambar upload tidak valid.');
        }

        $size = filesize($temporaryPath);
        if (!is_int($size) || $size < 1 || $size > self::MAX_FILM_IMAGE_BYTES) {
            throw new InvalidArgumentException('Ukuran gambar harus maksimal 8 MB.');
        }

        $extensions = [
            'image/jpeg' => ['extension' => 'jpg', 'type' => IMAGETYPE_JPEG],
            'image/png' => ['extension' => 'png', 'type' => IMAGETYPE_PNG],
            'image/webp' => ['extension' => 'webp', 'type' => IMAGETYPE_WEBP],
        ];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
        $image = @getimagesize($temporaryPath);
        if (
            !is_string($mime)
            || !isset($extensions[$mime])
            || $image === false
            || $image[2] !== $extensions[$mime]['type']
        ) {
            throw new InvalidArgumentException('Format gambar harus JPG, PNG, atau WebP.');
        }

        $directory = BASE_PATH . '/uploads/films';
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Folder upload film tidak tersedia atau tidak dapat ditulis.');
        }

        do {
            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime]['extension'];
            $destination = $directory . DIRECTORY_SEPARATOR . $filename;
        } while (file_exists($destination));

        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException('Gagal menyimpan file gambar yang diunggah.');
        }

        $storedFiles[] = $destination;

        return 'uploads/films/' . $filename;
    }

    private function cleanupFilmUploads(array $storedFiles): bool
    {
        $success = true;
        foreach ($storedFiles as $path) {
            if (is_file($path) && !unlink($path)) {
                $success = false;
            }
        }

        return $success;
    }

    private function queryId(string $key): ?int
    {
        if (!array_key_exists($key, $_GET)) {
            return null;
        }

        $id = filter_var($_GET[$key], FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            http_response_code(400);
            exit('ID tidak valid.');
        }

        return $id;
    }

    private function queryDate(string $key): ?string
    {
        $value = $_GET[$key] ?? '';
        if ($value === '') {
            return null;
        }
        if (!is_string($value)) {
            http_response_code(400);
            exit('Tanggal tidak valid.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            http_response_code(400);
            exit('Tanggal tidak valid.');
        }

        return $value;
    }

    private function postId(string $key): ?int
    {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('ID tidak valid.');
        }
        if ($value === '') {
            return null;
        }

        $id = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            throw new InvalidArgumentException('ID tidak valid.');
        }

        return $id;
    }

    private function requiredPostId(string $key): int
    {
        $id = $this->postId($key);
        if ($id === null) {
            throw new InvalidArgumentException('ID tidak valid.');
        }

        return $id;
    }

    private function postText(string $key, string $label, int $maxLength): ?string
    {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException($label . ' tidak valid.');
        }

        $value = trim($value);
        if (mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException($label . ' terlalu panjang.');
        }

        return $value === '' ? null : $value;
    }

    private function requiredText(string $key, string $label, int $maxLength): string
    {
        $value = $this->postText($key, $label, $maxLength);
        if ($value === null) {
            throw new InvalidArgumentException($label . ' wajib diisi.');
        }

        return $value;
    }

    private function postInteger(
        string $key,
        string $label,
        int $minimum,
        int $maximum,
        bool $nullable = false
    ): ?int {
        $value = $_POST[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException($label . ' tidak valid.');
        }
        if ($value === '' && $nullable) {
            return null;
        }

        $number = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($number) || $number < $minimum || $number > $maximum) {
            throw new InvalidArgumentException($label . ' tidak valid.');
        }

        return $number;
    }

    private function postChoice(string $key, string $label, array $choices): string
    {
        $value = $_POST[$key] ?? null;
        if (!is_string($value) || !in_array($value, $choices, true)) {
            throw new InvalidArgumentException($label . ' tidak valid.');
        }

        return $value;
    }

    private function postUrl(string $key, string $label): ?string
    {
        $value = $this->postText($key, $label, 500);
        if ($value === null) {
            return null;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        if (
            filter_var($value, FILTER_VALIDATE_URL) === false
            || !in_array($scheme, ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException($label . ' harus berupa URL http atau https.');
        }

        return $value;
    }

    private function postDate(string $key): string
    {
        $value = $_POST[$key] ?? null;
        if (!is_string($value)) {
            throw new InvalidArgumentException('Tanggal tidak valid.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException('Tanggal tidak valid.');
        }

        return $value;
    }

    private function postTime(string $key): string
    {
        $value = $_POST[$key] ?? null;
        if (!is_string($value) || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/D', $value) !== 1) {
            throw new InvalidArgumentException('Jam mulai tidak valid.');
        }

        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    private function postPrice(): string
    {
        $value = $_POST['harga'] ?? null;
        if (!is_string($value) || preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D', $value) !== 1) {
            throw new InvalidArgumentException('Harga harus berupa angka maksimal dua desimal.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        $fraction = str_pad($fraction, 2, '0');
        if ($whole === '0' && $fraction === '00') {
            throw new InvalidArgumentException('Harga harus lebih dari nol.');
        }

        return $whole . '.' . $fraction;
    }

    private function redirectManagement(
        string $section,
        string $level,
        string $message,
        ?string $dateFilter = null
    ): void
    {
        $_SESSION['admin_flash'] = [$level, $message];
        $location = 'index.php?page=admin/' . $section;
        if ($section === 'showtimes' && $dateFilter !== null) {
            $location .= '&tanggal=' . rawurlencode($dateFilter);
        }
        header('Location: ' . $location);
        exit;
    }

    private function render(string $view, string $pageTitle, array $data = []): void
    {
        $activePage = $view;
        $contentView = BASE_PATH . '/app/Views/admin/' . $view . '.php';
        $adminName = (new Admin())->findName((int) $_SESSION['user']['id']);

        extract($data, EXTR_SKIP);
        require BASE_PATH . '/app/Views/layouts/admin.php';
    }
}
