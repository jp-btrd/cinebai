<?php
// ============================================================
// FILE: db.php (kailangan ng lahat ng page na gumagamit ng database)
// ANO ITO: Koneksyon sa MySQL (XAMPP) at ginagawa ang variable na $pdo.
// TABLES: -
// PHP CONCEPTS: PDO, try/catch, PDO::ERRMODE_EXCEPTION, prepared statements (EMULATE_PREPARES off), error_log
// ============================================================
// Koneksyon sa MySQL gamit ang PDO.
// Iinclude ito ng mga page na kailangan ng database: require_once __DIR__ . '/db.php';
// Pagkatapos, pwede nang gamitin yung variable na $pdo.

$dbHost = 'localhost';
$dbName = 'cinebai_db';
$dbUser = 'root';
$dbPass = '';   // sa XAMPP, walang password ang root by default

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            // pag may error sa query, mag-throw ng exception (para mahuli ng try/catch)
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // yung resulta ng query ay associative array, hal. $row['username']
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // totoong prepared statements, hindi lang simulated ng PHP
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $ex) {
    // hindi pinapakita yung totoong error sa user, sa error log lang
    error_log('DB connection failed: ' . $ex->getMessage());
    http_response_code(500);
    die('Cannot connect to the database. Is MySQL running in XAMPP, and did you import schema.sql?');
}
