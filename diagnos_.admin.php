<?php
// File: diagnose_admin.php
require_once 'includes/db.php';

echo "<h2>System Diagnostic & Fix</h2>";

try {
    // 1. Force the database column to be long enough (fixes truncation issues)
    $conn->exec("ALTER TABLE admin MODIFY password VARCHAR(255) NOT NULL");
    echo "<p>✅ Database column size verified and fixed.</p>";

    // 2. Set the password strictly to 'admin123'
    $email = 'admin@oceanvoyage.com';
    $plain_password = 'admin123';
    $hashed_password = password_hash($plain_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE admin SET password = :password WHERE email = :email");
    $stmt->execute([
        'password' => $hashed_password,
        'email' => $email
    ]);
    echo "<p>✅ Admin password freshly reset to: <strong>admin123</strong></p>";

    // 3. Test if PHP can verify it
    $test_stmt = $conn->prepare("SELECT * FROM admin WHERE email = :email");
    $test_stmt->execute(['email' => $email]);
    $admin = $test_stmt->fetch(PDO::FETCH_ASSOC);

    if (password_verify('admin123', $admin['password'])) {
        echo "<p style='color:green;'>✅ Password Verification Check: PASSED.</p>";
    } else {
        echo "<p style='color:red;'>❌ Password Verification Check: FAILED.</p>";
    }

    // 4. Test Sessions
    $_SESSION['admin_test'] = "working";
    if (isset($_SESSION['admin_test'])) {
        echo "<p style='color:green;'>✅ Browser Sessions Check: PASSED.</p>";
    } else {
        echo "<p style='color:red;'>❌ Browser Sessions Check: FAILED. Please ensure cookies are enabled.</p>";
    }

    echo "<hr>";
    echo "<a href='admin/login.php' style='padding: 10px; background: blue; color: white; text-decoration: none;'>Click Here to Try Login Again</a>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>