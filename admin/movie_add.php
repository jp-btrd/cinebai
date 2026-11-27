<?php
// ============================================================
// FILE: admin/movie_add.php (admin) CREATE ng movie CRUD
// ANO ITO: Magdagdag ng movie na may poster upload.
// TABLES: movies
// PHP CONCEPTS: validate_movie_input(), poster upload ($_FILES), INSERT na prepared, array destructuring [$data, $error], flash + redirect
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/movie_helpers.php';
require_admin($pdo, '../');
$basePath = '../';

$error = '';
// walang laman na form sa simula
$movie = [
    'title' => '', 'genre' => '', 'runtime' => '', 'description' => '',
    'price' => '', 'trailer_url' => '', 'status' => 'now_showing', 'poster' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('movies.php');   // tama ba ang CSRF token ng form?
    // 1) i-check yung mga tinype
    [$data, $error] = validate_movie_input($_POST);
    $movie = array_merge($movie, $data);   // para hindi mawala yung tinype pag may error

    // 2) kung okay, i-upload yung poster (kung may pinili)
    if ($error === '') {
        [$posterName, $error] = save_poster_upload($_FILES['poster'] ?? []);
    }

    // 3) kung okay pa rin, isave sa database
    if ($error === '') {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO movies (title, genre, runtime, description, price, poster, trailer_url, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $movie['title'], $movie['genre'], $movie['runtime'], $movie['description'],
                $movie['price'], $posterName, $movie['trailer_url'], $movie['status']
            ]);
            set_flash('success', 'Movie "' . $movie['title'] . '" was added.');
            header('Location: movies.php');
            exit;
        } catch (PDOException $ex) {
            error_log('Add movie failed: ' . $ex->getMessage());
            delete_poster_file($posterName);   // pumalya ang save, kaya burahin yung na-upload na poster
            $error = 'Could not save the movie. Please try again.';
        }
    }
}

$pageTitle = 'Add movie';
$submitLabel = 'Add movie';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Add movie</h2></div>
</div>
<?php $adminPage = 'movies'; require __DIR__ . '/admin_nav.php'; ?>
<?php require __DIR__ . '/movie_form.php'; ?>
<?php require __DIR__ . '/../footer.php'; ?>
