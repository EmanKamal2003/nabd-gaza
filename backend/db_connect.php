<?php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "nabd_db"; // اسم قاعدة البيانات لديكِ

$conn = mysqli_connect($host, $user, $password, $dbname);

if (!$conn) {
    die("فشل الاتصال بقاعدة البيانات: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8");
?>
