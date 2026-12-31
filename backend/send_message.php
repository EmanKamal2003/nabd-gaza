<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = $_POST['fullname'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $message = $_POST['message'] ?? '';

    if (empty($fullname) || empty($phone) || empty($message)) {
        echo json_encode(['status' => 'error', 'message' => 'الرجاء تعبئة جميع الحقول المطلوبة.']);
        exit;
    }

    try {
        global $conn;
        if (!isset($conn) && isset($pdo)) {
            $conn = $pdo;
        }

        $stmt = $conn->prepare("INSERT INTO contact_messages (fullname, phone, message) VALUES (?, ?, ?)");
        $stmt->execute([$fullname, $phone, $message]);

        echo json_encode(['status' => 'success', 'message' => 'تم إرسال رسالتك بنجاح. شكراً لتواصلك معنا!']);
    } catch (Exception $e) {
        echo json_encode(['status' => 'error', 'message' => 'حدث خطأ أثناء إرسال الرسالة: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'طريقة الطلب غير صالحة.']);
}
?>