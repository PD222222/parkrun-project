<?php // db_config.php - You might want to put this in a separate file for security

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = 'localhost';
$db = 'parkrun';
$user = 'root';
$pass = '';

function isPostSet($key)
{
    return isset($_POST[$key]) && !empty($_POST[$key]);
}

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}