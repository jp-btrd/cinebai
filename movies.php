<?php
// ============================================================
// FILE: movies.php (user, kailangan naka-login)
// ANO ITO: Listahan ng mga movie: Now Showing / Coming Soon tabs, search by title, filter by genre.
// TABLES: movies
// PHP CONCEPTS: $_GET, prepared statement na binubuo ng $where at $params, LIKE, FIND_IN_SET, foreach, discounted_price()
// ============================================================
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';
require_login($pdo);   // kasama na dito ang pag-refresh ng category mula sa database
$user = $_SESSION['user'];

// --- kunin kung ano yung pinili ng user sa tabs, search at genre filter (galing sa URL) ---
// tab ay dalawa lang ang pwede: now_showing o coming_soon. Kahit ano pang iba, now_showing
$tab = (get_text($_GET, 'tab') === 'coming_soon') ? 'coming_soon' : 'now_showing';
$search = trim(get_text($_GET, 'q'));       // get_text: ligtas kahit ?q[]=x ang pinadala
$genre = trim(get_text($_GET, 'genre'));

// yung genre ay dapat nasa listahan ng mga totoong genre, kung hindi, ignore
$allGenres = get_all_genres($pdo);
if (!in_array($genre, $allGenres, true)) $genre = '';

// --- buuin yung query. Yung mga ? ay placeholder, nilalagay ng execute() yung mga value ---
$sql = 'SELECT * FROM movies WHERE status = ?';
$params = [$tab];
if ($search !== '') {
    $sql .= ' AND title LIKE ?';          // LIKE = hanap ng kahawig na title
    $params[] = '%' . $search . '%';      // % ay "kahit ano" sa unahan at hulihan
}
if ($genre !== '') {
    $sql .= ' AND FIND_IN_SET(?, genre)'; // FIND_IN_SET = hanapin yung genre sa comma-separated list
    $params[] = $genre;
}
$sql .= ' ORDER BY id';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll();

$pageTitle = ($tab === 'now_showing') ? 'Now showing' : 'Coming soon';
require __DIR__ . '/header.php';
?>
<?php
$purchaseNotice = $_SESSION['purchase_notice'] ?? null;
unset($_SESSION['purchase_notice']);
?>
<?php if ($purchaseNotice): ?>
  <div class="purchase-success" role="status">
    <span class="purchase-check">✓</span>
    <div class="purchase-copy">
      <strong>Purchase done!</strong>
      <span><?= e($purchaseNotice['message']) ?></span>
      <small><?= (int)$purchaseNotice['quantity'] ?> ticket(s) · Total: ₱<?= number_format((float)$purchaseNotice['total'], 2) ?> · Ref: <?= e($purchaseNotice['reference']) ?></small>
      <!-- urlencode = ligtas ilagay sa URL. Yung ticket page ang nagche-check kung kanino ang booking -->
      <a class="notice-link" href="ticket.php?ref=<?= e(urlencode((string)$purchaseNotice['reference'])) ?>">View / print e-ticket →</a>
    </div>
    <button class="dismiss-notice" type="button" aria-label="Dismiss message" onclick="this.parentElement.remove()">×</button>
  </div>
<?php endif; ?>

<section class="welcome-banner">
  <div>
    <p class="eyebrow">YOUR PERSONAL CINEMA</p>
    <h1>Good to see you, <?= e($user['username']) ?> <span>✦</span></h1>
    <p>Pick a story. Choose your seats. Let movie night begin.</p>
  </div>
  <div class="member-chip"><span class="member-icon">C</span><div><small>YOUR CATEGORY</small><strong><?= e(category_label($user['category'])) ?></strong><small><?= discount_percent($user['category']) ?>% discount</small></div></div>
</section>

