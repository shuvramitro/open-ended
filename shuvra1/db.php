<?php
// db.php - connects to the database (used by index.php and admin.php)

$host = 'localhost';
$dbname = 'campus_events';   // must be the same as the database name in phpMyAdmin
$username = 'root';          // XAMPP default
$password = '';              // XAMPP default is empty

// connect using PDO
$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);

// show errors if something goes wrong
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// get rows as arrays like $row['title']
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// h() makes text safe before printing it on the page (stops XSS)
function h($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}