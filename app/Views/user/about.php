<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= htmlspecialchars(APP_BASE_URL . '/', ENT_QUOTES, 'UTF-8') ?>">
    <title>About Us | Moviplex</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css?v=<?= filemtime(BASE_PATH . '/public/assets/css/navbar.css') ?>">
    <link rel="stylesheet" href="assets/css/about.css">
</head>
<body id="top">
    <?php require BASE_PATH . '/app/Views/layouts/navbar.php'; ?>
 
    <main class="about-page" id="about-us">
        <article class="about-article">
            <nav class="about-breadcrumb" aria-label="Breadcrumb">
                <a href="home">Home</a>
                <span aria-hidden="true">/</span>
                <span>About Us</span>
            </nav>
 
            <h1>Tentang Moviplex</h1>
            <p>Moviplex adalah layanan pemesanan tiket bioskop online. Pilih topik di bawah untuk mengetahui lebih lanjut:</p>
 
            <ul class="about-links">
                <li><a href="#apa-itu-moviplex">Apa itu Moviplex?</a></li>
                <li><a href="#cara-memesan">Bagaimana cara memesan tiket?</a></li>
                <li><a href="#hubungi-kami">Hubungi kami</a></li>
            </ul>
 
            <section class="about-block" id="apa-itu-moviplex">
                <h2>Apa itu Moviplex?</h2>
                <p>
                    Moviplex membantu kamu memesan tiket film tanpa antre di loket. Lihat film yang
                    sedang tayang dan yang akan datang, pilih jadwal, lalu tentukan kursi favoritmu.
                </p>
 
                <h3>Apakah saya perlu akun?</h3>
                <p>
                    Kamu bisa melihat daftar film tanpa akun. Untuk memesan tiket dan melihat riwayat
                    pemesanan, silakan <a href="register">daftar</a> atau
                    <a href="login">masuk</a> terlebih dahulu.
                </p>
 
                <a class="about-top" href="#top">Kembali ke atas</a>
            </section>
 
            <section class="about-block" id="cara-memesan">
                <h2>Bagaimana cara memesan tiket?</h2>
                <ol class="about-steps">
                    <li>Pilih film dari daftar <a href="home#now-showing">Sedang Tayang</a>.</li>
                    <li>Pilih tanggal dan jam tayang.</li>
                    <li>Pilih kursi pada denah studio.</li>
                    <li>Periksa ringkasan pesanan, lalu konfirmasi.</li>
                </ol>
 
                <h3>Di mana saya bisa melihat pesanan saya?</h3>
                <p>Semua pemesanan tersimpan di halaman riwayat pada akunmu, lengkap dengan kode booking.</p>
 
                <a class="about-top" href="#top">Kembali ke atas</a>
            </section>
        </article>
 
        <section class="about-help" id="hubungi-kami" aria-labelledby="help-title">
            <div class="about-help-inner">
                <h2 id="help-title">Butuh bantuan?</h2>
                <p>Tim kami siap membantu kamu.</p>
 
                <div class="about-help-grid">
                    <div class="about-help-card">
                        <h3>Hubungi kami</h3>
                        <dl>
                            <dt>Email</dt>
                            <dd><a href="mailto:support@moviplex.com">support@moviplex.com</a></dd>
                            <dt>Telepon</dt>
                            <dd><a href="tel:+620000000000">+62 000 0000 0000</a></dd>
                            <dt>Jam layanan</dt>
                            <dd>Setiap hari, 09.00 – 21.00 WIB</dd>
                        </dl>
                    </div>
                    <div class="about-help-card">
                        <h3>Berikan masukan</h3>
                        <p>Ada saran untuk Moviplex? Kirim lewat email dan beri tahu kami apa yang bisa kami tingkatkan.</p>
                        <a class="about-button" href="mailto:support@moviplex.com?subject=Masukan%20untuk%20Moviplex">Kirim masukan</a>
                    </div>
                </div>
            </div>
        </section>
    </main>
 
    <footer class="about-footer">
        <p>&copy; <?= date('Y') ?> Moviplex. Semua hak dilindungi.</p>
    </footer>
 
    <script src="assets/js/home.js" defer></script>
</body>
</html>