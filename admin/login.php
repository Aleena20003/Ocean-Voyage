<?php
// File: admin/login.php
session_start();
require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Assuming your admin table uses 'email' and 'password'
    $stmt = $conn->prepare("SELECT * FROM admin WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    // Note: If you hardcoded admin passwords in plain text during DB creation, 
    // change password_verify to a simple == check, though hashing is recommended.
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_name'] = $admin['name'] ?? 'Administrator';
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid administrator credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Ocean Voyage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <style>
        body, html {
            height: 100%;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(rgba(0, 15, 36, 0.7), rgba(0, 15, 36, 0.9)), 
                        url('https://images.unsplash.com/photo-1599640842225-85d111c60e6b?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
        }

        /* Glassmorphism Navbar */
        .navbar-custom {
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        /* Center the Login Card */
        .auth-wrapper {
            display: flex; align-items: center; justify-content: center;
            min-height: 100vh; padding-top: 80px; 
        }
        
        .auth-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px); border-radius: 20px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5); border: none;
            overflow: hidden; position: relative;
        }

        .back-to-home {
            position: absolute; top: 20px; left: 25px;
            font-size: 0.9rem; color: #6c757d;
            text-decoration: none; font-weight: bold; transition: color 0.2s;
        }
        .back-to-home:hover { color: #dc3545; }
    </style>
</head>
<body>

    <!-- Transparent Navbar (Menu Removed) -->
    <nav class="navbar navbar-dark fixed-top navbar-custom py-3">
      <div class="container-fluid px-4">
        <a class="navbar-brand fw-bold fs-3 text-uppercase" href="../index.php">
            <i class="bi bi-water"></i> Ocean Voyage
        </a>
      </div>
    </nav>

    <!-- Login Form Area -->
    <div class="container auth-wrapper">
        <div class="col-md-6 col-lg-4">
            <div class="card auth-card p-4 p-md-5 animate__animated animate__fadeInUp">
                
                <a href="../index.php" class="back-to-home">
                    <i class="bi bi-arrow-left me-1"></i> Home
                </a>

                <div class="text-center mb-4 mt-3">
                    <div class="bg-danger text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow" style="width: 70px; height: 70px; font-size: 2rem;">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <h2 class="fw-bold text-dark">System Admin</h2>
                    <p class="text-muted">Master control portal access</p>
                </div>
                
                <?php if($error): ?>
                    <div class="alert alert-danger py-2 text-center shadow-sm"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-floating mb-3">
                        <input type="email" class="form-control" id="email" name="email" placeholder="admin@system.com" required>
                        <label for="email">Admin Email</label>
                    </div>
                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                        <label for="password">Security Key (Password)</label>
                    </div>
                    <button type="submit" class="btn btn-danger btn-lg w-100 fw-bold shadow-sm rounded-pill mb-2">Authorize Access</button>
                </form>
                
                <!-- Notice no registration link, as admins should be internal only -->
                <div class="text-center mt-4">
                    <small class="text-muted"><i class="bi bi-lock-fill"></i> Secured Connection</small>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>