<?php
// ============================================================
// FILE: header.php (layout, nasa taas ng bawat page)
// ANO ITO: Taas ng bawat page: logo, nav links, at logout button. Ang Admin link ay para sa admin lang.
// TABLES: -
// PHP CONCEPTS: $_SESSION, include/require, short echo tag, CSRF field sa logout form
// ============================================================
if (!isset($pageTitle)) $pageTitle = 'Cine Bai';
// $basePath ay '../' pag galing sa admin/ folder, para tama pa rin ang mga link at css
if (!isset($basePath)) $basePath = '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> · Cine Bai</title>
  <link rel="stylesheet" href="<?= e($basePath) ?>style.css">
</head>
<body>
<header class="site-header">
  <a class="site-brand" href="<?= e($basePath) ?><?= !empty($_SESSION['user']) ? home_page_for_role($_SESSION['user']['role'] ?? 'user') : 'login.php' ?>">
    <!-- ginawa kong C yung logo, dati kasing M -->
    <span class="brand-symbol">C</span><span>cinebai<span class="brand-light"> cinema</span></span>
  </a>
  <?php if (!empty($_SESSION['user'])): ?>
    <nav class="site-nav">
      <a href="<?= e($basePath) ?>movies.php">Movies</a>
      <!-- link papunta sa bookings page -->
      <a href="<?= e($basePath) ?>bookings.php">My bookings</a>
      <!-- link papunta sa profile page (palit ng username at password) -->
      <a href="<?= e($basePath) ?>profile.php">Profile</a>
      <!-- lalabas lang yung Admin link kung admin ang naka-login -->
      <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
        <a href="<?= e($basePath) ?>admin/dashboard.php">Admin</a>
      <?php endif; ?>
      <span class="nav-user"><?= e($_SESSION['user']['username']) ?></span>
      <!-- POST form na ang logout (may CSRF token), para hindi ma-logout ang user sa pamamagitan ng simpleng link -->
      <form method="post" action="<?= e($basePath) ?>logout.php" class="logout-form">
        <?= csrf_field() ?>
        <button type="submit" class="logout-link">Log out ↗</button>
      </form>
    </nav>
  <?php else: ?>
    <a class="nav-signin" href="<?= e($basePath) ?>login.php">Sign in</a>
  <?php endif; ?>
</header>
<main class="page-shell">
