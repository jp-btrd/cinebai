<?php
// ============================================================
// FILE: admin/user_helpers.php (admin, functions)
// ANO ITO: Maliliit na function para sa users page: count_admins, find_user, count_user_bookings.
// TABLES: users, bookings
// PHP CONCEPTS: prepared statements, fetchColumn(), filter_var
// ============================================================
// Mga function para sa admin users page. Iinclude ito ng user_role.php at user_delete.php

// ilan ang admin ngayon (para hindi mawalan ng admin ang system)
function count_admins(PDO $pdo): int {
    return (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
}

// isang user galing sa database (id, username, category, role) o false kung wala
function find_user(PDO $pdo, $id) {
    $id = filter_var($id, FILTER_VALIDATE_INT);
    if ($id === false) return false;
    $stmt = $pdo->prepare('SELECT id, username, category, role FROM users WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// ilang booking ang user (pati cancelled, kasi nananatili ang history)
function count_user_bookings(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
