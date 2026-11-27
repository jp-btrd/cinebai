<?php
// ============================================================
// FILE: admin/user_category.php (admin, POST lang)
// ANO ITO: Palit ng category (regular/student/pwd/senior) na nagdidikta ng discount.
// TABLES: users
// PHP CONCEPTS: POST-only + CSRF, array_key_exists whitelist, UPDATE na prepared
// ============================================================
// Palit ng category ng user (regular/student/pwd/senior). Admin lang, kasi ito ang nagdidikta ng discount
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
$newCategory = get_text($_POST, 'category');

if (!$target) {
    set_flash('error', 'That user was not found.');
} elseif (!array_key_exists($newCategory, category_labels())) {
    // dapat isa sa totoong category (regular, student, pwd, senior). Kahit ano pang iba, tanggihan
    set_flash('error', 'Please choose a valid category.');
} elseif ($target['category'] === $newCategory) {
    set_flash('success', '"' . $target['username'] . '" is already ' . category_label($newCategory) . '. No changes made.');
} else {
    try {
        $stmt = $pdo->prepare('UPDATE users SET category = ? WHERE id = ?');
        $stmt->execute([$newCategory, $target['id']]);
        // require_login() ang nagre-refresh ng category sa bawat page, kaya sa susunod na page ng user, ito na agad ang discount niya
        set_flash('success', '"' . $target['username'] . '" is now ' . category_label($newCategory) . ' (' . discount_percent($newCategory) . '% discount). Existing bookings keep their old price.');
    } catch (PDOException $ex) {
        error_log('Change category failed: ' . $ex->getMessage());
        set_flash('error', 'Could not change the category. Please try again.');
    }
}
header('Location: users.php');
exit;
