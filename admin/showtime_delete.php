<?php
// ============================================================
// FILE: admin/showtime_delete.php (admin, POST lang) DELETE ng showtime CRUD
// ANO ITO: Burahin ang showtime. Bawal kung may booking na.
// TABLES: showtimes, bookings
// PHP CONCEPTS: POST-only + CSRF, count_showtime_bookings(), try/catch ng foreign key error
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/showtime_helpers.php';
require_admin($pdo, '../');

// POST lang ang tinatanggap. Pag binuksan sa URL (GET), balik sa listahan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: showtimes.php');
    exit;
}

// tama ba ang CSRF token ng form?
require_csrf('showtimes.php');

$id = filter_var(get_text($_POST, 'id'), FILTER_VALIDATE_INT);
$showtime = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT s.id, s.show_date, s.show_time, m.title
                           FROM showtimes s JOIN movies m ON m.id = s.movie_id WHERE s.id = ?');
    $stmt->execute([$id]);
    $showtime = $stmt->fetch();
}
if (!$showtime) {
    set_flash('error', 'That showtime was not found.');
    header('Location: showtimes.php');
    exit;
}

$label = $showtime['title'] . ' (' . format_showtime($showtime['show_date'], $showtime['show_time']) . ')';
$blockedMessage = 'Cannot delete the showtime for ' . $label . ' because it has bookings. Booking history is kept, even for cancelled bookings.';

if (count_showtime_bookings($pdo, (int)$showtime['id']) > 0) {
    set_flash('error', $blockedMessage);
    header('Location: showtimes.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM showtimes WHERE id = ?');
    $stmt->execute([$showtime['id']]);
    set_flash('success', 'Showtime for ' . $label . ' was deleted.');
} catch (PDOException $ex) {
    // safety net: kung may foreign key na pumigil (hal. may nag-book nung kakapindot lang)
    error_log('Delete showtime failed: ' . $ex->getMessage());
    set_flash('error', $blockedMessage);
}
header('Location: showtimes.php');
exit;
