<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') ?: "";
$db   = getenv('DB_NAME') ?: "rentmap";
$port = (int)(getenv('DB_PORT') ?: 3306);

$conn = mysqli_init();
if ($host !== "localhost") {
    mysqli_ssl_set($conn, NULL, NULL, NULL, NULL, NULL);
    $ok = mysqli_real_connect($conn, $host, $user, $pass, $db, $port, NULL, MYSQLI_CLIENT_SSL);
} else {
    $ok = mysqli_real_connect($conn, $host, $user, $pass, $db, $port);
}

if (!$ok) {
    die("Kết nối CSDL thất bại: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");
?>