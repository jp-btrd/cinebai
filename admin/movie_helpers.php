<?php
// ============================================================
// FILE: admin/movie_helpers.php (admin, functions)
// ANO ITO: Validation ng movie at ligtas na poster upload.
// TABLES: -
// PHP CONCEPTS: $_FILES at error codes, extension whitelist, getimagesize(), random_bytes + bin2hex, move_uploaded_file, unlink, filter_var
// ============================================================
// Mga function para sa movie CRUD ng admin: validation at poster upload.
// Iinclude ito ng movie_add.php at movie_edit.php

const POSTER_MAX_SIZE = 2 * 1024 * 1024;                // 2MB ang max na laki ng poster
const POSTER_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp']; // mga extension lang na ito ang pwede

// 'Adventure · Fantasy' o 'Adventure, Fantasy' -> 'Adventure,Fantasy' (ganito ang format sa database)
function normalize_genres(string $input): string {
    $input = str_replace('·', ',', $input);   // gawing comma kung may ginamit na ·
    $clean = [];
    foreach (explode(',', $input) as $part) {
        $part = trim($part);
        if ($part !== '') $clean[] = $part;   // skip yung mga walang laman
    }
    return implode(',', $clean);
}

// chine-check yung tinype ng admin sa form. Ang balik ay [data, error]
// kung walang error, ang $error ay '' (empty)
function validate_movie_input(array $post): array {
    $data = [
        'title' => trim(get_text($post, 'title')),
        'genre' => normalize_genres(get_text($post, 'genre')),
        'runtime' => trim(get_text($post, 'runtime')),
        'description' => trim(get_text($post, 'description')),
        'price' => trim(get_text($post, 'price')),
        'trailer_url' => trim(get_text($post, 'trailer_url')),
        'status' => get_text($post, 'status') ?: 'now_showing'   // walang laman = now_showing (parang dati)
    ];

    $error = '';
    $price = filter_var($data['price'], FILTER_VALIDATE_FLOAT);   // false kung hindi number

    if ($data['title'] === '' || mb_strlen($data['title']) > 150) {
        $error = 'Title is required (max 150 characters).';
    } elseif ($data['genre'] === '' || mb_strlen($data['genre']) > 100) {
        $error = 'Genre is required (max 100 characters). Separate with commas, like Action, Comedy.';
    } elseif ($data['runtime'] === '' || mb_strlen($data['runtime']) > 20) {
        $error = 'Runtime is required, like 2h 04m (max 20 characters).';
    } elseif ($data['description'] === '' || mb_strlen($data['description']) > 2000) {
        $error = 'Description is required (max 2000 characters).';
    } elseif ($price === false || $price <= 0 || $price > 99999) {
        $error = 'Price must be a number greater than 0, like 250 or 250.50.';
    } elseif ($data['trailer_url'] !== '' && (
                strlen($data['trailer_url']) > 255
                || !filter_var($data['trailer_url'], FILTER_VALIDATE_URL)
                || !str_starts_with(strtolower($data['trailer_url']), 'http'))) {
        // http o https lang ang pwede (para walang javascript: na link)
        $error = 'Trailer link must be a valid web address starting with http:// or https://';
    } elseif (!in_array($data['status'], ['now_showing', 'coming_soon'], true)) {
        $error = 'Please choose a valid status.';
    }
    return [$data, $error];
}

// nag-aasikaso ng poster upload. Ang balik ay [filename, error]
// walang piniling file = ['', ''] (okay lang, optional ang poster)
function save_poster_upload(array $file): array {
    // walang piniling file
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['', ''];
    }
    // masyadong malaki, hinarang na mismo ng PHP (php.ini ang naglilimit nito)
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['', 'Poster is too big. Maximum is 2MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['', 'Poster upload failed. Please try again.'];
    }
    // 1) check ang laki
    if ($file['size'] > POSTER_MAX_SIZE) {
        return ['', 'Poster is too big. Maximum is 2MB.'];
    }
    // 2) check ang extension (galing sa pangalan ng file)
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, POSTER_EXTENSIONS, true)) {
        return ['', 'Poster must be a JPG, PNG, or WEBP image.'];
    }
    // 3) check kung totoong image yung laman (hindi lang pinalitan ang extension)
    if (getimagesize($file['tmp_name']) === false) {
        return ['', 'That file is not a real image.'];
    }
    // 4) random na pangalan, hindi ginagamit yung pangalan na galing sa user
    $newName = bin2hex(random_bytes(8)) . '.' . $extension;
    $target = __DIR__ . '/../images/' . $newName;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['', 'Could not save the poster. Check the images folder.'];
    }
    return [$newName, ''];
}

// binubura yung poster file sa images/ folder
function delete_poster_file(string $filename): void {
    if ($filename === '') return;
    // basename() para filename lang, walang ../ na pwedeng ipang-hack
    $path = __DIR__ . '/../images/' . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}
