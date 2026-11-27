<?php
// ============================================================
// FILE: register.php (public)
// ANO ITO: Gumawa ng account. Laging role=user ang bagong account (hindi pwedeng mag-admin ang nagre-register).
// TABLES: users
// PHP CONCEPTS: validation (if/elseif), filter_var, password_hash, INSERT gamit prepared statement, try/catch PDOException, CSRF check
// ============================================================
require_once __DIR__ . '/includes.php';
require_once __DIR__ . '/db.php';   // para magamit si $pdo
start_app_session();

// naka-login na? ibalik sa tamang page depende sa role
if (!empty($_SESSION['user'])) {
    header('Location: ' . home_page_for_role($_SESSION['user']['role'] ?? 'user'));
    exit;
}

$error = '';
$categories = [
    'regular' => 'Regular customer',
    'student' => 'Student',
    'pwd' => 'Person with disability (PWD)',
    'senior' => 'Senior citizen'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
    // mali o walang CSRF token: walang gagawin, error lang
    $error = 'Your form expired. Please reload the page and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(get_text($_POST, 'username'));
    $email = strtolower(trim(get_text($_POST, 'email')));
    $password = get_text($_POST, 'password');
    // kunin din yung confirm pasword na tinype ni user
    $confirmPassword = get_text($_POST, 'confirm_password');
    $category = get_text($_POST, 'category');
    if ($category === '') $category = 'regular';   // walang pinadala = regular (parang dati)

    if (mb_strlen($username) < 2) {
        $error = 'Username must be at least 2 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        // pag hindi magkapareho yung dalawang password, error agad
        $error = 'Passwords do not match.';
    } elseif (!array_key_exists($category, $categories)) {
        $error = 'Please choose a valid customer category.';
    } else {
        // check kung may kapareho nang email sa database
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        }

        // check din kung may kapareho nang username
        // (hindi case-sensitive ang database natin, kaya Wilzone at wilzone pareho lang)
        if ($error === '') {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'That username is already taken.';
            }
        }

        if ($error === '') {
            try {
                // role ay hindi isinama dito, kaya 'user' ang default (galing sa schema)
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, email, password_hash, category) VALUES (?, ?, ?, ?)'
                );
                $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $category]);

                setcookie('saved_username', $username, cookie_options(time() + 60 * 60 * 24 * 30));
                header('Location: login.php?created=1');
                exit;
            } catch (PDOException $ex) {
                // dito mapupunta pag pumalya yung INSERT, hal. nagkasabay mag-register ng parehong username
                error_log('Register failed: ' . $ex->getMessage());
                $error = 'Could not save the account. Please try again.';
            }
        }
    }
}
$pageTitle = 'Create account';
require __DIR__ . '/header.php';
?>
<section class="auth-layout single-auth">
  <div class="auth-card">
    <a class="back-link" href="login.php">← Back to sign in</a>
    <div class="brand-mark">C</div>
    <p class="eyebrow">JOIN CINE BAI</p>
    <h1>Create account</h1>
    <p class="muted center">Create your profile to start booking tickets.</p>

    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="form-stack">
<?= csrf_field() ?>
      <label for="username">Username</label>
      <input id="username" name="username" type="text" placeholder="Choose a username"
             value="<?= e(get_text($_POST, 'username')) ?>" autocomplete="nickname" required>

      <label for="email">Email address</label>
      <input id="email" name="email" type="email" placeholder="you@example.com"
             value="<?= e(get_text($_POST, 'email')) ?>" autocomplete="email" required>

      <label for="password">Password <span class="label-hint">8 characters minimum</span></label>
      <input id="password" name="password" type="password" placeholder="Create a password"
             minlength="8" autocomplete="new-password" required>

      <!-- bagong field, para sure na tama yung tinype na password -->
      <label for="confirm_password">Confirm password</label>
      <input id="confirm_password" name="confirm_password" type="password" placeholder="Type your password again"
             minlength="8" autocomplete="new-password" required>

      <label for="category">Customer category</label>
      <select id="category" name="category" required>
        <?php foreach ($categories as $value => $label): ?>
          <option value="<?= e($value) ?>" <?= ((get_text($_POST, 'category') ?: 'regular') === $value) ? 'selected' : '' ?>>
            <?= e($label) ?><?= $value === 'regular' ? ' — no discount' : ' — discounted' ?>
          </option>
        <?php endforeach; ?>
      </select>

      <div class="discount-note"><strong>Discount guide</strong><br>
        Regular: 0% · Student: 20% · PWD: 20% · Senior: 20%<br>
        <span>Sample rates for this practice project; verify eligibility in a real cinema.</span>
      </div>
      <button class="btn primary full" type="submit">Create account <span>→</span></button>
    </form>
    <p class="auth-switch">Already registered? <a href="login.php">Sign in</a></p>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
