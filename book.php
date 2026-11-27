<?php
// ============================================================
// FILE: book.php (user, kailangan naka-login)
// ANO ITO: Pumili ng showtime at seats, tapos i-book. Ang presyo ay kinukuwenta sa SERVER, hindi sa form.
// TABLES: movies, showtimes, bookings, booking_seats
// PHP CONCEPTS: PDO transaction (beginTransaction/commit/rollBack), UNIQUE key para sa seat, error code 1062, server-side validation, checkbox array seats[], CSRF check
// ============================================================
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';
require_login($pdo);   // kasama na dito ang pag-refresh ng category mula sa database
$user = $_SESSION['user'];

// --- 1) ang movie (galing sa ?movie=ID sa link, o sa hidden input pag nag-submit) ---
$movieId = filter_var(get_text($_GET, 'movie') ?: get_text($_POST, 'movie'), FILTER_VALIDATE_INT);
$movie = false;
if ($movieId !== false) {
    $stmt = $pdo->prepare('SELECT * FROM movies WHERE id = ?');
    $stmt->execute([$movieId]);
    $movie = $stmt->fetch();
}
if (!$movie) {
    header('Location: movies.php');
    exit;
}
// coming soon pa lang, hindi pa pwedeng i-book. dalhin sa details page
if ($movie['status'] !== 'now_showing') {
    header('Location: movie.php?id=' . (int)$movie['id']);
    exit;
}

// --- 2) mga showtime ng movie na hindi pa lumilipas (para sa mga pagpipilian) ---
// seats_taken = ilang seat na ang kinuha, para maipakita kung ilan pa ang bakante
$stmt = $pdo->prepare(
    'SELECT s.*, (SELECT COUNT(*) FROM booking_seats bs WHERE bs.showtime_id = s.id) AS seats_taken
     FROM showtimes s
     WHERE s.movie_id = ? AND TIMESTAMP(s.show_date, s.show_time) > NOW()
     ORDER BY s.show_date, s.show_time'
);
$stmt->execute([$movie['id']]);
$upcoming = $stmt->fetchAll();
$totalSeats = count(all_seat_codes());

// --- 3) yung napiling showtime. DITO ANG CHECK: now_showing ang movie AT hindi pa lumipas ---
// tumatakbo ito sa bawat request, kaya nagagawa rin ito sa pag-submit ng form (hindi lang sa pagbukas ng page)
$error = '';
$showtime = null;
$showtimeId = filter_var(get_text($_GET, 'showtime') ?: get_text($_POST, 'showtime'), FILTER_VALIDATE_INT);
if ($showtimeId !== false) {
    $found = get_showtime($pdo, $showtimeId);
    // dapat existing, dapat sa movie na ito (hindi sa ibang movie), at dapat bookable
    if ($found && (int)$found['movie_id'] === (int)$movie['id'] && showtime_is_bookable($found)) {
        $showtime = $found;
    } else {
        $error = 'That showtime is no longer available for booking. Please choose another.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = 'Please choose a showtime.';
}

// --- 4) pag-submit ng form ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $showtime !== null) {
    require_csrf('movies.php');   // tama ba ang CSRF token ng form?
    [$seats, $error] = validate_seats($_POST['seats'] ?? []);

    if ($error === '') {
        // PRESYO: kinukuwenta dito sa server. HINDI ginagamit ang total na galing sa form/JavaScript
        $basePrice = showtime_base_price($showtime);                         // price ng showtime, o ng movie
        $unitPrice = discounted_price($basePrice, $user['category']);        // pagkatapos ng discount
        $discount = discount_percent($user['category']);
        $quantity = count($seats);
        $originalTotal = round($basePrice * $quantity, 2);
        $total = round($unitPrice * $quantity, 2);
        $reference = make_booking_reference();

        try {
            // TRANSACTION: lahat ng INSERT ay na-save, o wala talaga
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO bookings (reference, user_id, showtime_id, quantity, original_total, discount_percent, total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$reference, $user['id'], $showtime['id'], $quantity, $originalTotal, $discount, $total]);
            $bookingId = (int)$pdo->lastInsertId();   // id ng bagong booking

            // isang row bawat seat. Dito pumapasok ang UNIQUE(showtime_id, seat_code)
            // pag may kumuha na ng seat, mag-throw ang execute() ng PDOException
            $stmt = $pdo->prepare('INSERT INTO booking_seats (booking_id, showtime_id, seat_code) VALUES (?, ?, ?)');
            foreach ($seats as $seat) {
                $stmt->execute([$bookingId, $showtime['id'], $seat]);
            }

            $pdo->commit();

            // success: one-time na notice sa movies.php (parehong notice sa dati)
            $_SESSION['purchase_notice'] = [
                'message' => 'Purchase done! Your ticket booking for ' . $movie['title'] . ' (seats ' . implode(', ', $seats) . ') is complete.',
                'reference' => $reference,
                'quantity' => $quantity,
                'total' => $total
            ];
            header('Location: movies.php');
            exit;
        } catch (PDOException $ex) {
            // may pumalya, kaya i-undo ang lahat ng INSERT sa transaction
            if ($pdo->inTransaction()) $pdo->rollBack();

            // 1062 = "Duplicate entry", ibig sabihin may kumuha na ng seat (UNIQUE key)
            if ((int)($ex->errorInfo[1] ?? 0) === 1062) {
                // alamin kung alin sa mga napili ang kinuha na ng iba
                $clash = array_values(array_intersect($seats, get_taken_seats($pdo, (int)$showtime['id'])));
                if (count($clash) === 1) {
                    $error = 'Sorry, seat ' . $clash[0] . ' was just taken. Please choose another.';
                } elseif (count($clash) > 1) {
                    $error = 'Sorry, seats ' . implode(', ', $clash) . ' were just taken. Please choose others.';
                } else {
                    $error = 'Something went wrong while saving. Please try again.';
                }
            } else {
                error_log('Booking failed: ' . $ex->getMessage());
                $error = 'Could not save your booking. Please try again.';
            }
        }
    }
}

