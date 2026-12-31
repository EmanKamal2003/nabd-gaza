<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // استقبال رقم الطلب بأي صيغة أُرسل بها
    $request_id = $_POST['request_id'] ?? $_POST['id'] ?? null;

    if (!$request_id) {
        echo json_encode(['status' => 'error', 'message' => 'رقم الطلب غير موجود']);
        exit;
    }

    try {
        global $conn;
        if (!isset($conn) && isset($pdo)) {
            $conn = $pdo;
        }

        // 1. حذف الاستجابات المرتبطة بهذا الطلب أولاً لتجنب خطأ المفتاح الأجنبي (Foreign Key)
        $stmt_resp = $conn->prepare("DELETE FROM donor_responses WHERE request_id = ?");
        $stmt_resp->execute([$request_id]);

        // 2. حذف طلب الدم نفسه من جدول blood_requests
        $stmt_req = $conn->prepare("DELETE FROM blood_requests WHERE id = ?");
        $stmt_req->execute([$request_id]);

        if ($stmt_req->rowCount() > 0) {
            echo json_encode(['status' => 'success', 'message' => 'تم حذف الطلب بنجاح']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'الطلب غير موجود أو تم حذفه مسبقاً']);
        }
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'خطأ في قاعدة البيانات: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'طريقة الطلب غير صالحة']);
}
?>
