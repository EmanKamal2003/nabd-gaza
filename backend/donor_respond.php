<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

// التحقق من أن المستخدم مسجل الدخول كمتبرع
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "يجب تسجيل الدخول أولاً"]);
    exit;
}

$donor_id = $_SESSION['user_id'];
$request_id = $_POST['request_id'] ?? 0;

if (empty($request_id)) {
    echo json_encode(["status" => "error", "message" => "رقم الطلب غير متوفر"]);
    exit;
}

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    // التحقق هل استجاب مسبقاً لنفس الطلب
    $stmt_check = $conn->prepare("SELECT id FROM donor_responses WHERE donor_id = ? AND request_id = ?");
    $stmt_check->execute([$donor_id, $request_id]);
    if ($stmt_check->rowCount() > 0) {
        echo json_encode(["status" => "error", "message" => "لقد قمت بالاستجابة لهذا الطلب مسبقاً"]);
        exit;
    }

    // تسجيل الاستجابة في القاعدة
    $stmt = $conn->prepare("INSERT INTO donor_responses (donor_id, request_id, created_at) VALUES (?, ?, NOW())");
    $stmt->execute([$donor_id, $request_id]);

    echo json_encode(["status" => "success", "message" => "تم تسجيل استجابتك بنجاح"]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
