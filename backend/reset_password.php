<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'db.php';

try {
    global $conn;
    if (!isset($conn) && isset($pdo)) {
        $conn = $pdo;
    }

    $identifier = trim($_POST['identifier'] ?? '');
    $newPassword = trim($_POST['new_password'] ?? '');
    $userType = trim($_POST['user_type'] ?? 'donor');

    if ($identifier === '' || $newPassword === '') {
        echo json_encode([
            'status' => 'error',
            'message' => 'يرجى إدخال رقم الهاتف أو البريد الإلكتروني وكلمة المرور الجديدة.'
        ]);
        exit;
    }

    // البحث عن الحساب حسب الهاتف أو البريد الإلكتروني ونوع الحساب
    $stmt = $conn->prepare("SELECT id FROM users WHERE (phone = :id OR email = :id) AND user_type = :type LIMIT 1");
    $stmt->execute([
        ':id' => $identifier,
        ':type' => $userType
    ]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode([
            'status' => 'error',
            'message' => 'لم يتم العثور على حساب مطابق بهذه البيانات.'
        ]);
        exit;
    }

    // تحديث كلمة المرور في قاعدة البيانات
    $updateStmt = $conn->prepare("UPDATE users SET password = :pass WHERE id = :uid");
    $updateStmt->execute([
        ':pass' => $newPassword,
        ':uid' => $user['id']
    ]);

    echo json_encode([
        'status' => 'success',
        'message' => 'تم تحديث كلمة المرور بنجاح، يمكنك تسجيل الدخول الآن.'
    ]);
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'حدث خطأ في السيرفر: ' . $e->getMessage()
    ]);
}
?>