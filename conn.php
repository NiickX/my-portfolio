<?php
// Database connection (XAMPP default: root, no password)
mysqli_report(MYSQLI_REPORT_OFF);

$conn = mysqli_connect("localhost", "root", "", "portfolio_registration");

if (!$conn) {
    die("Could not connect to the database. Is MySQL running in XAMPP, and did you import database.sql?");
}

mysqli_set_charset($conn, "utf8mb4");

// Safely print text in HTML
function h($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, "UTF-8");
}