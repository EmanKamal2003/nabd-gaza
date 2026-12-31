<?php
include 'db_connect.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status' => 'error',
        'message' => 'طلب غير صالح'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$fullname = isset($_POST['fullname']) ? mysqli_real_escape_string($conn, trim($_POST['fullname'])) : '';
$phone = isset($_POST['phone']) ? mysqli_real_escape_string($conn, trim($_POST['phone'])) : '';
$password = isset($_POST['password']) ? mysqli_real_escape_string($conn, $_POST['password']) : '';
$blood_type = isset($_POST['blood_type']) ? mysqli_real_escape_string($conn, trim($_POST['blood_type'])) : '';
$governorate = isset($_POST['governorate']) ? mysqli_real_escape_string($conn, trim($_POST['governorate'])) : '';

if ($fullname === '' || $phone === '' || $password === '') {
    echo json_encode([
        'status' => 'error',
        'message' => 'يرجى تعبئة الاسم ورقم الهاتف وكلمة المرور.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// تحديد نوع الحساب بناءً على الاسم أو الاختيار
$user_type = 'donor';
if (
    (isset($_POST['account_type']) && $_POST['account_type'] === 'hospital') ||
    strpos($fullname, 'مستشفى') !== false ||
    strpos($fullname, 'مركز') !== false
) {
    $user_type = 'hospital';
}

// التحقق إن كان رقم الهاتف مسجلاً مسبقاً
$check_phone = "SELECT id FROM users WHERE phone = '$phone' LIMIT 1";
$check_res = mysqli_query($conn, $check_phone);

if ($check_res && mysqli_num_rows($check_res) > 0) {
    echo json_encode([
        'status' => 'error',
        'message' => 'رقم الهاتف مسجل مسبقاً! يرجى استخدام رقم هاتف آخر أو تسجيل الدخول.'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

$sql = "INSERT INTO users (name, phone, blood_type, region, user_type, password)
        VALUES ('$fullname', '$phone', '$blood_type', '$governorate', '$user_type', '$password')";

if (mysqli_query($conn, $sql)) {
    echo json_encode([
        'status' => 'success',
        'message' => 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول.'
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'حدث خطأ أثناء إنشاء الحساب: ' . mysqli_error($conn)
    ], JSON_UNESCAPED_UNICODE);
}
?>