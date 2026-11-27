<?php
// ============================================================
// FILE: admin/bookings.php (admin)
// ANO ITO: Lahat ng booking, may filter: reference/username, movie, petsa, status. May Cancel button.
// TABLES: bookings, users, showtimes, movies, booking_seats
// PHP CONCEPTS: GET filters, whitelist ng status at petsa, $where + $params na prepared, LIKE, 4-table JOIN, GROUP_CONCAT
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_admin($pdo, '../');
$basePath = '../';

// --- mga filter galing sa URL (GET). Lahat ay optional ---
$search = trim(get_text($_GET, 'q'));                          // reference o username
$filterMovie = filter_var(get_text($_GET, 'movie'), FILTER_VALIDATE_INT);
$filterDate = trim(get_text($_GET, 'date'));                   // petsa ng showtime
$filterStatus = get_text($_GET, 'status');
if (!in_array($filterStatus, ['confirmed', 'cancelled'], true)) $filterStatus = '';
// dapat tamang format ng petsa (YYYY-MM-DD), kung hindi, ignore
$d = DateTime::createFromFormat('!Y-m-d', $filterDate);
if (!$d || $d->format('Y-m-d') !== $filterDate) $filterDate = '';

// buuin ang WHERE: bawat filter na may laman ay nagdadagdag ng isang kondisyon at isang value
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(b.reference LIKE ? OR u.username LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($filterMovie !== false) { $where[] = 'm.id = ?';          $params[] = $filterMovie; }
if ($filterDate !== '')     { $where[] = 's.show_date = ?';   $params[] = $filterDate; }
if ($filterStatus !== '')   { $where[] = 'b.status = ?';      $params[] = $filterStatus; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';   // implode = pagdugtungin gamit ang ' AND '

// lahat ng booking (na pasok sa filter), pinakabago muna. Maraming JOIN para makuha ang pangalan ng user, movie at showtime
// GROUP_CONCAT = pagdugtungin ang mga seat code ng booking sa isang text, hal. 'B4, B5'
// (walang seats ang cancelled booking kasi binubura sila, kaya NULL ang lalabas)
$stmt = $pdo->prepare(
    'SELECT b.*, u.username, m.title, s.show_date, s.show_time, s.hall,
            (SELECT GROUP_CONCAT(bs.seat_code ORDER BY bs.seat_code SEPARATOR ", ")
             FROM booking_seats bs WHERE bs.booking_id = b.id) AS seats
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN showtimes s ON s.id = b.showtime_id
     JOIN movies m ON m.id = s.movie_id ' . $whereSql . '
     ORDER BY b.id DESC'
);
$stmt->execute($params);
$bookings = $stmt->fetchAll();
$movieOptions = $pdo->query('SELECT id, title FROM movies ORDER BY title')->fetchAll();
$hasFilter = ($search !== '' || $filterMovie !== false || $filterDate !== '' || $filterStatus !== '');

$pageTitle = 'Manage bookings';
$adminPage = 'bookings';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Bookings</h2></div>
  <span class="movie-count"><?= count($bookings) ?> BOOKING(S)</span>
</div>
<?php require __DIR__ . '/admin_nav.php'; ?>
<?php show_flash(); ?>

<!-- mga filter. method="get" kaya nasa URL ang mga tinype -->
<form method="get" class="filter-bar">
  <input type="search" name="q" placeholder="Reference or username" value="<?= e($search) ?>">
  <select name="movie">
    <option value="">All movies</option>
    <?php foreach ($movieOptions as $m): ?>
      <option value="<?= (int)$m['id'] ?>" <?= $filterMovie === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['title']) ?></option>
    <?php endforeach; ?>
  </select>
  <input type="date" name="date" value="<?= e($filterDate) ?>" title="Show date">
  <select name="status">
    <option value="">All status</option>
    <option value="confirmed" <?= $filterStatus === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
    <option value="cancelled" <?= $filterStatus === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
  </select>
  <button class="btn primary" type="submit">Filter</button>
  <?php if ($hasFilter): ?><a class="btn ghost" href="bookings.php">Clear</a><?php endif; ?>
</form>

<?php if (empty($bookings)): ?>
  <p class="muted"><?= $hasFilter ? 'No bookings match your filters.' : 'No bookings yet.' ?></p>
<?php else: ?>
<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr><th>REF</th><th>USER</th><th>MOVIE &amp; SHOWTIME</th><th>SEATS</th><th>TOTAL</th><th>STATUS</th><th>ACTIONS</th></tr>
    </thead>
    <tbody>
    <?php foreach ($bookings as $b): ?>
      <tr class="<?= $b['status'] === 'cancelled' ? 'row-cancelled' : '' ?>">
        <td><strong><?= e($b['reference']) ?></strong><br><small class="muted"><?= e(date('M j, g:i A', strtotime($b['booked_at']))) ?></small></td>
        <td><?= e($b['username']) ?></td>
        <td><strong><?= e($b['title']) ?></strong><br>
          <small class="muted"><?= e(format_showtime($b['show_date'], $b['show_time'])) ?> · <?= e($b['hall']) ?></small></td>
        <td><?= $b['seats'] !== null ? e($b['seats']) : '—' ?><br><small class="muted"><?= (int)$b['quantity'] ?> ticket(s)</small></td>
        <td>₱<?= number_format((float)$b['total'], 2) ?></td>
        <td><span class="status-badge <?= e($b['status']) ?>"><?= strtoupper(e($b['status'])) ?></span></td>
        <td>
          <?php if ($b['status'] === 'confirmed'): ?>
            <form method="post" action="booking_cancel.php" onsubmit="return confirm('Cancel this booking? Its seats will be free again.');">
<?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
              <input type="hidden" name="return" value="<?= e($_SERVER['QUERY_STRING'] ?? '') ?>">
              <button class="btn danger small" type="submit">Cancel</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../footer.php'; ?>
