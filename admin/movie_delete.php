<?php
// ============================================================
// FILE: admin/movie_delete.php (admin, POST lang) DELETE ng movie CRUD
// ANO ITO: Burahin ang movie. Bawal kung may booking na (para hindi mawala ang history).
// TABLES: movies, showtimes, bookings
// PHP CONCEPTS: POST-only + CSRF, JOIN + COUNT(*), fetchColumn(), try/catch ng foreign key error, unlink ng poster
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/movie_helpers.php';
require_admin($pdo, '../');

// POST lang ang tinatanggap. Pag binuksan sa URL (GET), balik sa listahan
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: movies.php');
    exit;
}

// tama ba ang CSRF token ng form?
require_csrf('movies.php');

$id = filter_var(get_text($_POST, 'id'), FILTER_VALIDATE_INT);
$movie = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT id, title, poster FROM movies WHERE id = ?');
    $stmt->execute([$id]);
    $movie = $stmt->fetch();
}
if (!$movie) {
    set_flash('error', 'That movie was not found.');
    header('Location: movies.php');
    exit;
}

// may booking ba sa kahit anong showtime ng movie na ito? (JOIN = pagdugtungin ang 2 table)
$stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings b
                       JOIN showtimes s ON s.id = b.showtime_id
                       WHERE s.movie_id = ?');
$stmt->execute([$movie['id']]);
$bookingCount = (int)$stmt->fetchColumn();

if ($bookingCount > 0) {
    // hindi pwedeng burahin, para hindi mawala ang booking history
    set_flash('error', 'Cannot delete "' . $movie['title'] . '" because it has bookings. Set it to Coming Soon instead.');
    header('Location: movies.php');
    exit;
}

try {
    $stmt = $pdo->prepare('DELETE FROM movies WHERE id = ?');
    $stmt->execute([$movie['id']]);
    delete_poster_file($movie['poster']);   // burahin din yung poster file
    set_flash('success', 'Movie "' . $movie['title'] . '" was deleted.');
} catch (PDOException $ex) {
    // safety net: kung may foreign key na pumigil (hal. nagkaroon ng booking nung kakapindot lang)
    error_log('Delete movie failed: ' . $ex->getMessage());
    set_flash('error', 'Cannot delete "' . $movie['title'] . '" because it has bookings. Set it to Coming Soon instead.');
}
header('Location: movies.php');
exit;