// --- 5) para sa pagpapakita ng seat map ---
$takenSeats = [];
$checkedSeats = [];
$unitPrice = 0.0;
if ($showtime !== null) {
    $takenSeats = get_taken_seats($pdo, (int)$showtime['id']);   // laging bago, galing sa database
    // seats na pinili bago nag-error, para hindi na ulit pipiliin (text lang ang tatanggapin)
    $posted = $_POST['seats'] ?? [];
    $checkedSeats = is_array($posted) ? array_filter($posted, 'is_string') : [];
    $basePrice = showtime_base_price($showtime);
    $unitPrice = discounted_price($basePrice, $user['category']);
    $discount = discount_percent($user['category']);
}

$pageTitle = 'Book tickets';
require __DIR__ . '/header.php';
?>
<section class="booking-wrap">
  <a class="back-link" href="movie.php?id=<?= (int)$movie['id'] ?>">← Back to movie</a>
  <div class="booking-layout">
    <div class="booking-poster <?= e(poster_theme((int)$movie['id'])) ?>">
      <span class="poster-tag">NOW SHOWING</span>
      <?php if ($movie['poster'] !== ''): ?>
        <img class="poster-img" src="images/<?= e($movie['poster']) ?>" alt="<?= e($movie['title']) ?> poster">
      <?php else: ?>
        <span class="poster-title"><?= e($movie['title']) ?></span>
      <?php endif; ?>
    </div>

    <div class="booking-form-card">
      <p class="eyebrow">RESERVE YOUR SEATS</p>
      <h1><?= e($movie['title']) ?></h1>
      <p class="muted"><?= e($movie['description']) ?></p>
      <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

      <label class="step-label">1. Choose a showtime</label>
      <?php if (empty($upcoming)): ?>
        <p class="muted">No upcoming showtimes for this movie yet. Please check back later.</p>
      <?php else: ?>
        <div class="showtime-list">
          <?php foreach ($upcoming as $st): $left = $totalSeats - (int)$st['seats_taken']; ?>
            <?php if ($left > 0): ?>
              <a class="showtime-chip <?= ($showtime !== null && (int)$showtime['id'] === (int)$st['id']) ? 'selected' : '' ?>"
                 href="book.php?movie=<?= (int)$movie['id'] ?>&amp;showtime=<?= (int)$st['id'] ?>">
                <?= e(format_showtime($st['show_date'], $st['show_time'])) ?>
                <small><?= e($st['hall']) ?> · <?= $left ?> seats left</small>
              </a>
            <?php else: ?>
              <div class="showtime-chip sold-out">
                <?= e(format_showtime($st['show_date'], $st['show_time'])) ?>
                <small><?= e($st['hall']) ?> · Sold out</small>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($showtime !== null): ?>
        <form method="post" class="form-stack" id="bookingForm">
