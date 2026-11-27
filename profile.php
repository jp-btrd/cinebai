<?php
// ============================================================
// FILE: profile.php (user, kailangan naka-login)
// ANO ITO: Palit ng username at password. Ang category (discount) ay admin lang ang pwedeng magpalit.
// TABLES: users
// PHP CONCEPTS: dalawang form sa isang page (hidden field "form"), password_verify + password_hash, UNIQUE check na may id <> ?, session update, CSRF
// ============================================================
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';
require_login($pdo);   // kasama na dito ang pag-refresh ng session mula sa database
$user = $_SESSION['user'];

// error message bawat form, para sa tamang card lalabas ang error
$errors = ['username' => '', 'password' => ''];
$usernameInput = $user['username'];   // laman ng username box (pag may error, yung tinype ang babalik)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('profile.php');   // tama ba ang CSRF token ng form?
    // dalawa ang form sa page na ito, kaya may hidden na "form" field para malaman kung alin ang sinubmit
    $form = get_text($_POST, 'form');

    // ---------- 1) PALIT USERNAME ----------
    if ($form === 'username') {
        $newUsername = trim(get_text($_POST, 'username'));
        $usernameInput = $newUsername;

        if (mb_strlen($newUsername) < 2) {
            $errors['username'] = 'Username must be at least 2 characters.';
        } elseif (mb_strlen($newUsername) > 50) {
            $errors['username'] = 'Username can be at most 50 characters.';
        } elseif (filter_var($newUsername, FILTER_VALIDATE_EMAIL)) {
            // pwede kasing email O username ang tinitype sa login, kaya bawal yung username na mukhang email
            $errors['username'] = 'Username cannot look like an email address.';
        } elseif ($newUsername === $user['username']) {
            $errors['username'] = 'That is already your username.';
        } else {
            // may kapareho na ba? AND id <> ? = huwag isama ang sarili, kaya pwede ang JP -> jp (pagpalit ng laki ng letra)
            // hindi case-sensitive ang database natin, kaya JP at jp ay pareho lang sa paningin ng UNIQUE
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ?');
            $stmt->execute([$newUsername, $user['id']]);
            if ($stmt->fetch()) {
                $errors['username'] = 'That username is already taken.';
            } else {
                try {
                    $stmt = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
                    $stmt->execute([$newUsername, $user['id']]);

                    // i-update ang session para yung bagong pangalan na agad ang lalabas sa nav
                    $_SESSION['user']['username'] = $newUsername;

                    // yung remember-username cookie: i-update lang kung meron (kung wala, huwag gumawa)
                    if (isset($_COOKIE['saved_username'])) {
                        setcookie('saved_username', $newUsername, cookie_options(time() + 60 * 60 * 24 * 30));
                    }

                    set_flash('success', 'Your username is now "' . $newUsername . '".');
                    header('Location: profile.php');   // redirect para hindi ma-resubmit ang form pag nag-refresh
                    exit;
                } catch (PDOException $ex) {
                    // dito mapupunta pag nagkasabay na kumuha ng parehong username (UNIQUE ang pumigil)
                    error_log('Change username failed: ' . $ex->getMessage());
                    $errors['username'] = 'Could not save the username. It may have just been taken, so please try another.';
                }
            }
        }

    // ---------- 2) PALIT PASSWORD ----------
    } elseif ($form === 'password') {
        // hindi tinatrim ang password (baka may space talaga sa dulo)
        $current = get_text($_POST, 'current_password');
        $new = get_text($_POST, 'new_password');
        $confirm = get_text($_POST, 'confirm_password');

        // kunin ang hash sa database (wala ito sa session, para hindi nakatago kung saan-saan)
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $hash = (string)$stmt->fetchColumn();

        if ($current === '' || $new === '' || $confirm === '') {
            $errors['password'] = 'Please fill in all password fields.';
        } elseif (!password_verify($current, $hash)) {
            // kailangan ang tamang lumang password, para hindi basta mapalitan kung naiwang bukas ang laptop
            $errors['password'] = 'Your current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $errors['password'] = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $errors['password'] = 'New password and confirmation do not match.';
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);

                session_regenerate_id(true);   // bagong session id pagkatapos magpalit ng password (mas ligtas)
                set_flash('success', 'Your password was changed.');
                header('Location: profile.php');
                exit;
            } catch (PDOException $ex) {
                error_log('Change password failed: ' . $ex->getMessage());
                $errors['password'] = 'Could not change the password. Please try again.';
            }
        }
    }
}

$user = $_SESSION['user'];   // kunin ulit, baka nabago sa taas
$pageTitle = 'Profile';
require __DIR__ . '/header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">YOUR ACCOUNT</p><h2>Profile</h2></div>
</div>
<?php show_flash(); ?>

<div class="profile-grid">
  <!-- INFO: basa lang. Hindi pwedeng palitan dito ang category kasi ito ang nagdidikta ng discount -->
  <section class="profile-card profile-wide">
    <h3>Account details</h3>
    <div class="profile-info">
      <div><small>EMAIL</small><strong><?= e($user['email']) ?></strong></div>
      <div><small>CATEGORY</small><strong><?= e(category_label($user['category'])) ?> · <?= discount_percent($user['category']) ?>% discount</strong></div>
    </div>
    <p class="muted small-text">Your category sets your ticket discount, so only an admin can change it.</p>
  </section>

  <!-- PALIT USERNAME -->
  <section class="profile-card">
    <h3>Change username</h3>
    <?php if ($errors['username']): ?><div class="alert error"><?= e($errors['username']) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
<?= csrf_field() ?>
      <input type="hidden" name="form" value="username">
      <label for="username">Username <span class="label-hint">2 to 50 characters</span></label>
      <input id="username" name="username" type="text" value="<?= e($usernameInput) ?>"
             minlength="2" maxlength="50" autocomplete="username" required>
      <button class="btn primary" type="submit">Save username</button>
    </form>
  </section>

  <!-- PALIT PASSWORD -->
  <section class="profile-card">
    <h3>Change password</h3>
    <?php if ($errors['password']): ?><div class="alert error"><?= e($errors['password']) ?></div><?php endif; ?>
    <form method="post" class="form-stack">
<?= csrf_field() ?>
      <input type="hidden" name="form" value="password">
      <label for="current_password">Current password</label>
      <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>

      <label for="new_password">New password <span class="label-hint">8 characters minimum</span></label>
      <input id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password" required>

      <label for="confirm_password">Confirm new password</label>
      <input id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password" required>

      <button class="btn primary" type="submit">Change password</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/footer.php'; ?>
