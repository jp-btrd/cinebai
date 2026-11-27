<?php
// ============================================================
// FILE: admin/dashboard.php (admin)
// ANO ITO: Dashboard: bilang ng movies, users, bookings, tickets, sales (confirmed lang), sales per movie, at 5 pinakabagong booking.
// TABLES: movies, users, bookings, showtimes
// PHP CONCEPTS: COUNT, SUM, COALESCE, LEFT JOIN + GROUP BY, require_admin()
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_admin($pdo, '../');    // admin lang ang pwede dito ('../' kasi nasa admin/ folder tayo)
$basePath = '../';             // para tama yung mga link at css sa header.php

// MOVIES: isang query lang. SUM(status = 'now_showing') ay bilang ng mga row na tama ang kondisyon
// (NULL ang SUM pag walang row, kaya (int) para maging 0)
$m = $pdo->query("SELECT COUNT(*) AS total,
                         SUM(status = 'now_showing') AS now_showing,
                         SUM(status = 'coming_soon') AS coming_soon
                  FROM movies")->fetch();

$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

// BOOKINGS: confirmed lang. Hindi kasama ang cancelled sa bilang at sa sales
// COALESCE(x, 0) = kung NULL ang x, 0 ang gamitin
$b = $pdo->query("SELECT COUNT(*) AS bookings,
                         COALESCE(SUM(quantity), 0) AS tickets,
                         COALESCE(SUM(total), 0) AS sales
                  FROM bookings WHERE status = 'confirmed'")->fetch();

// SALES PER MOVIE: LEFT JOIN para lumabas pa rin ang movie na walang benta (0).
// Nasa ON ang status = 'confirmed' (hindi sa WHERE), kasi kung sa WHERE, mawawala ang mga movie na walang benta
$perMovie = $pdo->query(
    "SELECT mv.id, mv.title,
            COUNT(b.id) AS bookings,
            COALESCE(SUM(b.quantity), 0) AS tickets,
            COALESCE(SUM(b.total), 0) AS sales
     FROM movies mv
     LEFT JOIN showtimes s ON s.movie_id = mv.id
     LEFT JOIN bookings b ON b.showtime_id = s.id AND b.status = 'confirmed'
     GROUP BY mv.id, mv.title
     ORDER BY sales DESC, mv.title"
)->fetchAll();

// 5 PINAKABAGONG BOOKING (kasama ang cancelled, may badge)
$recent = $pdo->query(
    'SELECT b.reference, b.quantity, b.total, b.status, b.booked_at, u.username, mv.title
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN showtimes s ON s.id = b.showtime_id
     JOIN movies mv ON mv.id = s.movie_id
     ORDER BY b.id DESC LIMIT 5'
)->fetchAll();

$pageTitle = 'Admin dashboard';
$adminPage = 'dashboard';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Dashboard</h2></div>
</div>
<?php require __DIR__ . '/admin_nav.php'; ?>
<?php show_flash(); ?>

<div class="stat-grid">
  <div class="stat-card"><small>TOTAL MOVIES</small><strong><?= (int)$m['total'] ?></strong></div>
  <div class="stat-card"><small>NOW SHOWING</small><strong><?= (int)$m['now_showing'] ?></strong></div>
  <div class="stat-card"><small>COMING SOON</small><strong><?= (int)$m['coming_soon'] ?></strong></div>
  <div class="stat-card"><small>TOTAL USERS</small><strong><?= $totalUsers ?></strong></div>
  <div class="stat-card"><small>CONFIRMED BOOKINGS</small><strong><?= (int)$b['bookings'] ?></strong></div>
  <div class="stat-card"><small>TICKETS SOLD</small><strong><?= (int)$b['tickets'] ?></strong></div>
  <div class="stat-card sales"><small>TOTAL SALES</small><strong>₱<?= number_format((float)$b['sales'], 2) ?></strong></div>
</div>

<h3 class="sub-heading">Sales per movie</h3>
<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>MOVIE</th><th>BOOKINGS</th><th>TICKETS</th><th>SALES</th></tr></thead>
    <tbody>
    <?php foreach ($perMovie as $row): ?>
      <tr>
        <td><strong><?= e($row['title']) ?></strong></td>
        <td><?= (int)$row['bookings'] ?></td>
        <td><?= (int)$row['tickets'] ?></td>
        <td>₱<?= number_format((float)$row['sales'], 2) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="muted"><small>Only confirmed bookings are counted. Cancelled bookings are not included in sales.</small></p>

<h3 class="sub-heading">5 most recent bookings</h3>
<?php if (empty($recent)): ?>
  <p class="muted">No bookings yet.</p>
<?php else: ?>
<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>REF</th><th>USER</th><th>MOVIE</th><th>TICKETS</th><th>TOTAL</th><th>STATUS</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $r): ?>
      <tr class="<?= $r['status'] === 'cancelled' ? 'row-cancelled' : '' ?>">
        <td><strong><?= e($r['reference']) ?></strong><br><small class="muted"><?= e(date('M j, g:i A', strtotime($r['booked_at']))) ?></small></td>
        <td><?= e($r['username']) ?></td>
        <td><?= e($r['title']) ?></td>
        <td><?= (int)$r['quantity'] ?></td>
        <td>₱<?= number_format((float)$r['total'], 2) ?></td>
        <td><span class="status-badge <?= e($r['status']) ?>"><?= strtoupper(e($r['status'])) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<p class="muted"><a href="bookings.php">View all bookings →</a></p>
<?php endif; ?>
<?php require __DIR__ . '/../footer.php'; ?>
