<?php
// File: user/login.php
require_once '../includes/db.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } else {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Login | Ocean Voyage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body, html {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Fixed Background & Overlay */
        .page-bg {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url('https://images.unsplash.com/photo-1548574505-12caf0050b5b?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
            z-index: -2;
        }
        .page-bg::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(4, 21, 45, 0.6); /* Dark blue overlay */
            z-index: -1;
        }

        /* Bulletproof Centering Wrapper */
        .center-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background-color: #ffffff;
            border-radius: 16px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
        }

        .btn-back {
            color: #6c757d;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 20px;
        }
        .btn-back:hover { color: #343a40; }

        .brand-header { text-align: center; margin-bottom: 30px; }
        
        .icon-wrapper {
            background-color: #0d6efd;
            color: white;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 15px auto;
            box-shadow: 0 4px 10px rgba(13, 110, 253, 0.3);
        }
        
        .brand-header h3 { font-weight: 800; color: #212529; margin-bottom: 5px; }
        .brand-header p { color: #6c757d; font-size: 0.95rem; margin-bottom: 0; }

        .form-control {
            border: 1px solid #dee2e6;
            padding: 12px 15px;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        /* Password Eye Icon Styling */
        .input-group-text {
            background-color: transparent;
            border: 1px solid #dee2e6;
            border-left: none;
            border-radius: 0 8px 8px 0;
            cursor: pointer;
            color: #6c757d;
        }
        .password-input {
            border-right: none;
            border-radius: 8px 0 0 8px !important;
        }
        .password-input:focus + .input-group-text {
            border-color: #0d6efd;
        }

        .btn-login {
            background-color: #0d6efd;
            color: white;
            border: none;
            padding: 12px;
            font-weight: 700;
            font-size: 1.05rem;
            border-radius: 50rem;
            width: 100%;
            margin-top: 10px;
            transition: all 0.3s;
        }
        .btn-login:hover {
            background-color: #0b5ed7;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.4);
        }

        .register-link { text-align: center; margin-top: 25px; font-size: 0.9rem; color: #6c757d; }
        .register-link a { color: #0d6efd; font-weight: 700; text-decoration: none; }
        .register-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <!-- Background Layer -->
    <div class="page-bg"></div>

    <!-- Centering Wrapper -->
    <div class="center-wrapper">
        <div class="login-card animate__animated animate__fadeIn">
            <a href="../index.php" class="btn-back"><i class="bi bi-arrow-left"></i> Home</a>
            
            <div class="brand-header">
                <div class="icon-wrapper"><i class="bi bi-person-fill"></i></div>
                <h3>Welcome Back</h3>
                <p>Sign in to your passenger account</p>
            </div>

            <?php if($error): ?>
                <div class="alert alert-danger shadow-sm rounded-3 py-2 text-center"><i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <input type="email" name="email" class="form-control" placeholder="Email address" required>
                </div>
                
                <div class="mb-4">
                    <div class="input-group">
                        <input type="password" name="password" id="login_pass" class="form-control password-input" placeholder="Password" required>
                        <span class="input-group-text" onclick="togglePassword('login_pass', 'login_icon')">
                            <i class="bi bi-eye" id="login_icon"></i>
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn-login">Sign In</button>

                <div class="register-link">
                    Don't have an account? <a href="register.php">Register here</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("bi-eye");
                icon.classList.add("bi-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("bi-eye-slash");
                icon.classList.add("bi-eye");
            }
        }
    </script>
</body>
</html>