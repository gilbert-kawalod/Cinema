<?php
if (PHP_SAPI !== 'cli') {
    exit("Jalankan lewat terminal: php seed_demo_bookings.php\n");
}

$pdo = new PDO('mysql:host=127.0.0.1;dbname=cinema;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

if ((int) $pdo->query('SELECT COUNT(*) FROM pemesanan')->fetchColumn() > 5) {
    exit("Data pemesanan sudah ada; dihentikan agar tidak ganda.\n");
}

mt_srand(2026);
$now = strtotime((string) $pdo->query('SELECT NOW()')->fetchColumn());
$today = date('Y-m-d', $now);

$pdo->beginTransaction();
try {
    $names = ['Aditya Pratama', 'Siti Rahmawati', 'Rizky Ramadhan', 'Dewi Lestari', 'Fajar Nugroho',
              'Putri Anggraini', 'Bagas Wicaksono', 'Nadia Safitri', 'Yoga Permana', 'Maya Kusuma'];
    $stmt = $pdo->prepare('INSERT IGNORE INTO users (nama, email, password, no_hp) VALUES (?, ?, ?, ?)');
    $hash = password_hash('demo123', PASSWORD_BCRYPT);
    foreach ($names as $name) {
        $stmt->execute([$name, strtolower(str_replace(' ', '.', $name)) . '@example.com', $hash, '0812' . mt_rand(10000000, 99999999)]);
    }
    $userIds = $pdo->query('SELECT id FROM users')->fetchAll(PDO::FETCH_COLUMN);

    $filmIds = $pdo->query("SELECT id FROM films WHERE status = 'now_showing' ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);
    $rooms = $pdo->query('SELECT id FROM ruangan ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    if (!$filmIds || !$rooms) {
        throw new RuntimeException('Jalankan php seed.php dulu.');
    }
    $slots = ['12:00:00', '15:00:00', '18:30:00', '21:00:00'];
    $basePrice = [50000, 45000, 40000];
    $stmt = $pdo->prepare('INSERT IGNORE INTO jadwal_tayang (film_id, ruangan_id, tanggal, jam_mulai, harga) VALUES (?, ?, ?, ?, ?)');
    for ($day = -14; $day <= -1; $day++) {
        $date = date('Y-m-d', strtotime("$today $day day"));
        foreach ($rooms as $r => $roomId) {
            foreach ($slots as $s => $time) {
                $stmt->execute([$filmIds[(abs($day) + $r + $s) % count($filmIds)], $roomId, $date, $time, $basePrice[$r % 3] + ($s >= 2 ? 10000 : 0)]);
            }
        }
    }

    $showtimes = $pdo->query(
        'SELECT jt.id, jt.film_id, jt.tanggal, jt.jam_mulai, jt.harga, r.jumlah_baris, r.jumlah_kolom
         FROM jadwal_tayang jt JOIN ruangan r ON r.id = jt.ruangan_id ORDER BY jt.tanggal, jt.jam_mulai'
    )->fetchAll();
    $taken = [];
    foreach ($pdo->query('SELECT jadwal_id, kode_kursi FROM detail_pemesanan') as $row) {
        $taken[$row['jadwal_id']][$row['kode_kursi']] = true;
    }
    $popularity = [];
    foreach ($filmIds as $i => $id) {
        $popularity[$id] = [1.25, 0.95, 1.1, 0.7, 0.85][$i % 5];
    }
    $methods = ['qris', 'qris', 'qris', 'ewallet', 'ewallet', 'transfer', 'tunai'];
    $letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $usedCodes = [];

    $insertBooking = $pdo->prepare(
        'INSERT INTO pemesanan (user_id, jadwal_id, kode_booking, total_harga, status, metode_bayar, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $insertSeat = $pdo->prepare('INSERT INTO detail_pemesanan (pemesanan_id, jadwal_id, kode_kursi, harga) VALUES (?, ?, ?, ?)');

    foreach ($showtimes as $j) {
        $start = strtotime($j['tanggal'] . ' ' . $j['jam_mulai']);
        $from = max($start - 72 * 3600, $now - 14 * 86400);
        $to = min($start - 1800, $now);
        if ($to <= $from) {
            continue;
        }

        $capacity = (int) $j['jumlah_baris'] * (int) $j['jumlah_kolom'];
        $hour = (int) substr($j['jam_mulai'], 0, 2);
        $timeFactor = $hour >= 21 ? 0.85 : ($hour >= 18 ? 1.0 : ($hour >= 15 ? 0.6 : 0.4));
        $dayFactor = (int) date('N', $start) >= 6 ? 1.35 : 0.9;
        $fill = max(0.05, min(0.95, 0.55 * $timeFactor * $dayFactor * $popularity[$j['film_id']] + mt_rand(-10, 10) / 100));
        $goal = (int) round($capacity * $fill);
        $count = count($taken[$j['id']] ?? []);

        for ($try = 0; $count < $goal && $try < 30; $try++) {
            $size = [1, 2, 2, 2, 3, 4][mt_rand(0, 5)];
            $row = mt_rand(0, (int) $j['jumlah_baris'] - 1);
            $col = mt_rand(1, max(1, (int) $j['jumlah_kolom'] - $size + 1));
            $seats = [];
            for ($k = 0; $k < $size; $k++) {
                $code = chr(65 + $row) . ($col + $k);
                if (($col + $k) > (int) $j['jumlah_kolom'] || isset($taken[$j['id']][$code])) {
                    $seats = [];
                    break;
                }
                $seats[] = $code;
            }
            if (!$seats) {
                continue;
            }

            do {
                $code = 'CNM-';
                for ($i = 0; $i < 6; $i++) {
                    $code .= $letters[mt_rand(0, strlen($letters) - 1)];
                }
            } while (isset($usedCodes[$code]));
            $usedCodes[$code] = true;

            $cancelled = mt_rand(1, 100) <= 8;
            $insertBooking->execute([
                $userIds[array_rand($userIds)], $j['id'], $code, $j['harga'] * count($seats),
                $cancelled ? 'cancelled' : 'paid', $methods[array_rand($methods)],
                date('Y-m-d H:i:s', mt_rand($from, $to)),
            ]);
            if ($cancelled) {
                continue;
            }
            $bookingId = (int) $pdo->lastInsertId();
            foreach ($seats as $seat) {
                $insertSeat->execute([$bookingId, $j['id'], $seat, $j['harga']]);
                $taken[$j['id']][$seat] = true;
                $count++;
            }
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    exit('Gagal, perubahan dibatalkan: ' . $e->getMessage() . "\n");
}

echo "Data demo ditambahkan.\n";
foreach (['users', 'jadwal_tayang', 'pemesanan', 'detail_pemesanan'] as $table) {
    printf("  %-18s %d baris\n", $table, $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn());
}
echo "Pelanggan demo tambahan memakai password: demo123\n";
