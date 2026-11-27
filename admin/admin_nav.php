<?php
// ============================================================
// FILE: admin/admin_nav.php (admin, menu)
// ANO ITO: Menu ng lahat ng admin page; naka-highlight ang kasalukuyang page.
// TABLES: -
// PHP CONCEPTS: array ng links, foreach na may [$file, $label] destructuring, ?? operator
// ============================================================
// menu ng lahat ng admin page. Iinclude ito sa ilalim ng header.php
// $adminPage ay "dashboard", "movies", "showtimes", "bookings" o "users", para malaman kung alin yung naka-highlight
$adminPage = $adminPage ?? '';
$adminLinks = [
    'dashboard' => ['dashboard.php', 'Dashboard'],
    'movies'    => ['movies.php', 'Movies'],
    'showtimes' => ['showtimes.php', 'Showtimes'],
    'bookings'  => ['bookings.php', 'Bookings'],
    'users'     => ['users.php', 'Users']
];
?>
<nav class="admin-nav">
  <?php foreach ($adminLinks as $key => [$file, $label]): ?>
    <a href="<?= e($file) ?>" class="<?= $adminPage === $key ? 'active' : '' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>
