<?php
// ============================================================
// FILE: ticket.php (user o admin)
// ANO ITO: Printable na e-ticket (ticket.php?ref=). May-ari ng booking o admin lang ang pwede.
// TABLES: bookings, users, showtimes, movies, booking_seats
// PHP CONCEPTS: authorization check (owner o admin), JOIN, GROUP_CONCAT, window.print(), @media print sa style.css
// ============================================================
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';
require_login($pdo);
$user = $_SESSION['user'];

// ?ref=XXXX galing sa URL. get_text = ligtas kahit ?ref[]=x ang pinadala
$ref = strtoupper(trim(get_text($_GET, 'ref')));

$booking = false;
if ($ref !== '') {
    // u.username = pangalan ng MAY-ARI ng booking (hindi ng nakabukas ng page, kasi pwede ring admin)
    $stmt = $pdo->prepare(
        'SELECT b.*, u.username, m.title, s.show_date, s.show_time, s.hall,
                (SELECT GROUP_CONCAT(bs.seat_code ORDER BY bs.seat_code SEPARATOR ", ")
                 FROM booking_seats bs WHERE bs.booking_id = b.id) AS seats
         FROM bookings b
         JOIN users u ON u.id = b.user_id
         JOIN showtimes s ON s.id = b.showtime_id
         JOIN movies m ON m.id = s.movie_id
         WHERE b.reference = ?'
    );
    $stmt->execute([$ref]);
    $booking = $stmt->fetch();
}

// SINO ANG PWEDE: yung may-ari ng booking, o admin. Kahit sino pang iba, ibabalik sa bookings
// pareho ang message pag walang nahanap o pag hindi sa kanya, para hindi mahulaan kung may ganung reference
$isOwner = $booking && ((int)$booking['user_id'] === (int)$user['id']);
$isAdmin = (($user['role'] ?? '') === 'admin');
if (!$booking || (!$isOwner && !$isAdmin)) {
    set_flash('error', 'Ticket not found.');
    header('Location: bookings.php');
    exit;
}

$cancelled = ($booking['status'] === 'cancelled');
$discountAmount = (float)$booking['original_total'] - (float)$booking['total'];

$pageTitle = 'E-ticket';
require __DIR__ . '/header.php';
?>
<section class="ticket-wrap">
  <!-- class na no-print = nawawala pag nag-print (tingnan ang @media print sa style.css) -->
  <div class="ticket-actions no-print">
    <a class="back-link" href="bookings.php">← Back to My bookings</a>
    <button class="btn primary" type="button" onclick="window.print()">Print ticket</button>
  </div>

  <article class="ticket <?= $cancelled ? 'is-cancelled' : '' ?>">
    <?php if ($cancelled): ?>
      <!-- malaking pulang marka sa ibabaw ng ticket -->
      <div class="ticket-stamp">CANCELLED</div>
    <?php endif; ?>

    <div class="ticket-head">
      <span class="ticket-brand">CINE BAI CINEMA</span>
      <span class="status-badge <?= e($booking['status']) ?>"><?= strtoupper(e($booking['status'])) ?></span>
    </div>

    <p class="eyebrow">E-TICKET</p>
    <h1 class="ticket-title"><?= e($booking['title']) ?></h1>

    <dl class="ticket-grid">
      <div><dt>NAME</dt><dd><?= e($booking['username']) ?></dd></div>
      <div><dt>DATE</dt><dd><?= e(date('D, M j, Y', strtotime($booking['show_date']))) ?></dd></div>
      <div><dt>TIME</dt><dd><?= e(date('g:i A', strtotime($booking['show_time']))) ?></dd></div>
      <div><dt>HALL</dt><dd><?= e($booking['hall']) ?></dd></div>
      <div><dt>SEATS</dt>
        <dd>
          <?php if ($cancelled): ?>
            Released
          <?php else: ?>
            <?= e($booking['seats'] ?? '') ?>
          <?php endif; ?>
        </dd></div>
      <div><dt>TICKETS</dt><dd><?= (int)$booking['quantity'] ?></dd></div>
    </dl>

    <div class="ticket-ref">
      <span>BOOKING REFERENCE</span>
      <strong><?= e($booking['reference']) ?></strong>
    </div>

    <table class="ticket-pay">
      <?php if ((int)$booking['discount_percent'] > 0): ?>
        <tr><td>Original total</td><td>₱<?= number_format((float)$booking['original_total'], 2) ?></td></tr>
        <tr><td>Discount (<?= (int)$booking['discount_percent'] ?>%)</td><td>−₱<?= number_format($discountAmount, 2) ?></td></tr>
      <?php else: ?>
        <tr><td>Discount</td><td>None</td></tr>
      <?php endif; ?>
      <tr class="total-row"><td>Total</td><td>₱<?= number_format((float)$booking['total'], 2) ?></td></tr>
    </table>

    <p class="ticket-note">
      Booked <?= e(date('M j, Y g:i A', strtotime($booking['booked_at']))) ?>.
      <?= $cancelled ? 'This booking was cancelled and is no longer valid.' : 'Show this ticket and your reference at the entrance.' ?>
      Practice project only: this is not a real ticket.
    </p>
  </article>
</section>
<?php require __DIR__ . '/footer.php'; ?>
