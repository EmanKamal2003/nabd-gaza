<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'غير مسجل الدخول']);
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// تأكدي أن أسماء الأعمدة مطابقة لجدول users (مثلاً region أو governorate)
$sql = "SELECT id, name, phone, email, blood_type, region, avatar, user_type FROM users WHERE id = $user_id LIMIT 1";
$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode([
        'status' => 'error',
        'message' => 'خطأ في استعلام قاعدة البيانات: ' . mysqli_error($conn)
    ]);
    exit();
}

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    if (!isset($user['region']) && isset($user['governorate'])) {
        $user['region'] = $user['governorate'];
    }
    echo json_encode([
        'status' => 'success',
        'user' => $user,
        'data' => $user
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'المستخدم غير موجود']);
}
?>