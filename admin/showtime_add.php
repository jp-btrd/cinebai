<?php
// ============================================================
// FILE: admin/showtime_add.php (admin) CREATE ng showtime CRUD
// ANO ITO: Magdagdag ng showtime: movie, petsa, oras, hall, at optional na presyo.
// TABLES: showtimes, movies
// PHP CONCEPTS: validate_showtime_input(), INSERT na prepared, empty price = NULL, CSRF
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/showtime_helpers.php';
require_admin($pdo, '../');
$basePath = '../';

$error = '';
// walang laman na form sa simula
$showtime = ['movie_id' => '', 'show_date' => '', 'show_time' => '', 'hall' => HALLS[0], 'price' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('showtimes.php');   // tama ba ang CSRF token ng form?
    [$data, $error] = validate_showtime_input($pdo, $_POST);
    $showtime = array_merge($showtime, $data);   // para hindi mawala yung tinype pag may error

    if ($error === '') {
        try {
            $stmt = $pdo->prepare('INSERT INTO showtimes (movie_id, show_date, show_time, hall, price) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $showtime['movie_id'], $showtime['show_date'], $showtime['show_time'], $showtime['hall'],
                $showtime['price'] === '' ? null : $showtime['price']   // walang price = NULL sa database
            ]);
            set_flash('success', 'Showtime was added.');
            header('Location: showtimes.php');
            exit;
        } catch (PDOException $ex) {
            error_log('Add showtime failed: ' . $ex->getMessage());
            $error = 'Could not save the showtime. Please try again.';
        }
    }
}

$movieOptions = $pdo->query('SELECT id, title, status FROM movies ORDER BY title')->fetchAll();
$pageTitle = 'Add showtime';
$submitLabel = 'Add showtime';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Add showtime</h2></div>
</div>
<?php $adminPage = 'showtimes'; require __DIR__ . '/admin_nav.php'; ?>
<?php require __DIR__ . '/showtime_form.php'; ?>
<?php require __DIR__ . '/../footer.php'; ?>
