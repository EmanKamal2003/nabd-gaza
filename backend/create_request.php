<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    $hospital_name = $_POST['hospital_name'] ?? 'مستشفى ناصر العام';
    $blood_type    = $_POST['blood_type'] ?? 'O+';
    $units         = $_POST['units'] ?? 1;
    $urgency       = $_POST['urgency'] ?? 'عاجل';
    $region        = 'مدينة غزة';

    try {
        $stmt = $conn->prepare("INSERT INTO blood_requests (hospital_name, blood_type, units_required, region, urgency_level) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$hospital_name, $blood_type, $units, $region, $urgency]);

        echo json_encode(["status" => "success", "message" => "تم نشر الطلب وإضافته للقائمة بنجاح"]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => "خطأ: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "طريقة غير مسموح بها"]);
}
?>
