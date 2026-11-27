<?php
// ============================================================
// FILE: admin/user_role.php (admin, POST lang)
// ANO ITO: Palit ng role (user/admin). Bawal baguhin ang sarili; bawal i-demote ang huling admin.
// TABLES: users
// PHP CONCEPTS: POST-only + CSRF, in_array whitelist, count_admins(), UPDATE na prepared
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
$newRole = get_text($_POST, 'role');

if (!$target) {
    set_flash('error', 'That user was not found.');
} elseif (!in_array($newRole, ['user', 'admin'], true)) {
    set_flash('error', 'Please choose a valid role.');
} elseif ((int)$target['id'] === (int)$_SESSION['user']['id']) {
    // bawal baguhin ang sariling role (server-side check, kahit walang form sa page)
    set_flash('error', 'You cannot change your own role.');
} elseif ($target['role'] === 'admin' && $newRole === 'user' && count_admins($pdo) <= 1) {
    // safety net: huwag mawalan ng admin ang system
    set_flash('error', 'Cannot demote "' . $target['username'] . '" because they are the last admin.');
} elseif ($target['role'] === $newRole) {
    set_flash('success', '"' . $target['username'] . '" is already a ' . $newRole . '. No changes made.');
} else {
    try {
        $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$newRole, $target['id']]);
        set_flash('success', '"' . $target['username'] . '" is now ' . ($newRole === 'admin' ? 'an admin' : 'a regular user') . '.');
    } catch (PDOException $ex) {
        error_log('Change role failed: ' . $ex->getMessage());
        set_flash('error', 'Could not change the role. Please try again.');
    }
}
header('Location: users.php');
exit;
