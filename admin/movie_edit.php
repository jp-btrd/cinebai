<?php
// ============================================================
// FILE: admin/movie_edit.php (admin) UPDATE ng movie CRUD
// ANO ITO: Baguhin ang movie. Kung walang bagong poster, nananatili ang luma; buburahin lang ang lumang file kapag na-save na.
// TABLES: movies
// PHP CONCEPTS: SELECT tapos UPDATE na prepared, poster upload, array_merge, CSRF
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/movie_helpers.php';
require_admin($pdo, '../');
$basePath = '../';

// kunin yung id (galing sa URL pag unang bukas, galing sa hidden input pag nag-submit)
$id = filter_var(get_text($_GET, 'id') ?: get_text($_POST, 'id'), FILTER_VALIDATE_INT);
$movie = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT * FROM movies WHERE id = ?');
    $stmt->execute([$id]);
    $movie = $stmt->fetch();
}
if (!$movie) {
    set_flash('error', 'That movie was not found.');
    header('Location: movies.php');
    exit;
}

$error = '';
$oldPoster = $movie['poster'];   // itatabi, kailangan para sa pagburang old poster

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('movies.php');   // tama ba ang CSRF token ng form?
    [$data, $error] = validate_movie_input($_POST);
    $movie = array_merge($movie, $data);   // id at poster ay nananatili

    $newPoster = '';
    if ($error === '') {
        [$newPoster, $error] = save_poster_upload($_FILES['poster'] ?? []);
    }

    if ($error === '') {
        // kung may bagong poster, yun ang gagamitin. kung wala, yung luma pa rin
        $posterToSave = ($newPoster !== '') ? $newPoster : $oldPoster;
        try {
            $stmt = $pdo->prepare(
                'UPDATE movies SET title = ?, genre = ?, runtime = ?, description = ?,
                        price = ?, poster = ?, trailer_url = ?, status = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $movie['title'], $movie['genre'], $movie['runtime'], $movie['description'],
                $movie['price'], $posterToSave, $movie['trailer_url'], $movie['status'], $movie['id']
            ]);
            // nasave na, ngayon pwede nang burahin yung lumang poster (kung napalitan)
            if ($newPoster !== '') {
                delete_poster_file($oldPoster);
            }
            set_flash('success', 'Movie "' . $movie['title'] . '" was updated.');
            header('Location: movies.php');
            exit;
        } catch (PDOException $ex) {
            error_log('Edit movie failed: ' . $ex->getMessage());
            delete_poster_file($newPoster);   // pumalya, burahin yung bagong na-upload
            $error = 'Could not save the changes. Please try again.';
        }
    }
    $movie['poster'] = $oldPoster;   // pag may error, yung luma pa rin ang ipapakita sa form
}

$pageTitle = 'Edit movie';
$submitLabel = 'Save changes';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Edit movie</h2></div>
</div>
<?php $adminPage = 'movies'; require __DIR__ . '/admin_nav.php'; ?>
<?php require __DIR__ . '/movie_form.php'; ?>
<?php require __DIR__ . '/../footer.php'; ?>
