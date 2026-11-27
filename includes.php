<?php
// ============================================================
// FILE: includes.php (shared functions ng buong system)
// ANO ITO: Mga function na ginagamit ng maraming page: session, login guards, CSRF, discount, flash message, seat rules, cancel booking.
// TABLES: users, movies, showtimes, bookings, booking_seats
// PHP CONCEPTS: sessions, cookies, type hints, htmlspecialchars, hash_equals, random_bytes, PDO transaction (cancel_booking), const
// ============================================================
// Shared helpers for the movie ticket demo.
// start ng session, dito rin yung settings ng session cookie
function start_app_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

// settings ng cookie, ginagamit sa login at logout
function cookie_options(int $expires): array {
    return [
        'expires' => $expires,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ];
}

// pang-linis ng text bago i-print sa page
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ligtas na pagkuha ng TEXT galing sa $_GET, $_POST o $_COOKIE. Gamitin ito sa halip na $_GET['q'] ?? ''
// pag ?q[]=x ang pinadala, array ang laman at magka-TypeError ang trim() sa PHP 8.
// kaya dito: kung wala o hindi string ang value, ''. HINDI niya tinatrim, para magamit din sa password
// (ang mga page na kailangan ng trim: trim(get_text($_GET, 'q')))
function get_text(array $src, string $key): string {
    return (isset($src[$key]) && is_string($src[$key])) ? $src[$key] : '';
}

// ------------------------------------------------------------
// CSRF TOKEN: proteksyon laban sa pekeng form galing sa ibang website.
// Pag nagbukas ka ng page na may form, gagawa tayo ng random na token at itatago sa session.
// Isasama ng form ang token na iyon. Pag nag-submit, ikukumpara natin ang token ng form sa token sa session.
// Ang ibang website ay hindi makikita ang token mo, kaya hindi nila magagaya ang form mo.
// ------------------------------------------------------------

// kunin ang token ng session na ito (gagawa muna kung wala pa)
function csrf_token(): string {
    start_app_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));   // 64 characters na random
    }
    return $_SESSION['csrf_token'];
}

// ilagay ito sa loob ng bawat POST form: isulat lang ang csrf_field() sa loob ng php echo tag
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// tama ba yung token na ipinadala ng form? hash_equals = ligtas na paghahambing ng dalawang text
function csrf_valid(): bool {
    start_app_session();
    $sent = get_text($_POST, 'csrf_token');
    return $sent !== '' && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

// para sa mga POST handler: pag mali ang token, flash message tapos balik sa $redirectTo, walang nasave
function require_csrf(string $redirectTo): void {
    if (!csrf_valid()) {
        set_flash('error', 'Your form expired or was invalid. Please try again.');
        header('Location: ' . $redirectTo);
        exit;
    }
}

// pag hindi pa naka-login, balik sa login page
// $basePath ay '' para sa mga page sa main folder, at '../' para sa mga page sa admin/ folder
// BAGO (Phase 5): binabasa ulit sa DATABASE ang username, category at role ng user sa bawat page,
// kaya laging tugma ang discount at ang nakikita sa nav, kahit binago ng admin habang naka-login siya
function require_login(PDO $pdo, string $basePath = ''): void {
    start_app_session();
    if (empty($_SESSION['user'])) {
        header('Location: ' . $basePath . 'login.php');
        exit;
    }

    // isang prepared query lang (yung ? ay placeholder para safe sa SQL injection)
    $stmt = $pdo->prepare('SELECT username, email, category, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user']['id'] ?? 0]);
    $row = $stmt->fetch();

    if (!$row) {
        // wala na sa database yung account (nabura), i-logout na
        header('Location: ' . $basePath . 'logout.php');
        exit;
    }

    // i-update ang session para laging tugma sa database
    $_SESSION['user']['username'] = $row['username'];
    $_SESSION['user']['email'] = $row['email'];
    $_SESSION['user']['category'] = $row['category'];
    $_SESSION['user']['role'] = $row['role'];
}

// para sa admin pages lang: kailangan naka-login AT role ay admin
// yung require_login() na ang nagre-refresh ng role mula sa DATABASE, kaya pag na-demote ang admin, wala na agad siyang access
function require_admin(PDO $pdo, string $basePath = ''): void {
    require_login($pdo, $basePath);   // unahin muna kung naka-login (kasama na dun ang pag-refresh ng role)

    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        // naka-login pero hindi admin, ibalik sa movies page
        header('Location: ' . $basePath . 'movies.php');
        exit;
    }
}

