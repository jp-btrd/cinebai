<?php
// ============================================================
// FILE: admin/showtime_edit.php (admin) UPDATE ng showtime CRUD
// ANO ITO: Baguhin ang showtime. Kapag may booking na, price lang ang pwedeng baguhin (locked ang movie, petsa, oras, hall).
// TABLES: showtimes, bookings
// PHP CONCEPTS: server ang nagpapasya kung locked (hindi pinagkakatiwalaan ang form), UPDATE na prepared, CSRF
// ============================================================
require_once __DIR__ . '/../includes.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/showtime_helpers.php';
require_admin($pdo, '../');
$basePath = '../';

// id galing sa URL pag unang bukas, galing sa hidden input pag nag-submit
$id = filter_var(get_text($_GET, 'id') ?: get_text($_POST, 'id'), FILTER_VALIDATE_INT);
$showtime = false;
if ($id !== false) {
    $stmt = $pdo->prepare('SELECT * FROM showtimes WHERE id = ?');
    $stmt->execute([$id]);
    $showtime = $stmt->fetch();
}
if (!$showtime) {
    set_flash('error', 'That showtime was not found.');
    header('Location: showtimes.php');
    exit;
}

$error = '';
$original = $showtime;   // kopya ng totoong laman ng database (hindi mababago ng form)
$oldDate = $original['show_date'];   // itatabi, para sa past-date check

// LOCKED: pag may booking na (kahit cancelled), bawal nang palitan ang movie, petsa, oras at hall
// price lang ang pwedeng baguhin
$locked = count_showtime_bookings($pdo, (int)$original['id']) > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('showtimes.php');   // tama ba ang CSRF token ng form?
    $input = $_POST;
    if ($locked) {
        // HINDI pinagkakatiwalaan ang form: pinapalitan ng laman ng database ang apat na field,
        // kahit ano pa ang ipinadala ng browser (hal. binago sa Inspect Element)
        foreach (['movie_id', 'show_date', 'show_time', 'hall'] as $field) {
            $input[$field] = (string)$original[$field];
        }
    }
    [$data, $error] = validate_showtime_input($pdo, $input, $oldDate, (int)$original['id']);
    $showtime = array_merge($showtime, $data);

    if ($error === '') {
        try {
            if ($locked) {
                // price lang ang ina-update
                $stmt = $pdo->prepare('UPDATE showtimes SET price = ? WHERE id = ?');
                $stmt->execute([$showtime['price'] === '' ? null : $showtime['price'], $original['id']]);
            } else {
                $stmt = $pdo->prepare('UPDATE showtimes SET movie_id = ?, show_date = ?, show_time = ?, hall = ?, price = ? WHERE id = ?');
                $stmt->execute([
                    $showtime['movie_id'], $showtime['show_date'], $showtime['show_time'], $showtime['hall'],
                    $showtime['price'] === '' ? null : $showtime['price'],
                    $original['id']
                ]);
            }
            set_flash('success', 'Showtime was updated.');
            header('Location: showtimes.php');
            exit;
        } catch (PDOException $ex) {
            error_log('Edit showtime failed: ' . $ex->getMessage());
            $error = 'Could not save the changes. Please try again.';
        }
    }
}

// galing sa database ay NULL ang walang price; gawing '' para sa input box
$showtime['price'] = $showtime['price'] ?? '';

$movieOptions = $pdo->query('SELECT id, title, status FROM movies ORDER BY title')->fetchAll();
$pageTitle = 'Edit showtime';
$submitLabel = 'Save changes';
require __DIR__ . '/../header.php';
?>
<div class="section-heading">
  <div><p class="eyebrow">ADMIN</p><h2>Edit showtime</h2></div>
</div>
<?php $adminPage = 'showtimes'; require __DIR__ . '/admin_nav.php'; ?>
<?php require __DIR__ . '/showtime_form.php'; ?>
<?php require __DIR__ . '/../footer.php'; ?>
