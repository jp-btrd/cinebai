<?php
// ============================================================
// FILE: admin/showtime_form.php (admin, shared form)
// ANO ITO: Iisang form para sa Add at Edit ng showtime.
// TABLES: -
// PHP CONCEPTS: include ng shared form, <select> na galing sa database at sa HALLS, readonly kapag locked, CSRF field
// ============================================================
// form na ginagamit ng showtime_add.php at showtime_edit.php
// kailangan na variables galing sa page na nag-include: $showtime, $movieOptions, $error, $submitLabel
$locked = $locked ?? false;   // sa add page, walang $locked kaya false
?>
<div class="admin-form-card">
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

  <form method="post" class="form-stack">
<?= csrf_field() ?>
    <?php if (!empty($showtime['id'])): ?>
      <input type="hidden" name="id" value="<?= (int)$showtime['id'] ?>">
    <?php endif; ?>

    <?php if ($locked): ?>
      <!-- may booking na, kaya text lang ang ipapakita (read-only) -->
      <p class="locked-note">🔒 This showtime already has bookings, so the movie, date, time and hall cannot be changed. You can still change the price.</p>
      <?php
        $lockedTitle = '';
        foreach ($movieOptions as $m) { if ((string)$m['id'] === (string)$showtime['movie_id']) $lockedTitle = $m['title']; }
      ?>
      <label>Movie</label><div class="readonly-value"><?= e($lockedTitle) ?></div>
      <label>Date</label><div class="readonly-value"><?= e(date('D, M j, Y', strtotime($showtime['show_date']))) ?></div>
      <label>Time</label><div class="readonly-value"><?= e(date('g:i A', strtotime($showtime['show_time']))) ?></div>
      <label>Hall</label><div class="readonly-value"><?= e($showtime['hall']) ?></div>
    <?php else: ?>
    <label for="movie_id">Movie</label>
    <select id="movie_id" name="movie_id" required>
      <option value="">Select movie</option>
      <?php foreach ($movieOptions as $m): ?>
        <option value="<?= (int)$m['id'] ?>" <?= (string)$showtime['movie_id'] === (string)$m['id'] ? 'selected' : '' ?>>
          <?= e($m['title']) ?><?= $m['status'] === 'coming_soon' ? ' (coming soon)' : '' ?>
        </option>
      <?php endforeach; ?>
    </select>

      <label for="show_date">Date</label>
    <input id="show_date" name="show_date" type="date" value="<?= e($showtime['show_date']) ?>" required>

      <label for="show_time">Time</label>
    <input id="show_time" name="show_time" type="time" value="<?= e(substr($showtime['show_time'], 0, 5)) ?>" required>

      <label for="hall">Hall</label>
    <select id="hall" name="hall" required>
      <?php foreach (HALLS as $h): ?>
        <option value="<?= e($h) ?>" <?= $showtime['hall'] === $h ? 'selected' : '' ?>><?= e($h) ?></option>
      <?php endforeach; ?>
    </select>

    <?php endif; ?>

    <label for="price">Ticket price (₱), optional</label>
    <input id="price" name="price" type="number" step="0.01" min="0.01" placeholder="Leave empty to use the movie's price" value="<?= e($showtime['price']) ?>">
    <p class="field-hint">If empty, this showtime uses the movie's own ticket price.</p>

    <div class="detail-actions">
      <button class="btn primary" type="submit"><?= e($submitLabel) ?> <span>→</span></button>
      <a class="btn ghost" href="showtimes.php">Cancel</a>
    </div>
  </form>
</div>