<?= csrf_field() ?>
          <input type="hidden" name="movie" value="<?= (int)$movie['id'] ?>">
          <input type="hidden" name="showtime" value="<?= (int)$showtime['id'] ?>">

          <label class="step-label">2. Choose your seats (up to <?= MAX_SEATS_PER_BOOKING ?>)</label>
          <div class="seat-map">
            <div class="screen">SCREEN</div>
            <?php foreach (SEAT_ROWS as $row): ?>
              <div class="seat-row">
                <span class="seat-row-label"><?= e($row) ?></span>
                <?php for ($n = 1; $n <= SEAT_COLUMNS; $n++): $code = $row . $n; $isTaken = in_array($code, $takenSeats, true); ?>
                  <label class="seat <?= $isTaken ? 'taken' : '' ?> <?= $n === SEAT_COLUMNS / 2 ? 'aisle' : '' ?>" title="<?= e($code) ?><?= $isTaken ? ' (taken)' : '' ?>">
                    <input type="checkbox" name="seats[]" value="<?= e($code) ?>"
                           <?= $isTaken ? 'disabled data-taken="1"' : '' ?>
                           <?= (!$isTaken && in_array($code, $checkedSeats, true)) ? 'checked' : '' ?>>
                    <span><?= $n ?></span>
                  </label>
                <?php endfor; ?>
              </div>
            <?php endforeach; ?>
            <div class="seat-legend">
              <span><i class="swatch free"></i> Available</span>
              <span><i class="swatch picked"></i> Selected</span>
              <span><i class="swatch gone"></i> Taken</span>
            </div>
          </div>

          <div class="price-breakdown">
            <div><span>Showtime</span><strong><?= e(format_showtime($showtime['show_date'], $showtime['show_time'])) ?> · <?= e($showtime['hall']) ?></strong></div>
            <div><span>Price per ticket</span><strong>₱<?= number_format($basePrice, 2) ?></strong></div>
            <div><span>Your discount</span><strong><?= $discount ?>% · <?= e(category_label($user['category'])) ?></strong></div>
            <div><span>Discounted price each</span><strong id="unitPrice" data-price="<?= e((string)$unitPrice) ?>">₱<?= number_format($unitPrice, 2) ?></strong></div>
            <div><span>Selected seats</span><strong id="seatList">None yet</strong></div>
            <div class="estimated-total"><span>Estimated total</span><strong id="totalPrice">₱0.00</strong></div>
          </div>
          <p class="field-hint">The final total is computed again by the server when you confirm.</p>
          <button class="btn primary full" type="submit" id="confirmBtn">Confirm <span>→</span></button>
        </form>
      <?php elseif (!empty($upcoming) && $error === ''): ?>
        <p class="muted">Pick a showtime above to see the seat map.</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php if ($showtime !== null): ?>
<script>
// JavaScript ay pang-estimate lang ng total at pang-limit ng seats. Ang server ang may final na presyo
(function () {
  const MAX = <?= (int)MAX_SEATS_PER_BOOKING ?>;
  const boxes = Array.from(document.querySelectorAll('.seat input[type=checkbox]'));
  const unitPrice = Number(document.getElementById('unitPrice').dataset.price);
  const seatList = document.getElementById('seatList');
  const totalPrice = document.getElementById('totalPrice');
  const confirmBtn = document.getElementById('confirmBtn');

  function update() {
    const picked = boxes.filter(function (b) { return b.checked; });
    // pag 10 na ang napili, i-disable ang iba (maliban sa mga taken na, disabled na sila)
    boxes.forEach(function (b) {
      if (!b.dataset.taken) b.disabled = (!b.checked && picked.length >= MAX);
    });
    seatList.textContent = picked.length ? picked.map(function (b) { return b.value; }).join(', ') : 'None yet';
    totalPrice.textContent = '₱' + (unitPrice * picked.length).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    confirmBtn.disabled = picked.length === 0;
  }
  boxes.forEach(function (b) { b.addEventListener('change', update); });
  update();
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
