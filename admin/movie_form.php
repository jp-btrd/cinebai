<?php
// ============================================================
// FILE: admin/movie_form.php (admin, shared form)
// ANO ITO: Iisang form para sa Add at Edit ng movie (iinclude ng movie_add.php at movie_edit.php).
// TABLES: -
// PHP CONCEPTS: include ng shared form, enctype="multipart/form-data", e() sa pre-filled values, CSRF field
// ============================================================
// form na ginagamit ng movie_add.php at movie_edit.php (para hindi dalawang beses sinulat)
// kailangan na variables galing sa page na nag-include: $movie, $error, $submitLabel
$statusLabels = ['now_showing' => 'Now showing', 'coming_soon' => 'Coming soon'];
?>
<div class="admin-form-card">
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

  <!-- enctype="multipart/form-data" kailangan para makapag-upload ng file -->
  <form method="post" class="form-stack" enctype="multipart/form-data">
<?= csrf_field() ?>
    <?php if (!empty($movie['id'])): ?>
      <input type="hidden" name="id" value="<?= (int)$movie['id'] ?>">
    <?php endif; ?>

    <label for="title">Title</label>
    <input id="title" name="title" type="text" maxlength="150" value="<?= e($movie['title']) ?>" required>

    <label for="genre">Genre</label>
    <input id="genre" name="genre" type="text" maxlength="100" placeholder="Action, Comedy" value="<?= e(str_replace(',', ', ', $movie['genre'])) ?>" required>
    <p class="field-hint">Separate genres with commas.</p>

    <label for="runtime">Runtime</label>
    <input id="runtime" name="runtime" type="text" maxlength="20" placeholder="2h 04m" value="<?= e($movie['runtime']) ?>" required>

    <label for="description">Description</label>
    <textarea id="description" name="description" maxlength="2000" required><?= e($movie['description']) ?></textarea>

    <label for="price">Ticket price (₱)</label>
    <input id="price" name="price" type="number" step="0.01" min="1" value="<?= e($movie['price']) ?>" required>

    <label for="trailer_url">Trailer link (optional)</label>
    <input id="trailer_url" name="trailer_url" type="url" maxlength="255" placeholder="https://www.youtube.com/watch?v=..." value="<?= e($movie['trailer_url']) ?>">

    <label for="status">Status</label>
    <select id="status" name="status">
      <?php foreach ($statusLabels as $value => $label): ?>
        <option value="<?= e($value) ?>" <?= $movie['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>

    <label for="poster">Poster (optional)</label>
    <?php if ($movie['poster'] !== ''): ?>
      <img class="current-poster" src="../images/<?= e($movie['poster']) ?>" alt="Current poster">
      <p class="field-hint">Current poster. Choose a new file only if you want to replace it.</p>
    <?php endif; ?>
    <input id="poster" name="poster" type="file" accept=".jpg,.jpeg,.png,.webp">
    <p class="field-hint">JPG, PNG or WEBP, up to 2MB.</p>

    <div class="detail-actions">
      <button class="btn primary" type="submit"><?= e($submitLabel) ?> <span>→</span></button>
      <a class="btn ghost" href="movies.php">Cancel</a>
    </div>
  </form>
</div>
