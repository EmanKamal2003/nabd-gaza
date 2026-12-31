<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'غير مسجل الدخول']);
    exit();
}

$user_id = $_SESSION['user_id'];

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
    $file = $_FILES['avatar'];
    $filename = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    
    // استخراج امتداد الملف وتحويله لحروف صغيرة
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    // 1. التحقق من الامتدادات المسموح بها فقط (صور حقيقية)
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed_extensions)) {
        echo json_encode(['status' => 'error', 'message' => 'عذراً، مسموح فقط برفع الصور بالامتدادات التالية: JPG, JPEG, PNG, WEBP']);
        exit();
    }
    
    // 2. التحقق من حجم الصورة (ألا يتجاوز 2 ميجابايت لحماية مساحة السيرفر)
    $max_size = 2 * 1024 * 1024; // 2 ميجابايت
    if ($file_size > $max_size) {
        echo json_encode(['status' => 'error', 'message' => 'حجم الصورة كبير جداً، الحد الأقصى المسموح به هو 2 ميجابايت']);
        exit();
    }
    
    // تسمية فريدة وآمنة للملف
    $new_filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
    $target_dir = '../uploads/';
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $target_file = $target_dir . $new_filename;
    $db_path = 'uploads/' . $new_filename;

    if (move_uploaded_file($file_tmp, $target_file)) {
        // تحديث مسار الصورة في قاعدة البيانات
        $sql = "UPDATE users SET avatar = '$db_path' WHERE id = $user_id";
        if (mysqli_query($conn, $sql)) {
            $_SESSION['user_avatar'] = $db_path;
            echo json_encode(['status' => 'success', 'path' => $db_path]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'فشل التحديث في قاعدة البيانات']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'فشل نقل الملف إلى مجلد السيرفر']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'لم يتم اختيار صورة أو حدث خطأ أثناء الرفع']);
}
?>
