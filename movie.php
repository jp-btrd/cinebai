<?php
// ============================================================
// FILE: movie.php (user, kailangan naka-login)
// ANO ITO: Details ng isang movie (movie.php?id=) at ang mga susunod nitong showtime na pwedeng i-book.
// TABLES: movies, showtimes
// PHP CONCEPTS: filter_var(FILTER_VALIDATE_INT), prepared statement, date/strtotime, nl2br + e()
// ============================================================
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';
require_login($pdo);   // kasama na dito ang pag-refresh ng category mula sa database
$user = $_SESSION['user'];

// kunin yung id sa URL (movie.php?id=3). FILTER_VALIDATE_INT para siguradong number
$id = filter_var(get_text($_GET, 'id'), FILTER_VALIDATE_INT);
$movie = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT * FROM movies WHERE id = ?');
    $stmt->execute([$id]);
    $movie = $stmt->fetch();   // false kung walang nahanap
}
if (!$movie) {
    // walang ganung movie, balik sa listahan
    header('Location: movies.php');
    exit;
}

// mga showtime na hindi pa lumilipas. TIMESTAMP(petsa, oras) ay ikinukumpara sa NOW(),
// kaya yung showtime ngayong araw na tapos na ay hindi na lalabas
$stmt = $pdo->prepare('SELECT id, show_date, show_time, hall FROM showtimes
                       WHERE movie_id = ? AND TIMESTAMP(show_date, show_time) > NOW()
                       ORDER BY show_date, show_time');
$stmt->execute([$movie['id']]);
$showtimes = $stmt->fetchAll();

$discount = discount_percent($user['category']);
$unitPrice = discounted_price((float)$movie['price'], $user['category']);

$pageTitle = $movie['title'];
require __DIR__ . '/header.php';
?>
<section class="booking-wrap">
  <a class="back-link" href="movies.php?tab=<?= e($movie['status']) ?>">← Back to movies</a>
  <div class="booking-layout">
    <div class="booking-poster <?= e(poster_theme((int)$movie['id'])) ?>">
      <span class="poster-tag"><?= $movie['status'] === 'now_showing' ? 'NOW SHOWING' : 'COMING SOON' ?></span>
      <?php if ($movie['poster'] !== ''): ?>
        <img class="poster-img" src="images/<?= e($movie['poster']) ?>" alt="<?= e($movie['title']) ?> poster">
      <?php else: ?>
        <span class="poster-title"><?= e($movie['title']) ?></span>
      <?php endif; ?>
    </div>

    <div class="booking-form-card">
      <p class="eyebrow">MOVIE DETAILS</p>
      <h1><?= e($movie['title']) ?></h1>
      <div class="detail-meta">
        <span><?= e($movie['runtime']) ?></span><span class="dot">•</span><span><?= e(genre_label($movie['genre'])) ?></span>
      </div>
      <!-- nl2br para yung bagong linya sa description ay maging <br>. e() muna bago nl2br para safe -->
      <p class="muted"><?= nl2br(e($movie['description'])) ?></p>

      <div class="price-breakdown">
        <div><span>Ticket price</span><strong>₱<?= number_format((float)$movie['price'], 2) ?></strong></div>
        <div><span>Your discount</span><strong><?= $discount ?>% · <?= e(category_label($user['category'])) ?></strong></div>
        <div class="estimated-total"><span>Your price</span><strong>₱<?= number_format($unitPrice, 2) ?></strong></div>
      </div>

      <?php if ($movie['status'] === 'now_showing'): ?>
        <p class="eyebrow" style="margin-top:22px;">SHOWTIMES</p>
        <?php if (empty($showtimes)): ?>
          <p class="muted">No upcoming showtimes yet.</p>
        <?php else: ?>
          <div class="showtime-list">
            <?php foreach ($showtimes as $st): ?>
              <!-- link papunta sa seat map ng showtime na ito -->
              <a class="showtime-chip" href="book.php?movie=<?= (int)$movie['id'] ?>&amp;showtime=<?= (int)$st['id'] ?>">
                <?= e(format_showtime($st['show_date'], $st['show_time'])) ?>
                <small><?= e($st['hall']) ?></small>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php else: ?>
        <p class="muted" style="margin-top:18px;">This movie is coming soon. Booking opens when it starts showing.</p>
      <?php endif; ?>

      <div class="detail-actions">
        <?php if ($movie['status'] === 'now_showing'): ?>
          <a class="btn primary" href="book.php?movie=<?= (int)$movie['id'] ?>">Book ticket <span>→</span></a>
        <?php endif; ?>
        <?php if ($movie['trailer_url'] !== ''): ?>
          <!-- target=_blank = bagong tab. rel=noopener para hindi makontrol ng ibang site yung tab natin -->
          <a class="btn ghost" href="<?= e($movie['trailer_url']) ?>" target="_blank" rel="noopener noreferrer">▶ Watch trailer</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
