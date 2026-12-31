<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    // جلب الاستجابات وربطها بجدول users لجلب اسم ورقم المتبرع وجدول blood_requests لجلب فصيلة الطلب المطلوبة
    $stmt = $conn->query("
        SELECT dr.*, 
               u.name as donor_name, 
               u.phone as donor_phone, 
               u.blood_type as donor_blood_type,
               COALESCE(br.blood_type, u.blood_type) as blood_type,
               COALESCE(br.hospital_name, 'مستشفى ناصر العام') as hospital_name
        FROM donor_responses dr
        JOIN users u ON dr.donor_id = u.id
        LEFT JOIN blood_requests br ON dr.request_id = br.id
        ORDER BY dr.id DESC
    ");
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success', 
        'notifications' => $notifications
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error', 
        'message' => $e->getMessage(),
        'notifications' => []
    ]);
}
?>