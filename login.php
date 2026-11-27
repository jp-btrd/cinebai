<?php
// ============================================================
// FILE: login.php (public)
// ANO ITO: Login gamit ang username O email. Admin ay papunta sa admin/dashboard.php, user ay sa movies.php.
// TABLES: users
// PHP CONCEPTS: prepared statement, password_verify, session_regenerate_id, setcookie (remember username), CSRF check, redirect gamit header() at exit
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
    // mali o walang CSRF token: walang gagawin, error lang
    $error = 'Your form expired. Please reload the page and try again.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // get_text = ligtas kahit array ang ipinadala (?login[]=x). Hindi tinatrim ang password
    $loginValue = trim(get_text($_POST, 'login'));
    $password = get_text($_POST, 'password');
    $remember = isset($_POST['remember']);

    // hanapin sa database yung user, pwedeng email o username ang tinype
    // yung ? ay placeholder, yung execute() ang naglalagay ng values (safe sa SQL injection)
    $stmt = $pdo->prepare(
        'SELECT id, username, email, password_hash, category, role
         FROM users WHERE email = ? OR username = ? LIMIT 1'
    );
    $stmt->execute([$loginValue, $loginValue]);
    $matched = $stmt->fetch();   // array kung may nahanap, false kung wala

    // tama ba yung password? (password_verify ang naghahambing sa hash)
    if ($matched && password_verify($password, $matched['password_hash'])) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);   // bagong CSRF token pagkatapos mag-login
        $_SESSION['user'] = [
            'id' => (int)$matched['id'],
            'username' => $matched['username'],
            'email' => $matched['email'],
            'category' => $matched['category'],
            'role' => $matched['role']
        ];

        if ($remember) {
            setcookie('saved_username', $matched['username'], cookie_options(time() + 60 * 60 * 24 * 30));
        } else {
            setcookie('saved_username', '', cookie_options(time() - 3600));
        }

        // admin -> admin/dashboard.php, user -> movies.php
        header('Location: ' . home_page_for_role($matched['role']));
        exit;
    }
    // pinalitan ko kasi pwede din username hindi lang email
    $error = 'Username/email or password is incorrect.';
}

// message na lalabas after mag-register or mag-logout
$notice = '';
if (isset($_GET['created'])) {
    $notice = 'Account created! You can sign in now.';
} elseif (isset($_GET['logged_out'])) {
    $notice = 'You have been logged out.';
}

$savedUsername = get_text($_COOKIE, 'saved_username');
$pageTitle = 'Sign in';
require __DIR__ . '/header.php';
?>
<section class="auth-layout">
  <div class="auth-card">
    <div class="brand-mark">C</div>
    <p class="eyebrow">YOUR NEXT MOVIE NIGHT</p>
    <h1>Welcome Bai</h1>
    <p class="muted center">Sign in to discover movies and book your tickets.</p>

    <!-- dito lalabas yung green na message -->
    <?php if ($notice): ?><div class="alert success"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="form-stack">
<?= csrf_field() ?>
      <label for="login">Username or email address</label>
      <input id="login" type="text" name="login" placeholder="Enter your username or email"
             value="<?= e($savedUsername) ?>" autocomplete="username" required>

      <label for="password">Password</label>
      <input id="password" type="password" name="password" placeholder="Enter your password"
             autocomplete="current-password" required>

      <label class="check-row"><input type="checkbox" name="remember" <?= $savedUsername !== '' ? 'checked' : '' ?>>
        Remember my username</label>

      <button class="btn primary full" type="submit">Sign in <span>→</span></button>
    </form>
    <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>
    <p class="small-note">buy now, watch later!</p>
  </div>
  <aside class="auth-side">
    <span class="side-pill">NOW SHOWING</span>
    <h2>Stories are better<br>on the big screen.</h2>
    <p>Find your next favorite film, choose your ticket count, and see your discount before checkout.</p>
    <div class="side-orbit orbit-one"></div><div class="side-orbit orbit-two"></div>
    <div class="side-ticket">🎟️ <span>Movie tickets<br><b>made simple</b></span></div>
  </aside>
</section>
<?php require __DIR__ . '/footer.php'; ?>
