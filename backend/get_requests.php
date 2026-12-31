<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    $stmt = $conn->query("SELECT * FROM blood_requests ORDER BY id DESC");
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $usersStmt = $conn->query("SELECT name, region FROM users WHERE user_type = 'hospital'");
    $hospitals = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

    $hospitalRegions = [];
    foreach ($hospitals as $h) {
        $key = trim((string)($h['name'] ?? ''));
        if ($key !== '' && !empty(trim((string)($h['region'] ?? '')))) {
            $hospitalRegions[$key] = trim($h['region']);
        }
    }

    foreach ($requests as &$req) {
        $hName = trim((string)($req['hospital_name'] ?? ''));
        if ($hName !== '' && isset($hospitalRegions[$hName])) {
            $req['region'] = $hospitalRegions[$hName];
        } elseif (!empty(trim((string)($req['region'] ?? '')))) {
            $req['region'] = trim($req['region']);
        } else {
            $req['region'] = 'خان يونس';
        }
    }

    echo json_encode([
        'status' => 'success',
        'requests' => $requests
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'requests' => []
    ]);
}
?>