// saan pupunta pagkatapos mag-login: admin sa dashboard, user sa movies
function home_page_for_role(string $role): string {
    return $role === 'admin' ? 'admin/dashboard.php' : 'movies.php';
}

// lahat ng category at ang label nila. Ginagamit ng dropdown ng admin at ng validation
function category_labels(): array {
    return [
        'regular' => 'Regular customer',
        'student' => 'Student',
        'pwd' => 'PWD',
        'senior' => 'Senior citizen'
    ];
}

// pinapalitan yung category ng mas maayos na text, like 'pwd' naging 'PWD'
function category_label(string $category): string {
    return category_labels()[$category] ?? 'Regular customer';
}

// 20% discount para sa student, PWD at senior. wala para sa mga regular
function discount_percent(string $category): int {
    return in_array($category, ['student', 'pwd', 'senior'], true) ? 20 : 0;
}

// pagcompute yung price pagkatapos ng applied discount
function discounted_price(float|int $price, string $category): float {
    return round($price * (1 - discount_percent($category) / 100), 2);
}

// message na lalabas sa susunod na page (pagkatapos ng redirect). $type ay 'success' o 'error'
function set_flash(string $type, string $message): void {
    start_app_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// ipinapakita yung flash message tapos binubura agad para isang beses lang lumabas
function show_flash(): void {
    start_app_session();
    if (empty($_SESSION['flash'])) return;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<div class="alert ' . e($flash['type']) . '">' . e($flash['message']) . '</div>';
}

// kulay ng poster pag walang uploaded na poster (paiba-iba depende sa id ng movie)
function poster_theme(int $id): string {
    $themes = ['poster-lilac', 'poster-blue', 'poster-pink', 'poster-green', 'poster-dark', 'poster-orange'];
    return $themes[$id % count($themes)];   // % ay remainder, kaya laging pasok sa 0-5
}

// 'Adventure,Fantasy' sa database -> 'Adventure · Fantasy' sa page
function genre_label(string $genre): string {
    return str_replace(',', ' · ', $genre);
}

// kinukuha lahat ng genre na ginagamit ng mga movie (walang doble) para sa filter dropdown
function get_all_genres(PDO $pdo): array {
    $genres = [];
    foreach ($pdo->query('SELECT genre FROM movies')->fetchAll() as $row) {
        foreach (explode(',', $row['genre']) as $genre) {
            $genre = trim($genre);
            if ($genre !== '') $genres[$genre] = $genre;   // key = genre, kaya walang doble
        }
    }
    ksort($genres);   // alphabetical
    return array_values($genres);
}

// ============================================================
// PHASE 3: showtimes, seats, booking at cancel
// ============================================================

// mga hall na pwedeng piliin sa admin showtime form
const HALLS = ['Cinema 1', 'Cinema 2', 'Cinema 3'];
// ang seat grid: rows A-E, columns 1-8 (kaya 40 seats bawat showtime)
const SEAT_ROWS = ['A', 'B', 'C', 'D', 'E'];
const SEAT_COLUMNS = 8;
const MAX_SEATS_PER_BOOKING = 10;

// 'Mon, Dec 1 · 3:30 PM' mula sa show_date at show_time ng database
function format_showtime(string $date, string $time): string {
    return date('D, M j', strtotime($date)) . ' · ' . date('g:i A', strtotime($time));
}

// lahat ng totoong seat code sa grid: A1, A2, ... E8
function all_seat_codes(): array {
    $codes = [];
    foreach (SEAT_ROWS as $row) {
        for ($n = 1; $n <= SEAT_COLUMNS; $n++) {
            $codes[] = $row . $n;
        }
    }
    return $codes;
}

// chine-check yung seats na galing sa form. Ang balik ay [seats, error]
// kung okay ang lahat, ang $error ay '' at ang $seats ay malinis at naka-ayos na
function validate_seats($raw): array {
    // dapat array (seats[] sa form). Kung string o wala, hindi valid
    if (!is_array($raw) || count($raw) < 1) {
        return [[], 'Please choose at least 1 seat.'];
    }
    if (count($raw) > MAX_SEATS_PER_BOOKING) {
        return [[], 'You can book up to ' . MAX_SEATS_PER_BOOKING . ' seats at a time.'];
    }

    $valid = all_seat_codes();
    $seats = [];
    foreach ($raw as $seat) {
        if (!is_string($seat)) {
            return [[], 'Invalid seat selection.'];
        }
        $seat = strtoupper(trim($seat));
        if (!in_array($seat, $valid, true)) {
            return [[], 'Invalid seat selected. Please choose from the seat map.'];
        }
        if (in_array($seat, $seats, true)) {
            return [[], 'Your selection has a duplicate seat. Please try again.'];
        }
        $seats[] = $seat;
    }
    sort($seats, SORT_NATURAL);   // A1, A2, ... B1 (natural order, hindi A10 bago A2)
    return [$seats, ''];
}

// isang showtime kasama ang info ng movie niya. false kung walang nahanap
// is_future ay kinukuwenta ng MySQL (TIMESTAMP = petsa + oras, tapos ikumpara sa NOW())
function get_showtime(PDO $pdo, int $showtimeId) {
    $stmt = $pdo->prepare(
        'SELECT s.*, m.title, m.poster, m.status AS movie_status, m.price AS movie_price,
                (TIMESTAMP(s.show_date, s.show_time) > NOW()) AS is_future
         FROM showtimes s
         JOIN movies m ON m.id = s.movie_id
         WHERE s.id = ?'
    );
    $stmt->execute([$showtimeId]);
    return $stmt->fetch();
}

// ANG RULE SA BOOKING: now_showing ang movie AT hindi pa lumilipas ang showtime
// ito ang tinatawag sa booking page at ulit sa pag-submit ng form (server-side)
function showtime_is_bookable(array $showtime): bool {
    return $showtime['movie_status'] === 'now_showing' && !empty($showtime['is_future']);
}

// presyo ng ticket bago ang discount: price ng showtime kung meron, kung wala, price ng movie
function showtime_base_price(array $showtime): float {
    if ($showtime['price'] !== null && $showtime['price'] !== '') {
        return (float)$showtime['price'];
    }
    return (float)$showtime['movie_price'];
}

// mga seat na kinuha na sa isang showtime (confirmed lang ang nasa booking_seats,
// kasi binubura ang seats pag na-cancel ang booking)
function get_taken_seats(PDO $pdo, int $showtimeId): array {
    $stmt = $pdo->prepare('SELECT seat_code FROM booking_seats WHERE showtime_id = ?');
    $stmt->execute([$showtimeId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);   // listahan ng text lang, hindi array of arrays
}

// 8 characters na random na reference, hal. 'A3F09C1B'
function make_booking_reference(): string {
    return strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
}

// I-CANCEL ANG BOOKING. Isang function lang para magamit ng admin (Phase 3), at ng user (Phase 5)
// - buburahin ang mga row sa booking_seats (para pwede nang i-book ulit yung mga seat,
//   kasi UNIQUE(showtime_id, seat_code) ang pipigil kung hindi buburahin)
// - gagawing 'cancelled' ang bookings.status. HINDI buburahin ang bookings row (history)
// $userId: ilagay ito sa Phase 5 para sariling booking lang ng user ang ma-cancel.
//          NULL = admin, kahit sino ay pwede
// Ang balik ay [success (true/false), message]
function cancel_booking(PDO $pdo, int $bookingId, ?int $userId = null): array {
    try {
        $pdo->beginTransaction();

        // FOR UPDATE = i-lock muna ang row, para hindi magka-double cancel kung sabay na pinindot
        $sql = 'SELECT id, reference, status FROM bookings WHERE id = ?';
        $params = [$bookingId];
        if ($userId !== null) {
            $sql .= ' AND user_id = ?';
            $params[] = $userId;
        }
        $stmt = $pdo->prepare($sql . ' FOR UPDATE');
        $stmt->execute($params);
        $booking = $stmt->fetch();

        if (!$booking) {
            $pdo->rollBack();
            return [false, 'Booking not found.'];
        }
        if ($booking['status'] === 'cancelled') {
            $pdo->rollBack();
            return [false, 'Booking ' . $booking['reference'] . ' is already cancelled.'];
        }

        $stmt = $pdo->prepare('DELETE FROM booking_seats WHERE booking_id = ?');
        $stmt->execute([$booking['id']]);

        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$booking['id']]);

        $pdo->commit();   // sabay na na-save ang dalawa, o wala talaga
        return [true, 'Booking ' . $booking['reference'] . ' was cancelled. Its seats are free again.'];
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Cancel booking failed: ' . $ex->getMessage());
        return [false, 'Could not cancel the booking. Please try again.'];
    }
}
