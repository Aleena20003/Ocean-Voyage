<?php
// File: fix_admin.php
require_once 'includes/db.php';

$email = 'admin@oceanvoyage.com';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

try {
    // Update the password in the database for the admin
    $stmt = $conn->prepare("UPDATE admin SET password = :password WHERE email = :email");
    $stmt->execute([
        'password' => $hashed_password,
        'email' => $email
    ]);
    
    echo "<h3>Success!</h3>";
    echo "<p>The Admin password has been securely reset.</p>";
    echo "<p>You can now log in with:</p>";
    echo "<ul><li><b>Email:</b> admin@oceanvoyage.com</li><li><b>Password:</b> admin123</li></ul>";
    echo "<a href='admin/login.php'>Go to Admin Login</a>";
    
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>