<!-- tabs: pag pinindot, nagbabago lang yung tab sa URL, pero nandun pa rin yung search at genre -->
<div class="tabs">
  <a class="tab <?= $tab === 'now_showing' ? 'active' : '' ?>"
     href="movies.php?<?= e(http_build_query(['tab' => 'now_showing', 'q' => $search, 'genre' => $genre])) ?>">Now showing</a>
  <a class="tab <?= $tab === 'coming_soon' ? 'active' : '' ?>"
     href="movies.php?<?= e(http_build_query(['tab' => 'coming_soon', 'q' => $search, 'genre' => $genre])) ?>">Coming soon</a>
</div>

<!-- search at filter. method="get" kaya nasa URL yung mga tinype -->
<form method="get" class="filter-bar">
  <input type="hidden" name="tab" value="<?= e($tab) ?>">
  <input type="search" name="q" placeholder="Search by title" value="<?= e($search) ?>">
  <select name="genre">
    <option value="">All genres</option>
    <?php foreach ($allGenres as $g): ?>
      <option value="<?= e($g) ?>" <?= $g === $genre ? 'selected' : '' ?>><?= e($g) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn primary" type="submit">Search</button>
  <?php if ($search !== '' || $genre !== ''): ?>
    <a class="btn ghost" href="movies.php?tab=<?= e($tab) ?>">Clear</a>
  <?php endif; ?>
</form>

<div class="section-heading">
  <div><p class="eyebrow">HANDPICKED FOR YOU</p><h2><?= e($pageTitle) ?></h2></div>
  <span class="movie-count"><?= sprintf('%02d', count($movies)) ?> FILMS</span>
</div>

<?php if (empty($movies)): ?>
  <p class="muted empty-note">No movies found. Try a different search or genre.</p>
<?php endif; ?>

<div class="movie-grid">
<?php foreach ($movies as $movie): $discounted = discounted_price((float)$movie['price'], $user['category']); ?>
  <article class="movie-card">
    <div class="movie-poster <?= e(poster_theme((int)$movie['id'])) ?>">
      <span class="poster-tag"><?= $movie['status'] === 'now_showing' ? 'NOW SHOWING' : 'COMING SOON' ?></span>
      <?php if ($movie['poster'] !== ''): ?>
        <img class="poster-img" src="images/<?= e($movie['poster']) ?>" alt="<?= e($movie['title']) ?> poster">
      <?php else: ?>
        <!-- walang poster, title na lang ang ipapakita -->
        <span class="poster-title"><?= e($movie['title']) ?></span>
      <?php endif; ?>
      <a class="poster-link" href="movie.php?id=<?= (int)$movie['id'] ?>" aria-label="View details of <?= e($movie['title']) ?>"></a>
    </div>
    <div class="movie-info">
      <div class="movie-meta"><span><?= e($movie['runtime']) ?></span><span class="dot">•</span><span><?= e(genre_label($movie['genre'])) ?></span></div>
      <h3><a href="movie.php?id=<?= (int)$movie['id'] ?>"><?= e($movie['title']) ?></a></h3>
      <p class="movie-description"><?= e($movie['description']) ?></p>
      <div class="price-row">
        <div><small>YOUR TICKET PRICE</small><strong>₱<?= number_format($discounted, 2) ?></strong>
          <?php if (discount_percent($user['category']) > 0): ?><del>₱<?= number_format((float)$movie['price'], 2) ?></del><?php endif; ?>
        </div>
        <?php if ($movie['status'] === 'now_showing'): ?>
          <a class="btn primary book-btn" href="book.php?movie=<?= (int)$movie['id'] ?>">Book ticket <span>→</span></a>
        <?php else: ?>
          <a class="btn ghost book-btn" href="movie.php?id=<?= (int)$movie['id'] ?>">View details <span>→</span></a>
        <?php endif; ?>
      </div>
    </div>
  </article>
<?php endforeach; ?>
</div>
<p class="disclaimer">Ticket prices and discount rates are examples for a school/practice project. No real tickets or payments are issued.</p>
<?php require __DIR__ . '/footer.php'; ?>
