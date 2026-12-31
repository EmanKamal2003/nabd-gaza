<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    $stmt = $conn->query("SELECT * FROM contact_messages ORDER BY id DESC");
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'messages' => $messages
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
        'messages' => []
    ]);
}
?>
