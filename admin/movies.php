<?php
// ============================================================
// FILE: admin/movies.php (admin) READ ng movie CRUD
// ANO ITO: Listahan ng lahat ng movie, may bilang ng showtime, Edit at Delete button.
// TABLES: movies, showtimes
// PHP CONCEPTS: subquery sa SELECT, show_flash(), delete form (POST + CSRF + confirm popup)
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_admin($pdo, '../');
$basePath = '../';

// lahat ng movies, kasama kung ilan ang showtimes ng bawat isa (subquery sa loob ng SELECT)
$movies = $pdo->query(
    'SELECT m.*, (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.id) AS showtime_count
     FROM movies m ORDER BY m.id DESC'
)->fetchAll();

$pageTitle = 'Manage movies';
$adminPage = 'movies';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Movies</h2></div>
  <a class="btn primary" href="movie_add.php">+ Add movie</a>
</div>
<?php require __DIR__ . '/admin_nav.php'; ?>
<?php show_flash(); ?>

<?php if (empty($movies)): ?>
  <p class="muted">No movies yet. <a href="movie_add.php">Add the first one →</a></p>
<?php else: ?>
<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr><th>POSTER</th><th>TITLE</th><th>GENRE</th><th>PRICE</th><th>STATUS</th><th>SHOWTIMES</th><th>ACTIONS</th></tr>
    </thead>
    <tbody>
    <?php foreach ($movies as $m): ?>
      <tr>
        <td>
          <?php if ($m['poster'] !== ''): ?>
            <img class="thumb" src="../images/<?= e($m['poster']) ?>" alt="">
          <?php else: ?>
            <div class="thumb"></div>
          <?php endif; ?>
        </td>
        <td><strong><?= e($m['title']) ?></strong><br><small class="muted"><?= e($m['runtime']) ?></small></td>
        <td><?= e(genre_label($m['genre'])) ?></td>
        <td>₱<?= number_format((float)$m['price'], 2) ?></td>
        <td><span class="status-badge <?= e($m['status']) ?>"><?= $m['status'] === 'now_showing' ? 'NOW SHOWING' : 'COMING SOON' ?></span></td>
        <td><a href="showtimes.php?movie=<?= (int)$m['id'] ?>"><?= (int)$m['showtime_count'] ?></a></td>
        <td>
          <div class="row-actions">
            <a class="btn ghost small" href="movie_edit.php?id=<?= (int)$m['id'] ?>">Edit</a>
            <!-- delete ay POST (hindi link) para hindi aksidenteng mabura pag na-click o na-prefetch -->
            <form method="post" action="movie_delete.php" onsubmit="return confirm('Delete this movie? This cannot be undone.');">
<?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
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
