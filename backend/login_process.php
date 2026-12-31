<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = isset($_POST['identifier']) ? trim($_POST['identifier']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if ($identifier === '' || $password === '') {
        echo json_encode([
            'status' => 'error',
            'message' => 'يرجى إدخال رقم الهاتف وكلمة المرور.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $safeIdentifier = mysqli_real_escape_string($conn, $identifier);

    // البحث عن حساب المتبرع
    $sql = "SELECT * FROM users WHERE (phone = '$safeIdentifier' OR email = '$safeIdentifier') AND user_type = 'donor' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        echo json_encode([
            'status' => 'error',
            'message' => 'خطأ في استعلام قاعدة البيانات: ' . mysqli_error($conn)
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_type'] = 'donor';
            $_SESSION['user_name'] = $user['name'];

            echo json_encode([
                'status' => 'success',
                'user_type' => 'donor',
                'redirect' => 'donor-dashboard.html'
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'كلمة المرور غير صحيحة.'
            ], JSON_UNESCAPED_UNICODE);
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'بيانات المتبرع غير موجودة، يرجى التأكد من الرقم أو إنشاء حساب جديد.'
        ], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'طلب غير صالح'
    ], JSON_UNESCAPED_UNICODE);
}
?>