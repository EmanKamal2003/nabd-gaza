<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'غير مسجل الدخول']);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $blood_type = mysqli_real_escape_string($conn, $_POST['blood_type']);
    $region = mysqli_real_escape_string($conn, $_POST['region']);

    $sql = "UPDATE users SET name = '$name', phone = '$phone', blood_type = '$blood_type', region = '$region' WHERE id = $user_id";

    if (mysqli_query($conn, $sql)) {
        // تحديث متغيرات الجلسة أيضاً لتبقى مطابقة
        $_SESSION['user_name'] = $name;
        $_SESSION['user_phone'] = $phone;
        
        echo json_encode(['status' => 'success', 'message' => 'تم تحديث البيانات بنجاح']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'فشل التحديث في قاعدة البيانات: ' . mysqli_error($conn)]);
    }
}
?>
