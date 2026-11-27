<?php
// ============================================================
// FILE: admin/users.php (admin)
// ANO ITO: Listahan ng users: palit ng category at role, at delete.
// TABLES: users, bookings
// PHP CONCEPTS: subquery na bilang ng booking, tatlong POST form bawat row (may CSRF), (you) tag at walang button sa sarili
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_admin($pdo, '../');
$basePath = '../';

$myId = (int)$_SESSION['user']['id'];

// lahat ng user, kasama kung ilan ang booking ng bawat isa (subquery)
$users = $pdo->query(
    'SELECT u.*, (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS booking_count
     FROM users u ORDER BY u.id'
)->fetchAll();

$pageTitle = 'Manage users';
$adminPage = 'users';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Users</h2></div>
  <span class="movie-count"><?= count($users) ?> USER(S)</span>
</div>
<?php require __DIR__ . '/admin_nav.php'; ?>
<?php show_flash(); ?>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr><th>USERNAME</th><th>EMAIL</th><th>CATEGORY</th><th>ROLE</th><th>JOINED</th><th>BOOKINGS</th><th>ACTIONS</th></tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): $isMe = ((int)$u['id'] === $myId); ?>
      <tr>
        <td><strong><?= e($u['username']) ?></strong> <?php if ($isMe): ?><span class="you-tag">(you)</span><?php endif; ?></td>
        <td><?= e($u['email']) ?></td>
        <td>
          <!-- dropdown ng category. POST lang, at ang user_category.php ang nagva-validate -->
          <form method="post" action="user_category.php" class="inline-form">
<?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <select name="category" aria-label="Category of <?= e($u['username']) ?>">
              <?php foreach (category_labels() as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $u['category'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn ghost small" type="submit">Save</button>
          </form>
        </td>
        <td>
          <?php if ($isMe): ?>
            <!-- bawal baguhin ang sariling role, badge lang -->
            <span class="status-badge <?= e($u['role']) ?>"><?= strtoupper(e($u['role'])) ?></span>
          <?php else: ?>
            <form method="post" action="user_role.php" class="inline-form">
<?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <select name="role">
                <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>User</option>
                <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
              </select>
              <button class="btn ghost small" type="submit">Save</button>
            </form>
          <?php endif; ?>
        </td>
        <td><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
        <td><?= (int)$u['booking_count'] ?></td>
        <td>
          <?php if (!$isMe): ?>
            <form method="post" action="user_delete.php" onsubmit="return confirm('Delete this user? This cannot be undone.');">
<?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <button class="btn danger small" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php require __DIR__ . '/../footer.php'; ?>
