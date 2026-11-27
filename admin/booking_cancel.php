<?php
// ============================================================
// FILE: admin/booking_cancel.php (admin, POST lang)
// ANO ITO: Cina-cancel ng admin ang kahit anong booking; nililibre ang mga seat.
// TABLES: bookings, booking_seats
// PHP CONCEPTS: POST-only + CSRF, cancel_booking() na walang $userId, flash message
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_admin($pdo, '../');

// POST lang ang tinatanggap
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: bookings.php');
    exit;
}

// tama ba ang CSRF token ng form?
require_csrf('bookings.php');

$id = filter_var(get_text($_POST, 'id'), FILTER_VALIDATE_INT);
if ($id === false) {
    set_flash('error', 'That booking was not found.');
} else {
    // yung reusable function sa includes.php ang gumagawa ng lahat. Admin ito kaya walang $userId
    [$ok, $message] = cancel_booking($pdo, $id);
    set_flash($ok ? 'success' : 'error', $message);
}
// balik sa bookings page na nandun pa rin ang mga filter. Tamang URL characters lang ang tatanggapin
$back = get_text($_POST, 'return');
if (!preg_match('/^[A-Za-z0-9_=&%.+\-]*$/', $back)) $back = '';
header('Location: bookings.php' . ($back !== '' ? '?' . $back : ''));
exit;
