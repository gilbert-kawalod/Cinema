<?php
/**
 * seed.php — mengisi data awal database cinema.
 *
 * Cara pakai (setelah database.sql di-import):
 *     php seed.php
 *
 * PERINGATAN: semua tabel dikosongkan (TRUNCATE) sebelum diisi ulang.
 * Script ini hanya bisa dijalankan lewat terminal, bukan browser,
 * supaya tidak sengaja menghapus data atau membocorkan akun demo.
 */


// ---------- Konfigurasi database (sesuaikan) ----------
$dbHost = '127.0.0.1';
$dbName = 'cinema';
$dbUser = 'root';
$dbPass = '';

// ---------- Akun demo (ganti kalau perlu) ----------
$adminUsername = 'admin';
$adminPassword = 'admin123';
$demoEmail     = 'user@example.com';
$demoPassword  = 'user123';

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    exit("Gagal konek ke database: " . $e->getMessage() . "\n");
}

/** Kode booking acak, tanpa karakter yang mirip (O, I, 0, 1). */
function buatKodeBooking(): string
{
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $kode  = '';
    for ($i = 0; $i < 6; $i++) {
        $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
    }
    return 'CNM-' . $kode;
}

// ---------- Kosongkan tabel (TRUNCATE tidak bisa di dalam transaksi) ----------
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['detail_pemesanan', 'pemesanan', 'jadwal_tayang', 'ruangan', 'films', 'admin', 'users'] as $tabel) {
    $pdo->exec("TRUNCATE TABLE `$tabel`");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

try {
    $pdo->beginTransaction();

    // ---------- admin ----------
    $stmt = $pdo->prepare('INSERT INTO admin (username, password, nama) VALUES (?, ?, ?)');
    $stmt->execute([$adminUsername, password_hash($adminPassword, PASSWORD_BCRYPT), 'Administrator']);

    // ---------- users ----------
    $stmt = $pdo->prepare('INSERT INTO users (nama, email, password, no_hp) VALUES (?, ?, ?, ?)');
    $stmt->execute(['Demo User', $demoEmail, password_hash($demoPassword, PASSWORD_BCRYPT), '081234567890']);
    $demoUserId = (int) $pdo->lastInsertId();

    $stmt->execute(['Budi Santoso', 'budi@example.com', password_hash('budi123', PASSWORD_BCRYPT), '081298765432']);

    // ---------- ruangan ----------
    $ruangan = [
        ['Studio 1', 8, 10],
        ['Studio 2', 6, 8],
        ['Studio 3', 5, 6],
    ];
    $stmt = $pdo->prepare('INSERT INTO ruangan (nama_ruangan, jumlah_baris, jumlah_kolom) VALUES (?, ?, ?)');
    $ruanganIds = [];
    foreach ($ruangan as $r) {
        $stmt->execute($r);
        $ruanganIds[] = (int) $pdo->lastInsertId();
    }

    // ---------- films (judul fiktif; ganti file poster/banner sesuai punyamu) ----------
    // [judul, sinopsis, genre, durasi, rating_usia, poster, banner, trailer_url, status]
    $films = [
        ['Bayangan Terakhir',
         'Sekelompok mahasiswa menginap di rumah tua dan menemukan sesuatu yang seharusnya tidak dibangunkan.',
         'Horror', 98, '17+', 'bayangan-terakhir-poster.jpg', 'bayangan-terakhir-banner.jpg', null, 'now_showing'],
        ['Langit Senja',
         'Seorang pelukis kembali ke kampung halaman dan menghadapi masa lalu yang ia tinggalkan.',
         'Drama', 112, '13+', 'langit-senja-poster.jpg', null, null, 'now_showing'],
        ['Operasi Garuda',
         'Tim khusus harus menggagalkan sabotase di pelabuhan sebelum fajar.',
         'Action', 124, '13+', 'operasi-garuda-poster.jpg', 'operasi-garuda-banner.jpg',
         'https://www.youtube.com/watch?v=XXXXXXXXXXX', // ganti dengan link trailer asli
         'now_showing'],
        ['Petualangan Si Kancil',
         'Kancil dan kawan-kawannya berpetualang menyelamatkan hutan dari banjir.',
         'Animation', 90, 'SU', 'si-kancil-poster.jpg', 'si-kancil-banner.jpg', null, 'now_showing'],
        ['Cinta di Kota Tua',
         'Dua orang asing bertemu saat hujan di kawasan kota tua dan sulit berpisah.',
         'Romance', 105, 'SU', 'cinta-kota-tua-poster.jpg', null, null, 'now_showing'],
        ['Galaksi 2099',
         'Awak kapal antariksa terakhir mencari rumah baru bagi umat manusia.',
         'Sci-Fi', 135, '13+', 'galaksi-2099-poster.jpg', 'galaksi-2099-banner.jpg', null, 'coming_soon'],
    ];
    $stmt = $pdo->prepare(
        'INSERT INTO films (judul, sinopsis, genre, durasi, rating_usia, poster, banner, trailer_url, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $nowShowingIds = [];
    foreach ($films as $f) {
        $stmt->execute($f);
        if ($f[8] === 'now_showing') {
            $nowShowingIds[] = (int) $pdo->lastInsertId();
        }
    }

    // ---------- jadwal_tayang: 4 hari ke depan, tiap ruangan 4 sesi ----------
    $slots     = ['12:00:00', '15:00:00', '18:30:00', '21:00:00'];
    $hargaDasar = [50000, 45000, 40000]; // per ruangan; sesi malam +10.000
    $stmt = $pdo->prepare(
        'INSERT INTO jadwal_tayang (film_id, ruangan_id, tanggal, jam_mulai, harga) VALUES (?, ?, ?, ?, ?)'
    );
    $jadwal = []; // simpan [id, harga] untuk contoh pemesanan
    $jumlahFilm = count($nowShowingIds);

    for ($hari = 0; $hari < 4; $hari++) {
        $tanggal = date('Y-m-d', strtotime("+$hari day"));
        foreach ($ruanganIds as $r => $ruanganId) {
            foreach ($slots as $s => $jam) {
                $filmId = $nowShowingIds[($hari + $r + $s) % $jumlahFilm];
                $harga  = $hargaDasar[$r] + ($s >= 2 ? 10000 : 0);
                $stmt->execute([$filmId, $ruanganId, $tanggal, $jam, $harga]);
                $jadwal[] = ['id' => (int) $pdo->lastInsertId(), 'harga' => $harga];
            }
        }
    }

    // ---------- contoh pemesanan untuk Demo User (supaya halaman riwayat ada isinya) ----------
    $stmtPesan = $pdo->prepare(
        'INSERT INTO pemesanan (user_id, jadwal_id, kode_booking, total_harga, status, metode_bayar)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmtKursi = $pdo->prepare(
        'INSERT INTO detail_pemesanan (pemesanan_id, jadwal_id, kode_kursi, harga) VALUES (?, ?, ?, ?)'
    );

    // 1) Pesanan lunas, 2 kursi
    $j1 = $jadwal[0];
    $kursi = ['A1', 'A2'];
    $stmtPesan->execute([$demoUserId, $j1['id'], buatKodeBooking(), $j1['harga'] * count($kursi), 'paid', 'qris']);
    $pesananId = (int) $pdo->lastInsertId();
    foreach ($kursi as $k) {
        $stmtKursi->execute([$pesananId, $j1['id'], $k, $j1['harga']]);
    }

    // 2) Pesanan dibatalkan: tidak punya baris detail (kursinya sudah dilepas)
    $j2 = $jadwal[5];
    $stmtPesan->execute([$demoUserId, $j2['id'], buatKodeBooking(), $j2['harga'] * 2, 'cancelled', 'transfer']);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    exit("Seeding gagal, perubahan dibatalkan: " . $e->getMessage() . "\n");
}

// ---------- Ringkasan ----------
echo "Seeding selesai.\n\n";
foreach (['users', 'admin', 'films', 'ruangan', 'jadwal_tayang', 'pemesanan', 'detail_pemesanan'] as $tabel) {
    $n = $pdo->query("SELECT COUNT(*) FROM `$tabel`")->fetchColumn();
    printf("  %-18s %d baris\n", $tabel, $n);
}
echo "\nAkun demo:\n";
echo "  Admin : $adminUsername / $adminPassword\n";
echo "  User  : $demoEmail / $demoPassword\n";
echo "\nGanti password demo ini sebelum aplikasi dipublikasikan.\n";
