<?php
// File: ship/login.php
require_once '../includes/db.php';

// If already logged in, redirect to dashboard
if (isset($_SESSION['operator_id'])) {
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
            $stmt = $conn->prepare("SELECT * FROM ship_operators WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $operator = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($operator && password_verify($password, $operator['password'])) {
                
                // Check if the Admin has approved them yet!
                $status = strtolower($operator['approval_status'] ?? 'pending');
                
                if ($status === 'approved') {
                    $_SESSION['operator_id'] = $operator['operator_id'] ?? $operator['id'];
                    header("Location: dashboard.php");
                    exit();
                } elseif ($status === 'rejected') {
                    $error = "Your partner application was rejected. Please contact support.";
                } else {
                    $error = "Your account is currently pending Admin verification. Please check back later.";
                }
                
            } else {
                $error = "Invalid email address or password.";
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
    <title>Operator Login | Ocean Voyage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <style>
        body {
            /* Blurred background effect matching the registration page */
            background: url('https://images.unsplash.com/photo-1548574505-12caf0050b5b?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            position: relative;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(8px);
            z-index: 0;
        }

        .login-container {
            position: relative;
            z-index: 1;
            background-color: #ffffff;
            border-radius: 24px;
            padding: 40px 50px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }

        .btn-back { position: absolute; top: 20px; left: 25px; color: #6c757d; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .btn-back:hover { color: #343a40; }

        .brand-header {
            text-align: center;
            margin-bottom: 30px;
            margin-top: 15px;
        }
        .brand-header h2 {
            color: #0d6efd;
            font-weight: 800;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 5px;
        }
        .brand-header p {
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 0;
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #495057;
            margin-bottom: 6px;
        }

        /* Soft Grey Inputs */
        .form-control {
            background-color: #f0f2f5;
            border: none;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.95rem;
            color: #212529;
        }
        .form-control:focus {
            background-color: #fff;
            border: 2px solid #0d6efd;
            padding: 10px 14px;
            box-shadow: none;
        }

        /* Password Eye Icon Group */
        .input-group-text {
            background-color: #f0f2f5;
            border: none;
            border-radius: 0 10px 10px 0;
            cursor: pointer;
            color: #6c757d;
        }
        .password-input {
            border-radius: 10px 0 0 10px !important;
        }
        .password-input:focus + .input-group-text {
            background-color: #fff;
            border: 2px solid #0d6efd;
            border-left: none;
        }
        .password-input:focus {
            border-right: none;
        }

        .btn-login {
            background: #0d6efd;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 15px;
            font-weight: 800;
            font-size: 1.1rem;
            width: 100%;
            margin-top: 20px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
            transition: all 0.3s ease;
        }
        .btn-login:hover {
            background: #0b5ed7;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.4);
            color: white;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 0.9rem;
            color: #6c757d;
        }
        .register-link a {
            color: #0d6efd;
            font-weight: 700;
            text-decoration: none;
        }
        .register-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <div class="login-container animate__animated animate__fadeIn">
        <a href="../index.php" class="btn-back"><i class="bi bi-arrow-left"></i> Home</a>
        
        <div class="brand-header">
            <h2><i class="bi bi-building"></i> Partner Portal</h2>
            <p>Sign in to manage your fleet</p>
        </div>

        <?php if($error): ?>
            <div class="alert alert-danger shadow-sm rounded-3 py-2 text-center" style="font-size: 0.9rem;">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Corporate Email</label>
                <input type="email" name="email" class="form-control" placeholder="admin@company.com" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label d-flex justify-content-between">
                    Password
                </label>
                <div class="input-group">
                    <input type="password" name="password" id="login_pass" class="form-control password-input" placeholder="Enter your password" required>
                    <span class="input-group-text" onclick="togglePassword('login_pass', 'login_icon')">
                        <i class="bi bi-eye" id="login_icon"></i>
                    </span>
                </div>
            </div>

            <button type="submit" class="btn-login">
                Sign In <i class="bi bi-box-arrow-in-right ms-1"></i>
            </button>

            <div class="register-link">
                New operator? <a href="register.php">Apply to partner with us</a>
            </div>
        </form>

    </div>

    <!-- JavaScript for the Eye Icon Password Toggle -->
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