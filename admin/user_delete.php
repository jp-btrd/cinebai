<?php
// ============================================================
// FILE: admin/user_delete.php (admin, POST lang)
// ANO ITO: Burahin ang user. Bawal ang sarili, ang huling admin, at user na may booking.
// TABLES: users, bookings
// PHP CONCEPTS: POST-only + CSRF, find_user(), count_user_bookings(), try/catch ng foreign key error
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/user_helpers.php';
require_admin($pdo, '../');

// POST lang ang tinatanggap
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}

// tama ba ang CSRF token ng form?
require_csrf('users.php');

$target = find_user($pdo, get_text($_POST, 'id'));
$blocked = 'Cannot delete "%s" because the user has bookings. Booking history is kept.';

if (!$target) {
    set_flash('error', 'That user was not found.');
} elseif ((int)$target['id'] === (int)$_SESSION['user']['id']) {
    set_flash('error', 'You cannot delete your own account.');
} elseif ($target['role'] === 'admin' && count_admins($pdo) <= 1) {
    set_flash('error', 'Cannot delete "' . $target['username'] . '" because they are the last admin.');
} elseif (count_user_bookings($pdo, (int)$target['id']) > 0) {
    // hindi pwedeng burahin, para hindi mawala ang booking history
    set_flash('error', sprintf($blocked, $target['username']));
} else {
    try {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$target['id']]);
        set_flash('success', 'User "' . $target['username'] . '" was deleted.');
    } catch (PDOException $ex) {
        // safety net: kung may foreign key na pumigil (hal. may nag-book nung kakapindot lang)
        error_log('Delete user failed: ' . $ex->getMessage());
        set_flash('error', sprintf($blocked, $target['username']));
    }
}
header('Location: users.php');
exit;
