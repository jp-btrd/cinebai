<?php
// ============================================================
// FILE: admin/showtime_helpers.php (admin, functions)
// ANO ITO: Validation ng showtime (movie, petsa, oras, hall, presyo, hall clash) at pagbilang ng bookings.
// TABLES: movies, showtimes, bookings
// PHP CONCEPTS: DateTime::createFromFormat, preg_match, in_array(strict), prepared COUNT(*), returns [$data, $error]
// ============================================================
// Mga function para sa showtime CRUD ng admin: validation at pagbilang ng bookings.
// Iinclude ito ng showtime_add.php, showtime_edit.php at showtime_delete.php

// kinukuha ang text galing sa $_POST (tinatrim). Kung wala o hindi text (hal. array na galing sa hacker), ''
// ang get_text() sa includes.php ang gumagawa ng pag-check, trim na lang ang dagdag dito
function post_text(array $post, string $key): string {
    return trim(get_text($post, $key));
}

// chine-check yung tinype ng admin. Ang balik ay [data, error]
// $ignoreId: sa edit, ang id ng showtime na ine-edit, para hindi niya makabangga ang sarili niya
// $keepDate: sa edit, yung dating petsa ng showtime. Kung hindi binago ang petsa, hindi na
//            ichecheck kung lumipas na, para pwede pa ring baguhin ang presyo ng lumang showtime
function validate_showtime_input(PDO $pdo, array $post, ?string $keepDate = null, ?int $ignoreId = null): array {
    $data = [
        'movie_id'  => post_text($post, 'movie_id'),
        'show_date' => post_text($post, 'show_date'),
        'show_time' => post_text($post, 'show_time'),
        'hall'      => post_text($post, 'hall'),
        'price'     => post_text($post, 'price')
    ];

    // 1) movie: dapat number AT dapat existing sa database
    $movieId = filter_var($data['movie_id'], FILTER_VALIDATE_INT);
    if ($movieId === false) {
        return [$data, 'Please choose a movie.'];
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM movies WHERE id = ?');
    $stmt->execute([$movieId]);
    if ((int)$stmt->fetchColumn() === 0) {
        return [$data, 'That movie does not exist.'];
    }

    // 2) petsa: tamang format (YYYY-MM-DD) at totoong petsa, hindi lumipas
    // createFromFormat + format() ulit: pag 2026-02-31, magiging ibang petsa kaya hindi magtutugma
    $date = DateTime::createFromFormat('!Y-m-d', $data['show_date']);
    if (!$date || $date->format('Y-m-d') !== $data['show_date']) {
        return [$data, 'Please choose a valid date.'];
    }
    // petsa ngayon galing sa MySQL, para pareho sa NOW() na ginagamit sa booking check
    $today = (string)$pdo->query('SELECT CURDATE()')->fetchColumn();
    $dateUnchanged = ($keepDate !== null && $data['show_date'] === $keepDate);
    if ($data['show_date'] < $today && !$dateUnchanged) {   // YYYY-MM-DD kaya pwede ikumpara bilang text
        return [$data, 'The date cannot be in the past.'];
    }

    // 3) oras: HH:MM (24-hour) lang, hal. 15:30. Gagawing 15:30:00 pag sinave
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $data['show_time'])) {
        return [$data, 'Please choose a valid time.'];
    }
    $data['show_time'] = substr($data['show_time'], 0, 5) . ':00';

    // 4) hall: dapat nasa listahan ng HALLS
    if (!in_array($data['hall'], HALLS, true)) {
        return [$data, 'Please choose a valid hall.'];
    }

    // 5) hall clash: bawal kung may ibang showtime na nasa parehong hall, petsa at oras
    // (sa edit, hindi isasama yung showtime na ine-edit)
    $sql = 'SELECT COUNT(*) FROM showtimes WHERE hall = ? AND show_date = ? AND show_time = ?';
    $params = [$data['hall'], $data['show_date'], $data['show_time']];
    if ($ignoreId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $ignoreId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ((int)$stmt->fetchColumn() > 0) {
        return [$data, 'That hall is already booked at that date and time.'];
    }

    // 6) presyo: walang laman (gagamitin ang price ng movie) O number na higit sa 0
    if ($data['price'] !== '') {
        $price = filter_var($data['price'], FILTER_VALIDATE_FLOAT);
        if ($price === false || $price <= 0 || $price > 99999) {
            return [$data, 'Price must be empty or a number greater than 0, like 250 or 250.50.'];
        }
    }
    return [$data, ''];
}

// ilang booking (pati cancelled, kasi nananatili ang history) ang nakadikit sa showtime
function count_showtime_bookings(PDO $pdo, int $showtimeId): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE showtime_id = ?');
    $stmt->execute([$showtimeId]);
    return (int)$stmt->fetchColumn();
}
