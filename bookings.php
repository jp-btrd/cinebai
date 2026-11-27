<?php
// ============================================================
// FILE: bookings.php (user, kailangan naka-login)
// ANO ITO: My bookings: Upcoming at Past, may status, seats, e-ticket link at Cancel button.
// TABLES: bookings, showtimes, movies, booking_seats
// PHP CONCEPTS: JOIN, GROUP_CONCAT, WHERE user_id = ? (sariling booking lang), array_filter/loops, POST cancel form na may CSRF
// ============================================================
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';
require_login($pdo);   // kasama na dito ang pag-refresh ng category mula sa database
$user = $_SESSION['user'];

// mga booking ng naka-login na user, galing sa database
// JOIN = pagdugtungin ang bookings, showtimes at movies para makuha ang title, petsa at hall
// GROUP_CONCAT = pagdugtungin ang mga seat code ng booking sa isang text, hal. 'B4, B5'
// is_future = kinukuwenta ng MySQL (TIMESTAMP = petsa + oras, ikumpara sa NOW()), parehong rule sa booking page
$stmt = $pdo->prepare(
    'SELECT b.*, m.title, s.show_date, s.show_time, s.hall,
            (TIMESTAMP(s.show_date, s.show_time) > NOW()) AS is_future,
            (SELECT GROUP_CONCAT(bs.seat_code ORDER BY bs.seat_code SEPARATOR ", ")
             FROM booking_seats bs WHERE bs.booking_id = b.id) AS seats
     FROM bookings b
     JOIN showtimes s ON s.id = b.showtime_id
     JOIN movies m ON m.id = s.movie_id
     WHERE b.user_id = ?
     ORDER BY TIMESTAMP(s.show_date, s.show_time) DESC, b.id DESC'   // pinakabagong showtime ang nasa taas
);
$stmt->execute([$user['id']]);
$bookings = $stmt->fetchAll();

// HATIIN sa Upcoming (hindi pa lumilipas ang showtime) at Past (lumipas na)
$upcoming = [];
$past = [];
foreach ($bookings as $b) {
    if ((int)$b['is_future'] === 1) {
        $upcoming[] = $b;
    } else {
        $past[] = $b;
    }
}
// descending ang query, kaya baligtarin ang Upcoming: yung pinakamalapit na showtime ang una
$upcoming = array_reverse($upcoming);

// isang booking card. Ginagamit sa Upcoming at sa Past para hindi doble ang code
function render_booking(array $b): void {
    $cancelled = ($b['status'] === 'cancelled');
    // may Cancel button LANG pag confirmed at hindi pa lumilipas ang showtime
    $canCancel = (!$cancelled && (int)$b['is_future'] === 1);
    // tanong sa confirm popup. json_encode ang gumagawa nitong JavaScript string, kaya ligtas kahit may ' o " ang title
    $confirmText = 'Cancel booking ' . $b['reference'] . ' for ' . $b['title'] . '? Its seats will be free again.';
    ?>
    <article class="booking-item <?= $cancelled ? 'cancelled' : '' ?>">
      <div>
        <h3><?= e($b['title']) ?>
          <span class="status-badge <?= e($b['status']) ?>"><?= strtoupper(e($b['status'])) ?></span>
        </h3>
        <p class="muted"><?= e(format_showtime($b['show_date'], $b['show_time'])) ?> · <?= e($b['hall']) ?></p>
        <p class="muted">
          <?php if ($cancelled): ?>
            <?= (int)$b['quantity'] ?> ticket(s)
          <?php else: ?>
            Seats: <?= e($b['seats'] ?? '') ?> (<?= (int)$b['quantity'] ?> ticket(s))
          <?php endif; ?>
          · Booked <?= e(date('M j, Y g:i A', strtotime($b['booked_at']))) ?>
        </p>
        <small>Ref: <?= e($b['reference']) ?></small>
      </div>
      <div class="booking-total">
        <?php if ((int)$b['discount_percent'] > 0): ?>
          <del>₱<?= number_format((float)$b['original_total'], 2) ?></del>
          <small><?= (int)$b['discount_percent'] ?>% off</small>
        <?php endif; ?>
        <strong>₱<?= number_format((float)$b['total'], 2) ?></strong>
        <div class="booking-actions">
          <!-- link lang ito (GET), walang binabago sa database -->
          <a class="btn ghost small" href="ticket.php?ref=<?= e(urlencode($b['reference'])) ?>">View ticket</a>
          <?php if ($canCancel): ?>
            <!-- POST lang ang Cancel (hindi link), at may confirm popup -->
            <form method="post" action="booking_cancel.php" onsubmit="return confirm(<?= e(json_encode($confirmText)) ?>);">
<?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
              <button class="btn danger small" type="submit">Cancel</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </article>
    <?php
}

$pageTitle = 'My bookings';
require __DIR__ . '/header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">YOUR TICKETS</p><h2>My bookings</h2></div>
  <span class="movie-count"><?= count($bookings) ?> BOOKING(S)</span>
</div>

<?php show_flash(); ?>
<?php if (empty($bookings)): ?>
  <p class="muted">You have no bookings yet. <a href="movies.php">Browse movies →</a></p>
<?php else: ?>
  <h3 class="sub-heading">Upcoming (<?= count($upcoming) ?>)</h3>
  <?php if (empty($upcoming)): ?>
    <p class="muted">No upcoming bookings. <a href="movies.php">Browse movies →</a></p>
  <?php else: ?>
    <div class="booking-list">
      <?php foreach ($upcoming as $b) render_booking($b); ?>
    </div>
  <?php endif; ?>

  <h3 class="sub-heading">Past (<?= count($past) ?>)</h3>
  <?php if (empty($past)): ?>
    <p class="muted">No past bookings yet.</p>
  <?php else: ?>
    <div class="booking-list">
      <?php foreach ($past as $b) render_booking($b); ?>
    </div>
  <?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
