<?php
$host = 'localhost';
$dbname = 'nabd_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // تم الاتصال بنجاح
} catch (PDOException $e) {
    die(json_encode(["status" => "error", "message" => "فشل الاتصال بقاعدة البيانات: " . $e->getMessage()]));
}
?>
