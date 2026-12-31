<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    $hospital_id = $_SESSION['user_id'] ?? 1;

    // جلب اسم المستشفى وبياناته الحقيقية من جدول users
    $hospital_name = "مستشفى ناصر العام";
    try {
        $stmt_h = $conn->prepare("SELECT name, phone, region FROM users WHERE id = ?");
        $stmt_h->execute([$hospital_id]);
        $h_data = $stmt_h->fetch(PDO::FETCH_ASSOC);
        if ($h_data && !empty($h_data['name'])) {
            $hospital_name = $h_data['name'];
        }
    } catch (Exception $ex) {
        // الاعتماد على الاسم الافتراضي في حال حدوث خطأ
    }

    // 1. جلب إحصائيات الطلبات النشطة وإجمالي الوحدات
    $stmt_req = $conn->query("SELECT COUNT(*) as active_count, SUM(units_required) as total_units FROM blood_requests");
    $stats_req = $stmt_req->fetch(PDO::FETCH_ASSOC);

    // 2. جلب إجمالي عدد الاستجابات الفريدة للمتبرعين
    $stmt_resp = $conn->query("SELECT COUNT(DISTINCT donor_id) as total_responses FROM donor_responses");
    $stats_resp = $stmt_resp->fetch(PDO::FETCH_ASSOC);

    // 3. جلب جميع طلبات الدم مع حساب عدد المتبرعين الفعلي لكل طلب (responses_count)
    $stmt_list = $conn->prepare("
        SELECT r.*, 
        (SELECT COUNT(*) FROM donor_responses dr WHERE dr.request_id = r.id) AS responses_count 
        FROM blood_requests r 
        ORDER BY r.id DESC
    ");
    $stmt_list->execute();
    $requests = $stmt_list->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'hospital' => [
            'hospital_name' => $hospital_name
        ],
        'stats' => [
            'active_requests' => $stats_req['active_count'] ?? count($requests),
            'total_units' => $stats_req['total_units'] ?? 0,
            'total_responses' => $stats_resp['total_responses'] ?? 0
        ],
        'requests' => $requests
    ]);
} catch (Exception $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
