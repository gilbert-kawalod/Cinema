const slides = Array.from(document.querySelectorAll('.hero-slide'));
const previous = document.querySelector('[data-carousel-prev]');
const next = document.querySelector('[data-carousel-next]');
const menuButton = document.querySelector('[data-menu-toggle]');
const navigation = document.querySelector('#primary-navigation');

if (menuButton && navigation) {
    const mobileNavigation = window.matchMedia('(max-width: 680px)');

    const setMenuOpen = (isOpen) => {
        navigation.classList.toggle('is-open', isOpen);
        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute('aria-label', isOpen ? 'Tutup menu' : 'Buka menu');
    };

    menuButton.addEventListener('click', () => {
        setMenuOpen(menuButton.getAttribute('aria-expanded') !== 'true');
    });

    navigation.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (mobileNavigation.matches) {
                setMenuOpen(false);
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (
            mobileNavigation.matches
            && navigation.classList.contains('is-open')
            && !navigation.contains(event.target)
            && !menuButton.contains(event.target)
        ) {
            setMenuOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && navigation.classList.contains('is-open')) {
            setMenuOpen(false);
            menuButton.focus();
        }
    });

    mobileNavigation.addEventListener('change', () => setMenuOpen(false));
}

document.querySelectorAll('.hero-image').forEach((image) => {
    image.addEventListener('error', () => image.remove());
});

if (slides.length > 1 && previous && next) {
    let activeIndex = slides.findIndex((slide) => slide.classList.contains('is-active'));

    const showSlide = (index) => {
        slides[activeIndex].classList.remove('is-active');
        slides[activeIndex].setAttribute('aria-hidden', 'true');
        activeIndex = (index + slides.length) % slides.length;
        slides[activeIndex].classList.add('is-active');
        slides[activeIndex].setAttribute('aria-hidden', 'false');
    };

    previous.addEventListener('click', () => showSlide(activeIndex - 1));
    next.addEventListener('click', () => showSlide(activeIndex + 1));
} else {
    previous?.remove();
    next?.remove();
}

document.querySelectorAll('[data-film-track]').forEach((track) => {
    const section = track.closest('.film-carousel-section');
    const filmPrevious = section?.querySelector('[data-film-prev]');
    const filmNext = section?.querySelector('[data-film-next]');

    const scrollByCard = (direction) => {
        const card = track.querySelector('.film-card');
        if (!card) {
            return;
        }

        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
        const maximumScroll = track.scrollWidth - track.clientWidth;
        const nextPosition = Math.max(
            0,
            Math.min(maximumScroll, track.scrollLeft + direction * (card.getBoundingClientRect().width + gap))
        );
        track.scrollTo({
            left: nextPosition,
            behavior: 'auto',
        });
    };

    filmPrevious?.addEventListener('click', () => scrollByCard(-1));
    filmNext?.addEventListener('click', () => scrollByCard(1));
});
