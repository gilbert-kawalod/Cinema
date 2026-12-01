<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Moviplex</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/booking.css">
</head>
<body>
    <?php
    $resolveImage = static function (?string $image): string {
        if (!$image) {
            return '';
        }

        $imageUrl = filter_var($image, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($image, PHP_URL_SCHEME)), ['http', 'https'], true);
        if ($imageUrl) {
            return $image;
        }

        $publicRoot = realpath(BASE_PATH . '/public');
        $imagePath = realpath($publicRoot . DIRECTORY_SEPARATOR . ltrim($image, '/\\'));
        if ($imagePath === false || strpos($imagePath, $publicRoot . DIRECTORY_SEPARATOR) !== 0) {
            return '';
        }

        return $image;
    };
    $filmSections = [
        ['id' => 'now-showing', 'title' => 'Sedang Tayang', 'films' => $films, 'showBooking' => true],
        ['id' => 'coming-soon', 'title' => 'Akan Datang', 'films' => $upcomingFilms, 'showBooking' => false],
    ];
    ?>
    <?php require BASE_PATH . '/app/Views/layouts/navbar.php'; ?>

    <main>
        <?php if ($films !== []): ?>
            <section class="hero-carousel" id="films" aria-label="Film yang sedang tayang">
                <?php foreach ($films as $index => $film): ?>
                    <?php $image = $resolveImage($film['banner'] ?: $film['poster']); ?>
                    <article class="hero-slide<?= $index === 0 ? ' is-active' : '' ?>"
                             aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                        <?php if ($image !== ''): ?>
                            <img class="hero-image"
                                 src="<?= htmlspecialchars($image, ENT_QUOTES, 'UTF-8') ?>"
                                 alt=""
                                 loading="<?= $index === 0 ? 'eager' : 'lazy' ?>">
                        <?php endif; ?>
                        <div class="hero-vignette" aria-hidden="true"></div>
                        <div class="hero-content">
                            <h1><?= htmlspecialchars($film['judul'], ENT_QUOTES, 'UTF-8') ?></h1>
                            <?php
                            $details = array_filter([
                                $film['genre'],
                                $film['durasi'] ? floor((int) $film['durasi'] / 60) . 'h ' . ((int) $film['durasi'] % 60) . 'm' : null,
                            ]);
                            ?>
                            <?php if ($details !== []): ?>
                                <p class="film-details"><?= htmlspecialchars(implode(' · ', $details), ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <a class="booking-link" href="index.php?page=booking&amp;film_id=<?= (int) $film['id'] ?>">Pesan Sekarang</a>
                        </div>
                    </article>
                <?php endforeach; ?>

                <button class="carousel-control previous" type="button" aria-label="Film sebelumnya" data-carousel-prev>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                </button>
                <button class="carousel-control next" type="button" aria-label="Film berikutnya" data-carousel-next>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </button>
            </section>
        <?php else: ?>
            <section class="hero-carousel empty-carousel" id="films">
                <p>Belum ada film yang sedang tayang.</p>
            </section>
        <?php endif; ?>

        <?php foreach ($filmSections as $filmSection): ?>
            <?php if ($filmSection['films'] !== []): ?>
                <section class="film-carousel-section" aria-labelledby="<?= $filmSection['id'] ?>-title">
                    <div class="film-carousel-header">
                        <h2 id="<?= $filmSection['id'] ?>-title"><?= htmlspecialchars($filmSection['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <?php if (count($filmSection['films']) > 1): ?>
                            <div class="film-carousel-controls">
                                <button class="film-carousel-control" type="button" aria-label="Film sebelumnya" aria-controls="<?= $filmSection['id'] ?>-track" data-film-prev>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                                </button>
                                <button class="film-carousel-control" type="button" aria-label="Film berikutnya" aria-controls="<?= $filmSection['id'] ?>-track" data-film-next>
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="film-track" id="<?= $filmSection['id'] ?>-track" data-film-track>
                        <?php foreach ($filmSection['films'] as $film): ?>
                            <?php $poster = $resolveImage($film['poster']); ?>
                            <article class="film-card<?= $filmSection['showBooking'] ? ' has-booking' : '' ?>">
                                <div class="film-poster">
                                    <?php if ($poster !== ''): ?>
                                        <img src="<?= htmlspecialchars($poster, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars('Poster ' . $film['judul'], ENT_QUOTES, 'UTF-8') ?>"
                                             loading="lazy">
                                    <?php endif; ?>
                                    <?php if ($filmSection['showBooking']): ?>
                                        <a class="film-card-action" href="index.php?page=booking&amp;film_id=<?= (int) $film['id'] ?>">Pesan Sekarang</a>
                                    <?php endif; ?>
                                </div>
                                <h3><?= htmlspecialchars($film['judul'], ENT_QUOTES, 'UTF-8') ?></h3>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endforeach; ?>
    </main>

    <script src="assets/js/home.js" defer></script>
    <script src="assets/js/booking.js" defer></script>
</body>
</html>
