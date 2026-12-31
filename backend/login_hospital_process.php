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
            'message' => 'يرجى إدخال بيانات الدخول وكلمة المرور.'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }

    $safeIdentifier = mysqli_real_escape_string($conn, $identifier);

    // البحث عن الحساب بشرط أن يكون مطابقاً للإدخال وأن يكون نوعه مستشفى حصرياً
    $sql = "SELECT * FROM users WHERE (phone = '$safeIdentifier' OR email = '$safeIdentifier') AND user_type = 'hospital' LIMIT 1";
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
            $_SESSION['user_type'] = 'hospital';
            $_SESSION['hospital_name'] = $user['name'];

            echo json_encode([
                'status' => 'success',
                'user_type' => 'hospital',
                'redirect' => 'hospital-dashboard.html'
            ], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'كلمة المرور غير صحيحة'
            ], JSON_UNESCAPED_UNICODE);
        }
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'عذراً، هذا الحساب ليس حساب مستشفى معتمد! يرجى التأكد من البيانات أو استخدام بوابة المتبرعين.'
        ], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'طلب غير صالح'
    ], JSON_UNESCAPED_UNICODE);
}
?>