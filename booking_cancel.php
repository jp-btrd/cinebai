<?php
// ============================================================
// FILE: booking_cancel.php (POST lang, user)
// ANO ITO: Cina-cancel ng user ang SARILING booking, kung hindi pa lumilipas ang showtime.
// TABLES: bookings, showtimes, booking_seats
// PHP CONCEPTS: POST-only, CSRF, prepared statement na may user_id, cancel_booking() (transaction), flash message
// ============================================================
// Cancel ng booking ng USER (para sa admin, tingnan ang admin/booking_cancel.php)
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';
require_login($pdo);

// POST lang ang tinatanggap. Pag GET (hal. tinype sa URL), balik lang sa bookings
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: bookings.php');
    exit;
}

// tama ba ang CSRF token ng form?
require_csrf('bookings.php');

$userId = (int)$_SESSION['user']['id'];
$id = filter_var(get_text($_POST, 'id'), FILTER_VALIDATE_INT);

$booking = false;
if ($id !== false) {
    // AND b.user_id = ? ay para SARILING booking lang ang makita. Booking ng iba = parang walang nahanap
    // is_future ay galing sa MySQL, kaya SERVER ang nagche-check ng petsa (hindi ang browser)
    $stmt = $pdo->prepare(
        'SELECT b.id, b.status, (TIMESTAMP(s.show_date, s.show_time) > NOW()) AS is_future
         FROM bookings b
         JOIN showtimes s ON s.id = b.showtime_id
         WHERE b.id = ? AND b.user_id = ?'
    );
    $stmt->execute([$id, $userId]);
    $booking = $stmt->fetch();
}

if (!$booking) {
    set_flash('error', 'That booking was not found.');
} elseif ($booking['status'] !== 'confirmed') {
    set_flash('error', 'That booking is already cancelled.');
} elseif ((int)$booking['is_future'] !== 1) {
    // lumipas na ang showtime, bawal nang i-cancel
    set_flash('error', 'You can only cancel a booking before its showtime.');
} else {
    // yung reusable function sa includes.php ang gumagawa. Ipinapasa ang $userId, kaya
    // kahit may makalusot sa taas, sariling booking pa rin lang ng user ang pwedeng ma-cancel
    [$ok, $message] = cancel_booking($pdo, (int)$booking['id'], $userId);
    set_flash($ok ? 'success' : 'error', $message);
}
header('Location: bookings.php');
exit;
