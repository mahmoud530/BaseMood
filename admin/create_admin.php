<?php
// create_admin.php - استخدمه مرة واحدة ثم احذفه!
require_once '../include/connection.php';

// ====== بياناتك هنا ======
$username = 'admin';           // اسم المستخدم
$email = 'admin@basemood.com'; // البريد الإلكتروني
$password = 'admin123';        // كلمة السر اللي عايزها
$full_name = 'Admin User';     // الاسم الكامل
$role = 'super_admin';         // الدور (super_admin / admin)
// ==========================

// Hash كلمة السر
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare("
        INSERT INTO admins (username, email, password, full_name, role, is_active) 
        VALUES (?, ?, ?, ?, ?, 1)
    ");
    
    $result = $stmt->execute([$username, $email, $hashed_password, $full_name, $role]);
    
    if ($result) {
        echo "<h2 style='color: green;'>✅ Admin created successfully!</h2>";
        echo "<p><strong>Username:</strong> {$username}</p>";
        echo "<p><strong>Email:</strong> {$email}</p>";
        echo "<p><strong>Password:</strong> {$password}</p>";
        echo "<p><a href='login.php'>Go to Login</a></p>";
        echo "<hr>";
        echo "<p style='color: red;'><strong>⚠️ IMPORTANT: Delete this file (create_admin.php) now!</strong></p>";
    } else {
        echo "<h2 style='color: red;'>❌ Error creating admin</h2>";
    }
    
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        echo "<h2 style='color: orange;'>⚠️ Username or Email already exists</h2>";
    } else {
        echo "<h2 style='color: red;'>❌ Error: " . $e->getMessage() . "</h2>";
    }
}
?>



