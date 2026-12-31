<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

$request_id = $_GET['request_id'] ?? 0;

if (!$request_id) {
    echo json_encode(['status' => 'error', 'message' => 'رقم الطلب غير محدد', 'donors' => []]);
    exit;
}

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    // جلب بيانات المتبرعين من جدول users المربوط بجدول donor_responses
    $stmt = $conn->prepare("
        SELECT u.name AS fullname, u.phone, u.blood_type, dr.created_at
        FROM donor_responses dr
        JOIN users u ON dr.donor_id = u.id
        WHERE dr.request_id = ?
        ORDER BY dr.id DESC
    ");
    $stmt->execute([$request_id]);
    $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'donors' => $donors]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage(), 'donors' => []]);
}
?>
