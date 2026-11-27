<?php
// ============================================================
// FILE: admin/showtimes.php (admin) READ ng showtime CRUD
// ANO ITO: Listahan ng mga showtime (pwedeng i-filter sa isang movie), may bilang ng seats na kinuha.
// TABLES: showtimes, movies, booking_seats
// PHP CONCEPTS: JOIN, subquery, optional ?movie= filter, delete form (POST + CSRF)
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_admin($pdo, '../');
$basePath = '../';

// optional na filter: showtimes.php?movie=3
$filterMovie = filter_var(get_text($_GET, 'movie'), FILTER_VALIDATE_INT);
$movieOptions = $pdo->query('SELECT id, title FROM movies ORDER BY title')->fetchAll();

// is_past = lumipas na ba. Yung mga hindi pa lumilipas ang nasa taas (ORDER BY is_past muna)
// seats_taken = ilang seat na ang kinuha (subquery)
$sql = 'SELECT s.*, m.title, m.status AS movie_status, m.price AS movie_price,
               (TIMESTAMP(s.show_date, s.show_time) <= NOW()) AS is_past,
               (SELECT COUNT(*) FROM booking_seats bs WHERE bs.showtime_id = s.id) AS seats_taken
        FROM showtimes s JOIN movies m ON m.id = s.movie_id';
$params = [];
if ($filterMovie !== false) {
    $sql .= ' WHERE s.movie_id = ?';
    $params[] = $filterMovie;
}
$sql .= ' ORDER BY is_past, s.show_date, s.show_time';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$showtimes = $stmt->fetchAll();

$totalSeats = count(all_seat_codes());
$pageTitle = 'Manage showtimes';
$adminPage = 'showtimes';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Showtimes</h2></div>
  <a class="btn primary" href="showtime_add.php">+ Add showtime</a>
</div>
<?php require __DIR__ . '/admin_nav.php'; ?>
<?php show_flash(); ?>

<form method="get" class="filter-bar">
  <select name="movie">
    <option value="">All movies</option>
    <?php foreach ($movieOptions as $m): ?>
      <option value="<?= (int)$m['id'] ?>" <?= $filterMovie === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['title']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn primary" type="submit">Filter</button>
  <?php if ($filterMovie !== false): ?><a class="btn ghost" href="showtimes.php">Clear</a><?php endif; ?>
</form>

<?php if (empty($showtimes)): ?>
  <p class="muted">No showtimes yet. <a href="showtime_add.php">Add one →</a></p>
<?php else: ?>
<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr><th>MOVIE</th><th>DATE &amp; TIME</th><th>HALL</th><th>PRICE</th><th>SEATS</th><th>STATUS</th><th>ACTIONS</th></tr>
    </thead>
    <tbody>
    <?php foreach ($showtimes as $s): ?>
      <tr>
        <td><strong><?= e($s['title']) ?></strong></td>
        <td><?= e(format_showtime($s['show_date'], $s['show_time'])) ?></td>
        <td><?= e($s['hall']) ?></td>
        <td>
          <?php if ($s['price'] !== null): ?>
            ₱<?= number_format((float)$s['price'], 2) ?>
          <?php else: ?>
            ₱<?= number_format((float)$s['movie_price'], 2) ?><br><small class="muted">movie price</small>
          <?php endif; ?>
        </td>
        <td><?= (int)$s['seats_taken'] ?> / <?= $totalSeats ?></td>
        <td>
          <?php if ($s['is_past']): ?>
            <span class="status-badge past">PAST</span>
          <?php elseif ($s['movie_status'] !== 'now_showing'): ?>
            <span class="status-badge coming_soon">NOT BOOKABLE</span>
          <?php else: ?>
            <span class="status-badge open">OPEN</span>
          <?php endif; ?>
        </td>
        <td>
          <div class="row-actions">
            <a class="btn ghost small" href="showtime_edit.php?id=<?= (int)$s['id'] ?>">Edit</a>
            <form method="post" action="showtime_delete.php" onsubmit="return confirm('Delete this showtime? This cannot be undone.');">
<?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="btn danger small" type="submit">Delete</button>
            </form>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../footer.php'; ?>
