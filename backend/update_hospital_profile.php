<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "يجب تسجيل الدخول أولاً"]);
    exit;
}

$user_id = $_SESSION['user_id'];
$hospital_name = $_POST['hospital_name'] ?? '';
$phone = $_POST['phone'] ?? '';
$region = $_POST['region'] ?? '';

if (empty($hospital_name) || empty($phone) || empty($region)) {
    echo json_encode(["status" => "error", "message" => "الرجاء تعبئة جميع الحقول المطلوبة"]);
    exit;
}

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    // تحديث البيانات في جدول المستخدمين (حيث أن حساب المستشفى مخزن في جدول users)
    $stmt = $conn->prepare("UPDATE users SET name = ?, phone = ?, region = ? WHERE id = ?");
    $stmt->execute([$hospital_name, $phone, $region, $user_id]);

    echo json_encode(["status" => "success", "message" => "تم تحديث بيانات المستشفى بنجاح"]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
