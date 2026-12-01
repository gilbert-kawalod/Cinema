let previousFocus = null;
let loadingBooking = false;

const closeBookingModal = () => {
    document.querySelector('[data-booking-overlay]')?.remove();
    document.body.classList.remove('booking-open');
    previousFocus?.focus();
    previousFocus = null;
};

const fetchBookingOverlay = async (url, options = {}) => {
    const response = await fetch(url, {
        ...options,
        headers: {
            ...options.headers,
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
    const responseUrl = new URL(response.url);
    if (responseUrl.searchParams.get('page') !== 'booking') {
        window.location.assign(response.url);
        return null;
    }
    if (!response.ok && ![400, 409].includes(response.status)) {
        throw new Error(`Booking request failed: ${response.status}`);
    }

    const modalMarkup = await response.text();
    const template = document.createElement('template');
    template.innerHTML = modalMarkup.trim();
    const overlayElement = template.content.querySelector('[data-booking-overlay]');
    if (!overlayElement) {
        throw new Error('Booking modal markup was not returned.');
    }

    return overlayElement;
};

const replaceBookingOverlay = (overlayElement) => {
    const currentOverlay = document.querySelector('[data-booking-overlay]');
    if (currentOverlay) {
        currentOverlay.replaceWith(overlayElement);
    } else {
        document.body.append(overlayElement);
    }
    document.body.classList.add('booking-open');
    overlayElement.querySelector('.booking-modal').focus();
};

const navigateBookingStage = async (url) => {
    if (loadingBooking) {
        return;
    }

    loadingBooking = true;
    try {
        const overlayElement = await fetchBookingOverlay(url);
        if (!overlayElement) {
            return;
        }

        replaceBookingOverlay(overlayElement);
        if (overlayElement.dataset.bookingStage === 'seats') {
            updateSeatSummary(overlayElement.querySelector('.booking-modal'));
        }
    } catch (error) {
        console.error('Unable to load booking step.', error);
        window.location.assign(url);
    } finally {
        loadingBooking = false;
    }
};

const buildBookingUrl = (filmId, params = {}) => {
    const url = new URL('index.php', window.location.href);
    url.searchParams.set('page', 'booking');
    url.searchParams.set('film_id', filmId);
    Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, value));
    return url.href;
};

const updateSeatSummary = (modal) => {
    const summary = modal.querySelector('[data-seat-summary]');
    const selectedSeats = Array.from(modal.querySelectorAll('[data-seat-selection]:checked'))
        .map((seat) => seat.value)
        .sort((left, right) => left.localeCompare(right, undefined, { numeric: true }));
    const seatCount = selectedSeats.length;
    const pricePerSeat = Number(summary.dataset.pricePerSeat);
    const formatPrice = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    modal.querySelector('[data-selected-seats]').textContent = seatCount ? selectedSeats.join(', ') : 'Belum ada';
    modal.querySelector('[data-seat-count]').textContent = `${seatCount} kursi`;
    modal.querySelector('[data-seat-total]').textContent = `Rp${formatPrice.format(seatCount * pricePerSeat)}`;
    modal.querySelector('[data-booking-next]').disabled = seatCount === 0;
};

document.addEventListener('click', async (event) => {
    const closeLink = event.target.closest('[data-booking-close]');
    const overlay = event.target.closest('[data-booking-overlay]');
    const backLink = event.target.closest('[data-booking-back]');
    const nextButton = event.target.closest('[data-booking-next]');
    const bookingLink = event.target.closest('a[href*="page=booking"]');

    if (closeLink) {
        if (document.body.hasAttribute('data-booking-standalone')) {
            return;
        }
        event.preventDefault();
        closeBookingModal();
        return;
    }

    if (overlay && event.target === overlay) {
        closeBookingModal();
        return;
    }

    if (backLink) {
        if (document.body.hasAttribute('data-booking-standalone')) {
            return;
        }
        event.preventDefault();
        await navigateBookingStage(backLink.href);
        return;
    }

    if (nextButton) {
        if (nextButton.disabled || loadingBooking) {
            return;
        }

        const modal = nextButton.closest('.booking-modal');
        const bookingOverlay = modal.closest('[data-booking-overlay]');
        if (bookingOverlay.dataset.bookingStage === 'schedule') {
            const selectedShowtime = modal.querySelector('input[name="showtime_id"]:checked');
            if (selectedShowtime) {
                await navigateBookingStage(buildBookingUrl(bookingOverlay.dataset.filmId, {
                    step: 'seats',
                    showtime_id: selectedShowtime.value,
                }));
            }
        } else if (bookingOverlay.dataset.bookingStage === 'seats') {
            const selectedSeats = modal.querySelectorAll('[data-seat-selection]:checked');
            if (selectedSeats.length === 0) {
                return;
            }

            const paymentUrl = new URL(buildBookingUrl(bookingOverlay.dataset.filmId, {
                step: 'payment',
                showtime_id: bookingOverlay.dataset.showtimeId,
            }));
            selectedSeats.forEach((seat) => paymentUrl.searchParams.append('seats[]', seat.value));
            await navigateBookingStage(paymentUrl.href);
        }
        return;
    }

    if (
        !bookingLink
        || event.button !== 0
        || event.metaKey
        || event.ctrlKey
        || event.shiftKey
        || event.altKey
        || loadingBooking
    ) {
        return;
    }

    event.preventDefault();
    previousFocus = bookingLink;
    await navigateBookingStage(bookingLink.href);
});

document.addEventListener('submit', async (event) => {
    const paymentForm = event.target.closest('[data-payment-form]');
    if (!paymentForm) {
        return;
    }

    event.preventDefault();
    if (loadingBooking) {
        return;
    }

    loadingBooking = true;
    const submitButton = paymentForm.querySelector('button[type="submit"]');
    submitButton.disabled = true;

    try {
        const overlayElement = await fetchBookingOverlay(paymentForm.action, {
            method: 'POST',
            body: new FormData(paymentForm),
        });
        if (overlayElement) {
            replaceBookingOverlay(overlayElement);
        }
    } catch (error) {
        console.error('Unable to complete simulated payment.', error);
        paymentForm.querySelector('[data-payment-error]').textContent =
            'Status pembayaran tidak dapat dipastikan. Periksa riwayat booking sebelum mencoba lagi.';
    } finally {
        loadingBooking = false;
    }
});

document.addEventListener('change', (event) => {
    if (event.target.matches('input[name="showtime_id"]')) {
        const modal = event.target.closest('.booking-modal');
        modal.querySelector('[data-booking-next]').disabled = false;
        modal.querySelector('[data-booking-notice]').textContent = '';
        return;
    }

    const modal = event.target.closest('.booking-modal');
    if (event.target.matches('[data-seat-selection]')) {
        updateSeatSummary(modal);
    }
});

document.addEventListener('keydown', (event) => {
    const modal = document.querySelector('[data-booking-overlay] .booking-modal');
    if (!modal) {
        return;
    }

    if (event.key === 'Escape') {
        if (document.body.hasAttribute('data-booking-standalone')) {
            window.location.assign('index.php?page=home');
        } else {
            closeBookingModal();
        }
        return;
    }

    if (event.key === 'Tab') {
        const focusableElements = modal.querySelectorAll('a[href], button:not(:disabled), input:not(:disabled)');
        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (event.shiftKey && document.activeElement === firstElement) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && document.activeElement === lastElement) {
            event.preventDefault();
            firstElement.focus();
        }
    }
});
